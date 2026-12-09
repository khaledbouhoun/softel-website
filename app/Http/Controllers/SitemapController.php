<?php

namespace App\Http\Controllers;

use App\Services\CrmPublicClient;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * XML sitemap of the public, indexable pages in every supported locale, with
 * hreflang alternates. The customer dashboard, auth pages and the CRM API are
 * never listed. Cached for an hour; products come from the CRM public API
 * (already cached by CrmPublicClient) and are skipped if the CRM is unreachable.
 */
class SitemapController extends Controller
{
    public const LOCALES = ['en', 'fr', 'ar'];

    public function __invoke(CrmPublicClient $catalog): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () use ($catalog) {
            $pages = [
                ['home', []],
                ['about', []],
                ['products.index', []],
                ['contact.create', []],
            ];

            try {
                foreach ($catalog->products() as $product) {
                    $pages[] = ['products.show', ['slug' => $product->slug]];
                }
            } catch (Throwable) {
                // CRM unavailable: publish the rest of the sitemap rather than failing.
            }

            // Single-language pages, listed once without hreflang alternates.
            $singlePages = ['parentapp'];

            return view('sitemap', ['pages' => $pages, 'singlePages' => $singlePages, 'locales' => self::LOCALES])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
