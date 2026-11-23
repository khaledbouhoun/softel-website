<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\CrmApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\PortalProfileRequest;
use App\Services\CrmPortalClient;
use App\Services\PortalSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Read pages of the customer portal plus request/appointment actions. All data comes from the CRM,
 * scoped there by the signed-in token; this controller only forwards ids from the URL.
 */
class AccountController extends Controller
{
    public function __construct(private readonly CrmPortalClient $crm, private readonly PortalSession $portal) {}

    public function dashboard(Request $request): View
    {
        $overview = (array) $this->crm->get('overview')['data'];

        if (isset($overview['account'])) {
            $this->portal->remember($request, (array) $overview['account']);
        }

        // Sidebar badges (read by the portal layout composer).
        $request->session()->put('portal_nav', [
            'awaiting_customer' => (int) ($overview['awaiting_customer_count'] ?? 0),
            'maintenance_expired' => ! (bool) ($overview['maintenance']['is_active'] ?? true),
        ]);

        return view('portal.dashboard', ['overview' => $overview]);
    }

    public function requests(): View
    {
        $requests = (array) $this->crm->get('requests')['data'];
        $trials = $this->trialsFor($requests);

        return view('portal.requests', ['requests' => array_map(fn ($r) => $this->withTrial((array) $r, $trials), $requests)]);
    }

    public function showRequest(string $locale, int $id): View
    {
        $req = (array) $this->crm->get("requests/{$id}")['data'];

        return view('portal.request-show', ['req' => $this->withTrial($req, $this->trialsFor([$req]))]);
    }

    /**
     * The customer's trials, fetched only when a trial request is on the page. A failing trials call must never
     * break the requests pages, so it is best-effort.
     *
     * @param  array<int, mixed>  $requests
     * @return array<int, mixed>
     */
    private function trialsFor(array $requests): array
    {
        if (! collect($requests)->contains(fn ($r) => ($r['type'] ?? null) === 'trial')) {
            return [];
        }

        try {
            return (array) $this->crm->get('trials')['data'];
        } catch (CrmApiException) {
            return [];
        }
    }

    /**
     * The CRM does not link a trial to its request: match the trial request to the customer's trial for the same
     * product (active first, then upcoming).
     *
     * @param  array<string, mixed>  $req
     * @param  array<int, mixed>  $trials
     * @return array<string, mixed>
     */
    private function withTrial(array $req, array $trials): array
    {
        if (($req['type'] ?? null) !== 'trial' || ! isset($req['product']['id'])) {
            return $req;
        }

        $rank = ['active' => 0, 'scheduled' => 1];
        $match = collect($trials)
            ->filter(fn ($tr) => (int) ($tr['product']['id'] ?? 0) === (int) $req['product']['id'] && isset($rank[$tr['state'] ?? '']))
            ->sortBy(fn ($tr) => $rank[$tr['state']])
            ->first();

        return $match ? $req + ['trial' => $match] : $req;
    }

    public function cancelRequest(string $locale, int $id): RedirectResponse
    {
        $this->crm->post("requests/{$id}/cancel");

        return redirect()->route('portal.requests.show', ['locale' => $locale, 'id' => $id])->with('success', __('site.portal_request_cancelled'));
    }

    public function appointments(): View
    {
        return view('portal.appointments', ['appointments' => (array) $this->crm->get('appointments')['data']]);
    }

    public function acceptAppointment(string $locale, int $id): RedirectResponse
    {
        return $this->appointmentAction($locale, $id, 'accept', 'site.portal_appointment_accepted');
    }

    public function declineAppointment(string $locale, int $id): RedirectResponse
    {
        return $this->appointmentAction($locale, $id, 'decline', 'site.portal_appointment_declined');
    }

    private function appointmentAction(string $locale, int $id, string $action, string $messageKey): RedirectResponse
    {
        try {
            $this->crm->post("appointments/{$id}/{$action}");
        } catch (CrmApiException $e) {
            if (in_array($e->status, [409, 410, 422], true)) {
                return redirect()->route('portal.requests.index', $locale)->with('portal_error', __('site.portal_appointment_unavailable'));
            }
            throw $e;
        }

        return redirect()->route('portal.requests.index', $locale)->with('success', __($messageKey));
    }

    public function trials(): View
    {
        return view('portal.trials', ['trials' => (array) $this->crm->get('trials')['data']]);
    }

    public function products(): View
    {
        $products = (array) $this->crm->get('products')['data'];
        $resources = collect((array) $this->crm->get('resources')['data'])->groupBy('product_id');

        return view('portal.products', ['products' => $products, 'resources' => $resources]);
    }

    // ---- profile

    public function profile(Request $request): View
    {
        $profile = (array) $this->crm->get('profile')['data'];

        if (isset($profile['account'])) {
            $this->portal->remember($request, (array) $profile['account']);
        }

        return view('portal.profile', [
            'profile' => $profile,
            'account' => (array) ($profile['account'] ?? []),
            'requests' => (array) ($profile['requests'] ?? []),
            'status' => (array) ($profile['status'] ?? []),
            'wilayas' => $this->wilayas(),
        ]);
    }

    public function updateProfile(PortalProfileRequest $request, string $locale): RedirectResponse
    {
        try {
            $account = (array) $this->crm->patch('me', $request->validated())['data'];
        } catch (CrmApiException $e) {
            if ($e->status === 422) {
                return back()->withInput()->withErrors($e->fieldErrors() ?: ['name' => __('site.portal_generic_error')]);
            }
            throw $e;
        }

        $this->portal->remember($request, $account);

        // Changing the language moves the visitor to the site in that language.
        $target = (string) $request->validated('locale');

        return redirect()->route('portal.profile', $target)->with('success', __('site.portal_profile_saved', [], $target));
    }

    /** @return list<array<string, string>> */
    private function wilayas(): array
    {
        try {
            return $this->crm->wilayas();
        } catch (CrmApiException) {
            return [];
        }
    }

    // ---- releases

    public function releases(Request $request): View
    {
        $response = $this->crm->get('releases');
        $releases = (array) $response['data'];

        // The CRM says whether the maintenance plan is active; when it has expired, newer versions come back locked.
        $maintenanceExpired = ! (bool) (((array) $response['meta'])['maintenance_active'] ?? true);
        $request->session()->put('portal_nav', array_merge((array) $request->session()->get('portal_nav', []), ['maintenance_expired' => $maintenanceExpired]));

        // Newest first, whatever the product.
        $releases = collect($releases)->sortByDesc(fn ($r) => ($r['release_date'] ?? '').'|'.str_pad((string) ($r['id'] ?? 0), 10, '0', STR_PAD_LEFT))->values()->all();

        // Distinct products for the filter bar, keyed by slug (falls back to the id when the CRM sends no slug).
        $products = collect($releases)
            ->map(fn ($r) => (array) ($r['product'] ?? []))
            ->filter(fn ($p) => isset($p['name']))
            ->mapWithKeys(fn ($p) => [(string) ($p['slug'] ?? $p['id'] ?? $p['name']) => (string) $p['name']])
            ->all();

        $selectedProduct = (string) $request->query('product', '');
        if ($selectedProduct !== '' && ! array_key_exists($selectedProduct, $products)) {
            $selectedProduct = '';
        }

        if ($selectedProduct !== '') {
            $releases = array_values(array_filter(
                $releases,
                fn ($r) => (string) ($r['product']['slug'] ?? $r['product']['id'] ?? $r['product']['name'] ?? '') === $selectedProduct
            ));
        }

        return view('portal.releases', [
            'releases' => $releases,
            'maintenanceExpired' => $maintenanceExpired,
            'products' => $products,
            'selectedProduct' => $selectedProduct,
        ]);
    }

    /** Installers can be large: the CRM body is streamed straight through, never held in memory. */
    public function downloadRelease(string $locale, int $id): StreamedResponse|RedirectResponse
    {
        try {
            $upstream = $this->crm->stream("releases/{$id}/download");
        } catch (CrmApiException $e) {
            // Newer than the expired maintenance plan: send the customer to renew instead of an error page.
            if ($e->status === 403 && $e->is('MAINTENANCE_REQUIRED')) {
                return redirect()->route('portal.billing.index', $locale)->with('portal_error', __('site.portal_maintenance_expired_downloads'));
            }

            throw $e;
        }
        $body = $upstream['body'];

        return response()->stream(function () use ($body): void {
            while (! $body->eof()) {
                echo $body->read(65536);
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
        }, 200, $upstream['headers'] + [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
