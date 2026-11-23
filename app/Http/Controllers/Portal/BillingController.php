<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\CrmApiException;
use App\Http\Controllers\Controller;
use App\Services\CrmPortalClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Subscription status, cash renewal requests (proforma slip) and invoice downloads.
 * Cash only: there is no payment gateway. All data comes from the CRM portal API, scoped by the customer's token.
 */
class BillingController extends Controller
{
    public function __construct(private readonly CrmPortalClient $crm) {}

    public function index(Request $request, string $locale): View|RedirectResponse
    {
        try {
            $billing = (array) $this->crm->get('billing')['data'];
        } catch (CrmApiException $e) {
            // Billing exists for customers only (accounts that bought a licence).
            if ($e->status === 403 && $e->errorCode === 'CUSTOMER_REQUIRED') {
                return redirect()->route('portal.dashboard', $locale)->with('portal_error', __('site.portal_billing_customers_only'));
            }
            throw $e;
        }

        // Keep the sidebar lock badge in step with what the CRM just told us.
        $request->session()->put('portal_nav', array_merge((array) $request->session()->get('portal_nav', []), [
            'maintenance_expired' => ($billing['subscription']['status'] ?? '') === 'expired',
        ]));

        return view('portal.billing', ['billing' => $billing]);
    }

    public function requestRenewal(Request $request, string $locale): RedirectResponse
    {
        // Price depends on workstations and databases: Softel quotes it, nothing is calculated here.
        $data = $request->validate([
            'years' => ['required', 'integer', 'min:1', 'max:5'],
            'workstations_count' => ['required', 'integer', 'min:1', 'max:999'],
            'dossiers_count' => ['required', 'integer', 'min:1', 'max:999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->crm->post('billing/renew', array_filter([
            'years' => (int) $data['years'],
            'workstations_count' => (int) $data['workstations_count'],
            'dossiers_count' => (int) $data['dossiers_count'],
            'notes' => $data['notes'] ?? null,
        ], fn ($v) => $v !== null && $v !== ''));

        return redirect()->route('portal.billing.index', $locale)->with('success', __('site.portal_renewal_requested'));
    }

    /** Invoice / receipt PDF, fetched through the CRM (which checks ownership; 404 until staff uploaded it). */
    public function invoice(string $locale, int $id): Response
    {
        $upstream = $this->crm->download("billing/invoices/{$id}");

        return response($upstream->body(), 200, [
            'Content-Type' => $upstream->header('Content-Type') ?: 'application/pdf',
            'Content-Disposition' => $upstream->header('Content-Disposition') ?: 'attachment; filename="invoice-'.$id.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
