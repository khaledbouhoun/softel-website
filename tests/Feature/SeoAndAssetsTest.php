<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoAndAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config(['services.crm.base_url' => 'http://crm.test/api/portal/v1', 'services.crm.public_url' => null]);
        Cache::flush();
        Http::fake([
            '*/api/public/v1/products' => Http::response(['success' => true, 'message' => 'OK', 'data' => [
                ['slug' => 'gestcom', 'title' => ['en' => 'GestCom'], 'summary' => ['en' => 'Commercial management']],
            ], 'meta' => ['total' => 1]]),
            '*' => Http::response(['success' => false], 500),
        ]);
    }

    public function test_pages_use_compiled_assets_instead_of_the_tailwind_cdn(): void
    {
        $this->withoutVite();

        foreach (['/en', '/fr', '/ar', '/en/about', '/en/services', '/en/products', '/en/contact'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('cdn.tailwindcss.com', false);
        }
    }

    public function test_public_page_has_canonical_hreflang_and_description(): void
    {
        $this->withoutVite();

        $html = $this->get('/fr/about')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.url('/fr/about').'">', $html);
        foreach (['en', 'fr', 'ar'] as $locale) {
            $this->assertStringContainsString('hreflang="'.$locale.'" href="'.url("/{$locale}/about").'"', $html);
        }
        $this->assertStringContainsString('hreflang="x-default" href="'.url('/en/about').'"', $html);
        $this->assertStringContainsString('<meta name="description" content="'.e(__('site.about_subtitle', [], 'fr')).'">', $html);
        $this->assertStringContainsString('<meta property="og:locale" content="fr_FR">', $html);
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_arabic_pages_keep_rtl(): void
    {
        $this->withoutVite();

        $this->get('/ar')->assertOk()->assertSee('<html lang="ar" dir="rtl"', false)->assertSee("--font-locale: 'Tajawal'", false);
    }

    public function test_dashboard_pages_are_not_indexable(): void
    {
        $this->withoutVite();

        $this->get(route('portal.login', 'en'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('rel="canonical"', false);
    }

    public function test_sitemap_lists_localized_public_pages_with_alternates(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $response->getContent();

        $this->assertNotFalse(simplexml_load_string($xml), 'sitemap must be well-formed XML');
        foreach (['en', 'fr', 'ar'] as $locale) {
            $this->assertStringContainsString('<loc>'.url("/{$locale}").'</loc>', $xml);
            $this->assertStringContainsString('<loc>'.url("/{$locale}/products/gestcom").'</loc>', $xml);
        }
        $service = Service::first();
        $this->assertStringContainsString('<loc>'.url('/en/services/'.$service->slug).'</loc>', $xml);
        $this->assertStringContainsString('hreflang="x-default"', $xml);
        $this->assertStringNotContainsString('/dash', $xml);
        $this->assertStringNotContainsString('/portal', $xml);
    }

    public function test_sitemap_still_renders_when_the_crm_is_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.url('/en/about').'</loc>', $xml);
        $this->assertStringNotContainsString('/products/gestcom', $xml);
    }
}
