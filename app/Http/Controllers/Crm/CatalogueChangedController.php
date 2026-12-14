<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Services\CrmPublicClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Called server-to-server by the CRM after a product, plan or module changes, so the website
 * drops its cached catalogue at once instead of waiting for the cache TTL. Authenticated with
 * the shared CRM key (X-Crm-Key); the website never trusts the request body.
 */
class CatalogueChangedController extends Controller
{
    public function __invoke(Request $request, CrmPublicClient $client): JsonResponse
    {
        $expected = (string) config('services.crm.key');
        $given = (string) $request->header('X-Crm-Key', '');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $client->forget();

        return response()->json(['ok' => true]);
    }
}
