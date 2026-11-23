<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalBillingTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'http://crm.test/api/portal/v1/';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'services.crm.base_url' => 'http://crm.test/api/portal/v1',
            'services.crm.key' => 'secret-service-key',
            'services.crm.timeout' => 5,
        ]);
    }

    /** @return array<string, mixed> */
    private function signedIn(): array
    {
        return ['portal.token' => 'customer-token', 'portal.account' => ['id' => 1, 'name' => 'Amine B', 'email' => 'amine@example.dz', 'phone' => '0555123456', 'is_customer' => true, 'email_verified' => true]];
    }

    /** @param  array<string, mixed>  $subscription */
    private function fakeBilling(array $subscription = [], ?array $pending = null): void
    {
        Http::fake([
            self::BASE.'billing' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => [
                'license' => ['lifetime' => true, 'since' => '2026-01-10T10:00:00+01:00'],
                'subscription' => array_merge(['status' => 'active', 'is_active' => true, 'days_remaining' => 200, 'expires_at' => '2027-06-01T00:00:00+01:00'], $subscription),
                'pending_renewal' => $pending,
                'invoices' => [
                    ['id' => 5, 'number' => 'SOF-2026-0005', 'type' => 'license', 'date' => '2026-01-10T10:00:00+01:00', 'amount' => 180000, 'status' => 'paid_cash', 'has_pdf' => true],
                    ['id' => 6, 'number' => 'SOF-2026-0006', 'type' => 'maintenance', 'date' => '2026-11-01T10:00:00+01:00', 'amount' => 36000, 'status' => 'pending_cash', 'has_pdf' => false],
                ],
            ]]),
        ]);
    }

    public function test_billing_requires_sign_in(): void
    {
        $this->get('/en/dash/billing')->assertRedirect(route('portal.login', 'en'));
        $this->post('/en/dash/billing/renew', ['years' => 1])->assertRedirect(route('portal.login', 'en'));
        $this->get('/en/dash/billing/invoices/5')->assertRedirect(route('portal.login', 'en'));
    }

    public function test_billing_page_shows_subscription_and_invoices(): void
    {
        $this->fakeBilling();

        $this->withSession($this->signedIn())->get('/en/dash/billing')
            ->assertOk()
            ->assertSee('Lifetime license')
            ->assertSee('Active')
            ->assertSee('SOF-2026-0005')
            ->assertSee('License invoice')
            ->assertSee('Maintenance renewal slip')
            ->assertSee('Paid in cash')
            ->assertSee('Awaiting cash payment')
            ->assertSee('/en/dash/billing/invoices/5', false)
            ->assertDontSee('/en/dash/billing/invoices/6', false); // no PDF uploaded yet
    }

    public function test_billing_page_flags_expiring_plan(): void
    {
        $this->fakeBilling(['status' => 'expiring_soon', 'days_remaining' => 12]);
        $this->withSession($this->signedIn())->get('/en/dash/billing')->assertOk()->assertSee('Expiring soon (12 days)');
    }

    public function test_billing_page_flags_expired_plan(): void
    {
        $this->fakeBilling(['status' => 'expired', 'is_active' => false, 'days_remaining' => 0]);
        $this->withSession($this->signedIn())->get('/en/dash/billing')->assertOk()->assertSee('Expired');
    }

    public function test_billing_page_flags_no_plan(): void
    {
        $this->fakeBilling(['status' => 'none', 'is_active' => false, 'days_remaining' => null, 'expires_at' => null]);
        $this->withSession($this->signedIn())->get('/en/dash/billing')->assertOk()->assertSee('No maintenance plan');
    }

    public function test_renewal_quote_request_is_forwarded_to_the_crm(): void
    {
        Http::fake([self::BASE.'billing/renew' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => ['id' => 4, 'status' => 'pending_quote']], 201)]);

        $this->withSession($this->signedIn())->post('/en/dash/billing/renew', ['years' => 2, 'workstations_count' => 5, 'dossiers_count' => 3, 'notes' => 'Two sites'])
            ->assertRedirect(route('portal.billing.index', 'en'))
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/billing/renew') && $r['years'] === 2 && $r['workstations_count'] === 5
            && $r['dossiers_count'] === 3 && $r['notes'] === 'Two sites' && $r->hasHeader('Authorization', 'Bearer customer-token'));
    }

    public function test_renewal_requires_workstations_and_dossiers(): void
    {
        Http::fake();

        $this->withSession($this->signedIn())->post('/en/dash/billing/renew', ['years' => 1])->assertSessionHasErrors(['workstations_count', 'dossiers_count']);
        $this->withSession($this->signedIn())->post('/en/dash/billing/renew', ['years' => 9, 'workstations_count' => 1, 'dossiers_count' => 1])->assertSessionHasErrors('years');

        Http::assertNothingSent();
    }

    public function test_invoice_pdf_is_passed_through(): void
    {
        Http::fake([self::BASE.'billing/invoices/5' => Http::response('%PDF-1.4 test', 200, ['Content-Type' => 'application/pdf'])]);

        $this->withSession($this->signedIn())->get('/en/dash/billing/invoices/5')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_quoted_renewal_shows_amount_and_reference(): void
    {
        $this->fakeBilling([], ['id' => 3, 'reference' => 'PF-2026-0003', 'years' => 2, 'workstations_count' => 4, 'dossiers_count' => 2, 'amount_dzd' => 72000, 'status' => 'quoted']);

        $this->withSession($this->signedIn())->get('/en/dash/billing')->assertOk()->assertSee('PF-2026-0003')->assertSee('72 000')->assertSee('Ready for cash payment');
    }

    public function test_pending_quote_renewal_waits_for_pricing(): void
    {
        $this->fakeBilling([], ['id' => 3, 'reference' => null, 'years' => 1, 'workstations_count' => 4, 'dossiers_count' => 2, 'amount_dzd' => null, 'status' => 'pending_quote']);

        $this->withSession($this->signedIn())->get('/en/dash/billing')->assertOk()->assertSee('Waiting for Softel to price your renewal')->assertDontSee('PF-2026');
    }

    public function test_accounts_that_are_not_customers_are_sent_back_to_the_dashboard(): void
    {
        Http::fake([self::BASE.'billing' => Http::response(['success' => false, 'message' => 'Customers only', 'error_code' => 'CUSTOMER_REQUIRED'], 403)]);

        $this->withSession($this->signedIn())->get('/en/dash/billing')
            ->assertRedirect(route('portal.dashboard', 'en'))
            ->assertSessionHas('portal_error');
    }

    public function test_invoice_without_pdf_is_a_404(): void
    {
        Http::fake([self::BASE.'billing/invoices/6' => Http::response(['success' => false, 'message' => 'Not found', 'error_code' => 'NOT_FOUND'], 404)]);

        $this->withSession($this->signedIn())->get('/en/dash/billing/invoices/6')->assertNotFound();
    }

    // ---- dashboard + downloads gate

    /** @param  array<string, mixed>  $overrides */
    private function overview(array $overrides = []): array
    {
        return array_merge([
            'account' => ['id' => 1, 'name' => 'Amine B', 'email' => 'amine@example.dz', 'is_customer' => true],
            'products_count' => 3, 'open_interventions_count' => 2, 'awaiting_customer_count' => 1, 'upcoming_appointments_count' => 4,
            'upcoming_appointments' => [], 'active_trials' => [],
            'maintenance' => ['status' => 'expiring_soon', 'is_active' => true, 'days_remaining' => 12, 'starts_at' => '2026-01-01T00:00:00+01:00', 'expires_at' => '2026-12-01T00:00:00+01:00'],
        ], $overrides);
    }

    public function test_dashboard_shows_the_subscription_banner_and_kpis(): void
    {
        Http::fake([self::BASE.'overview' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $this->overview()])]);

        $this->withSession($this->signedIn())->get('/en/dash')->assertOk()
            ->assertSee('Maintenance &amp; support expires in 12 days', false)
            ->assertSee('Renew now')
            ->assertSee('Licensed products')->assertSee('Open interventions')->assertSee('12 days')->assertSee('Upcoming appointments')
            ->assertSee('Open a support request')
            ->assertSessionHas('portal_nav', ['awaiting_customer' => 1, 'maintenance_expired' => false]);
    }

    public function test_dashboard_banner_state_expired(): void
    {
        $expired = $this->overview(['maintenance' => ['status' => 'expired', 'is_active' => false, 'days_remaining' => 0, 'starts_at' => null, 'expires_at' => '2026-10-01T00:00:00+01:00']]);
        Http::fake([self::BASE.'overview' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $expired])]);
        $this->withSession($this->signedIn())->get('/en/dash')->assertOk()->assertSee('New versions are locked')->assertSee('Renew now')->assertSessionHas('portal_nav.maintenance_expired', true);
    }

    public function test_dashboard_banner_state_active(): void
    {
        $active = $this->overview(['maintenance' => ['status' => 'active', 'is_active' => true, 'days_remaining' => 200, 'starts_at' => null, 'expires_at' => '2027-06-01T00:00:00+01:00']]);
        Http::fake([self::BASE.'overview' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $active])]);
        $this->withSession($this->signedIn())->get('/en/dash')->assertOk()->assertSee('Maintenance &amp; support is active', false)->assertDontSee('Renew now');
    }

    public function test_dashboard_banner_state_guest(): void
    {
        $guest = $this->overview(['maintenance' => null]);
        Http::fake([self::BASE.'overview' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $guest])]);
        $this->withSession($this->signedIn())->get('/en/dash')->assertOk()->assertDontSee('Renew now')->assertDontSee('maintenance &amp; support');
    }

    public function test_downloads_lock_versions_the_crm_flags_and_offer_renewal(): void
    {
        Http::fake([self::BASE.'releases' => Http::response(['success' => true, 'message' => 'OK', 'data' => [
            ['id' => 3, 'maintenance_required' => true, 'product' => ['id' => 7, 'name' => 'GestCom'], 'version_number' => '5.0.0', 'changelog' => null, 'release_date' => '2026-11-10', 'download_url' => null, 'installer' => null],
            ['id' => 2, 'maintenance_required' => false, 'product' => ['id' => 7, 'name' => 'GestCom'], 'version_number' => '4.0.0', 'changelog' => null, 'release_date' => '2026-09-15', 'download_url' => null,
                'installer' => ['name' => 'GestCom-4.0.0.exe', 'size' => 1048576, 'download_url' => '/x']],
        ], 'meta' => ['total' => 2, 'maintenance_active' => false]])]);

        $this->withSession($this->signedIn())->get('/en/dash/releases')->assertOk()
            ->assertSee('Renewing your maintenance subscription is required')
            ->assertSee('Requires an active maintenance subscription')
            ->assertSee('/en/dash/billing', false)
            ->assertSee('/en/dash/releases/2/download', false)
            ->assertDontSee('/en/dash/releases/3/download', false)
            ->assertSessionHas('portal_nav.maintenance_expired', true);
    }

    public function test_downloads_show_no_gate_while_maintenance_is_active(): void
    {
        Http::fake([self::BASE.'releases' => Http::response(['success' => true, 'message' => 'OK', 'data' => [
            ['id' => 3, 'maintenance_required' => false, 'product' => ['id' => 7, 'name' => 'GestCom'], 'version_number' => '5.0.0', 'changelog' => null, 'release_date' => '2026-11-10', 'download_url' => null,
                'installer' => ['name' => 'GestCom-5.0.0.exe', 'size' => 1048576, 'download_url' => '/x']],
        ], 'meta' => ['total' => 1, 'maintenance_active' => true]])]);

        $this->withSession($this->signedIn())->get('/en/dash/releases')->assertOk()
            ->assertDontSee('Renewing your maintenance subscription')->assertDontSee('Requires an active maintenance subscription')->assertSee('/en/dash/releases/3/download', false);
    }

    public function test_old_downloads_and_updates_urls_redirect_permanently_to_the_releases_hub(): void
    {
        $this->withSession($this->signedIn())->get('/en/dash/downloads')->assertStatus(301)->assertRedirect(route('portal.releases.index', 'en'));
        $this->withSession($this->signedIn())->get('/en/dash/updates')->assertStatus(301)->assertRedirect(route('portal.releases.index', 'en'));
        $this->withSession($this->signedIn())->get('/en/dash/downloads/5')->assertStatus(301)->assertRedirect(route('portal.releases.download', ['locale' => 'en', 'id' => 5]));
    }

    public function test_releases_hub_lists_newest_first_with_changelog_and_green_download(): void
    {
        Http::fake([self::BASE.'releases' => Http::response(['success' => true, 'message' => 'OK', 'data' => [
            ['id' => 1, 'maintenance_required' => false, 'product' => ['id' => 7, 'name' => 'GestCom'], 'version_number' => '1.0.0', 'changelog' => 'First cut', 'release_date' => '2026-01-10', 'download_url' => null, 'installer' => null],
            ['id' => 2, 'maintenance_required' => false, 'product' => ['id' => 7, 'name' => 'GestCom'], 'version_number' => '2.0.0', 'changelog' => 'Second cut', 'release_date' => '2026-09-15', 'download_url' => null,
                'installer' => ['name' => 'GestCom-2.0.0.exe', 'size' => 1048576, 'download_url' => '/x']],
        ], 'meta' => ['total' => 2, 'maintenance_active' => true]])]);

        $this->withSession($this->signedIn())->get('/en/dash/releases')->assertOk()
            ->assertSeeInOrder(['v2.0.0', 'v1.0.0'])->assertSee('Second cut')->assertSee('First cut')->assertSee('bg-emerald-600', false);
    }

    // ---- dashboard error pages, download lock redirect, attachments

    public function test_outage_and_missing_pages_inside_the_dashboard_use_the_dashboard_error_card(): void
    {
        $this->withSession($this->signedIn())->get('/en/dash/does-not-exist')
            ->assertNotFound()->assertSee('Page not found')->assertSee('Back to dashboard');

        Http::fake(fn () => throw new ConnectionException('down'));
        $this->withSession($this->signedIn())->get('/ar/dash')->assertStatus(503)
            ->assertSee('dir="rtl"', false)->assertSee('Alexandria', false);
    }

    public function test_download_of_a_locked_release_redirects_to_billing_with_a_message(): void
    {
        Http::fake([self::BASE.'releases/9/download' => Http::response(['success' => false, 'message' => 'Maintenance required', 'error_code' => 'MAINTENANCE_REQUIRED'], 403)]);

        $this->withSession($this->signedIn())->get('/en/dash/releases/9/download')
            ->assertRedirect(route('portal.billing.index', 'en'))
            ->assertSessionHas('portal_error', __('site.portal_maintenance_expired_downloads'));
    }

    public function test_a_file_chosen_at_creation_is_attached_right_after_the_request_is_created(): void
    {
        $ok = fn (array $data, int $status = 200) => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $data], $status);
        Http::fake([
            self::BASE.'interventions/5/attachments' => $ok(['id' => 5], 201),
            self::BASE.'interventions' => $ok(['id' => 5], 201),
        ]);

        $this->withSession($this->signedIn())->post('/en/dash/support', [
            'intervention_type_id' => 3, 'product_id' => 1, 'title' => 'Crash', 'description' => 'It crashes.',
            'file' => UploadedFile::fake()->create('shot.png', 10, 'image/png'),
        ])->assertRedirect(route('portal.interventions.show', ['locale' => 'en', 'id' => 5]));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/interventions/5/attachments') && $r->isMultipart());
    }

    public function test_a_reply_with_a_file_is_sent_as_one_multipart_message(): void
    {
        Http::fake([self::BASE.'interventions/5/messages' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => ['id' => 5]])]);

        $this->withSession($this->signedIn())->post('/en/dash/support/5/messages', [
            'file' => UploadedFile::fake()->create('log.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('portal.interventions.show', ['locale' => 'en', 'id' => 5]));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/interventions/5/messages') && $r->isMultipart());
    }
}
