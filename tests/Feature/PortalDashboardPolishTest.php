<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalDashboardPolishTest extends TestCase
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
    private function portalSession(bool $customer): array
    {
        return ['portal.token' => 't', 'portal.account' => ['id' => 1, 'name' => 'Amine B', 'email' => 'a@example.dz', 'is_customer' => $customer, 'email_verified' => true]];
    }

    private function fakeOverview(bool $customer): void
    {
        Http::fake([self::BASE.'overview' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => [
            'account' => ['id' => 1, 'name' => 'Amine B', 'email' => 'a@example.dz', 'is_customer' => $customer],
            'products_count' => 1, 'open_interventions_count' => 0, 'awaiting_customer_count' => 0, 'upcoming_appointments_count' => 0,
            'upcoming_appointments' => [], 'active_trials' => [],
            'maintenance' => $customer ? ['status' => 'active', 'is_active' => true, 'days_remaining' => 100, 'expires_at' => '2027-06-01T00:00:00+01:00'] : null,
        ]])]);
    }

    public function test_every_english_key_exists_in_arabic_and_french(): void
    {
        $en = array_keys(require resource_path('lang/en/site.php'));
        foreach (['ar', 'fr'] as $locale) {
            $keys = array_keys(require resource_path("lang/{$locale}/site.php"));
            $this->assertSame([], array_values(array_diff($en, $keys)), "Missing {$locale} keys");
        }
    }

    public function test_arabic_dashboard_has_no_english_fallback_text(): void
    {
        $this->fakeOverview(true);

        $this->withSession($this->portalSession(true))->get('/ar/dash')->assertOk()
            ->assertSee('المنتجات المرخصة')->assertSee('التدخلات الجارية')->assertSee('تجديد الصيانة')
            ->assertSee('روابط سريعة')->assertSee('اشتراك الصيانة والدعم نشط')
            ->assertDontSee('Licensed products')->assertDontSee('Quick links')->assertDontSee('Open interventions');
    }

    public function test_sidebar_cta_is_support_for_customers_and_new_request_for_prospects(): void
    {
        $this->fakeOverview(true);
        $this->withSession($this->portalSession(true))->get('/en/dash')->assertOk()
            ->assertSee('data-testid="sidebar-primary-cta"', false)
            ->assertSee('/en/dash/support/new', false);

        $this->fakeOverview(false);
        $this->withSession($this->portalSession(false))->get('/en/dash')->assertOk()
            ->assertSee('data-testid="sidebar-primary-cta"', false)
            ->assertSee('/en/dash/request', false);
    }

    public function test_prospect_dashboard_groups_demos_and_trials_under_one_heading(): void
    {
        $this->fakeOverview(false);
        $this->withSession($this->portalSession(false))->get('/en/dash')->assertOk()
            ->assertSee('data-testid="prospect-demos-trials"', false)->assertSee('Demos &amp; trials', false);
    }

    public function test_releases_can_be_filtered_by_product(): void
    {
        Http::fake([self::BASE.'releases' => Http::response(['success' => true, 'message' => 'OK', 'data' => [
            ['id' => 1, 'maintenance_required' => false, 'product' => ['id' => 7, 'slug' => 'gestcom', 'name' => 'GestCom'], 'version_number' => '1.0.0', 'changelog' => null, 'release_date' => '2026-01-10', 'download_url' => null, 'installer' => null],
            ['id' => 2, 'maintenance_required' => false, 'product' => ['id' => 8, 'slug' => 'softel-erp', 'name' => 'Softel ERP'], 'version_number' => '2.0.0', 'changelog' => null, 'release_date' => '2026-02-10', 'download_url' => null, 'installer' => null],
        ], 'meta' => ['total' => 2, 'maintenance_active' => true]])]);
        $session = $this->portalSession(true);

        $this->withSession($session)->get('/en/dash/releases')->assertOk()
            ->assertSee('data-testid="releases-product-filter"', false)->assertSee('All products')
            ->assertSee('product=gestcom', false)->assertSee('v1.0.0')->assertSee('v2.0.0');

        $this->withSession($session)->get('/en/dash/releases?product=gestcom')->assertOk()
            ->assertSee('v1.0.0')->assertDontSee('v2.0.0');

        // Unknown slug falls back to the full list.
        $this->withSession($session)->get('/en/dash/releases?product=nope')->assertOk()
            ->assertSee('v1.0.0')->assertSee('v2.0.0');
    }

    public function test_product_cards_link_to_their_filtered_releases(): void
    {
        Http::fake([
            self::BASE.'products' => Http::response(['success' => true, 'message' => 'OK', 'data' => [['id' => 7, 'slug' => 'gestcom', 'name' => 'GestCom', 'description' => null]]]),
            self::BASE.'resources' => Http::response(['success' => true, 'message' => 'OK', 'data' => []]),
        ]);

        $this->withSession($this->portalSession(true))->get('/ar/dash/products')->assertOk()
            ->assertSee('/ar/dash/releases?product=gestcom', false)->assertSee('عرض التحديثات والإصدارات');
    }

    /** @return array<string, mixed> */
    private function trialRequest(string $status = 'scheduled', int $id = 5): array
    {
        return ['id' => $id, 'type' => 'trial', 'status' => $status, 'product' => ['id' => 7, 'name' => 'GestCom'], 'company' => null, 'notes' => null, 'message' => null, 'appointment' => null, 'created_at' => '2026-11-20T10:00:00+01:00'];
    }

    private function fakeTrialPages(array $request, array $trials): void
    {
        Http::fake([
            self::BASE.'requests' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => [$request]]),
            self::BASE.'requests/'.$request['id'] => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $request]),
            self::BASE.'trials' => Http::response(['success' => true, 'message' => 'OK', 'meta' => null, 'data' => $trials]),
        ]);
    }

    public function test_confirmed_trial_request_opens_the_trial_url_directly(): void
    {
        $this->fakeTrialPages($this->trialRequest(), [['id' => 1, 'product' => ['id' => 7, 'name' => 'GestCom'], 'state' => 'active', 'starts_at' => '2026-11-20T00:00:00+01:00', 'ends_at' => '2026-12-20T00:00:00+01:00', 'url' => 'https://trial.example.dz/gestcom']]);

        foreach (['/en/dash/requests', '/en/dash/requests/5'] as $path) {
            $this->withSession($this->portalSession(false))->get($path)->assertOk()
                ->assertSee('data-testid="open-trial-action"', false)->assertSee('https://trial.example.dz/gestcom', false)->assertSee('Open trial');
        }
    }

    public function test_confirmed_trial_request_without_url_links_to_the_trials_page_in_arabic(): void
    {
        $this->fakeTrialPages($this->trialRequest(), [['id' => 1, 'product' => ['id' => 7, 'name' => 'GestCom'], 'state' => 'scheduled', 'starts_at' => '2026-12-01T00:00:00+01:00', 'ends_at' => '2026-12-30T00:00:00+01:00', 'url' => null]]);

        $this->withSession($this->portalSession(false))->get('/ar/dash/requests')->assertOk()
            ->assertSee('href="'.route('portal.trials', 'ar').'"', false)->assertSee('فتح النسخة التجريبية');
    }

    public function test_unconfirmed_trial_request_and_other_types_get_no_trial_button(): void
    {
        $this->fakeTrialPages($this->trialRequest('pending'), []);
        $this->withSession($this->portalSession(false))->get('/en/dash/requests')->assertOk()->assertDontSee('open-trial-action', false);

        $demo = ['type' => 'demo'] + $this->trialRequest('scheduled', 6);
        $this->fakeTrialPages($demo, []);
        $this->withSession($this->portalSession(false))->get('/en/dash/requests')->assertOk()->assertDontSee('open-trial-action', false);
    }
}
