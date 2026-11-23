<?php

namespace App\Http\Middleware;

use App\Services\PortalSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Client-only areas (products, support, releases & downloads, billing). Prospects who have not bought a licence
 * yet get an attractive teaser instead of an empty page; the CRM enforces the same rule on its own API.
 */
class PortalCustomerOnly
{
    /** route name prefix => teaser feature key */
    public const FEATURES = [
        'portal.products' => 'products',
        'portal.interventions.' => 'support',
        'portal.releases.' => 'releases',
        'portal.billing.' => 'billing',
    ];

    public function __construct(private readonly PortalSession $portal) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isProspect($this->portal->account($request))) {
            return $next($request);
        }

        $name = (string) $request->route()?->getName();
        $feature = 'products';
        foreach (self::FEATURES as $prefix => $key) {
            if (str_starts_with($name, $prefix)) {
                $feature = $key;
                break;
            }
        }

        return response()->view('portal.teaser', ['feature' => $feature]);
    }

    /** Only an account explicitly flagged as not a customer is locked. */
    public static function isProspect(?array $account): bool
    {
        return $account !== null && array_key_exists('is_customer', $account) && $account['is_customer'] === false;
    }
}
