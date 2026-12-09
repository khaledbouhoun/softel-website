<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ParentAppPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.crm.base_url' => 'http://crm.test/api/portal/v1', 'services.crm.public_url' => null]);
        Cache::flush();
        Http::fake(['*' => Http::response(['success' => false], 500)]);
    }

    public function test_parent_app_page_renders_in_arabic_rtl_with_safe_download_state(): void
    {
        config(['services.parentapp.apk_url' => null]);

        $response = $this->get('/parentapp');

        $response->assertOk();
        $response->assertSee('<html lang="ar" dir="rtl"', false);
        $response->assertSee('تابعوا مسار أبنائكم الدراسي');
        $response->assertSee('images/parentapp/fdaa-awliya.png');
        $response->assertSee('images/parentapp/02-activation.png');
        $response->assertSee('يتطلب رمز تفعيل مُسلَّماً من المؤسسة التعليمية.');
        $response->assertSee('data-parent-apk="disabled"', false);
        $response->assertDontSee('data-parent-apk="active"', false);
        $response->assertDontSee('.apk"', false);
    }

    public function test_parent_app_page_does_not_advertise_other_languages(): void
    {
        $html = $this->get('/parentapp')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.url('/parentapp').'">', $html);
        $this->assertStringNotContainsString('hreflang=', $html);
        $this->assertStringNotContainsString('og:locale:alternate', $html);
        $this->assertStringNotContainsString('parentapp?locale=', $html);
    }

    public function test_parent_app_page_links_configured_https_apk(): void
    {
        config(['services.parentapp.apk_url' => 'https://softel.dz/downloads/parentapp.apk']);

        $response = $this->get(route('parentapp'));

        $response->assertOk();
        $response->assertSee('href="https://softel.dz/downloads/parentapp.apk"', false);
        $response->assertDontSee('data-parent-apk="disabled"', false);
    }

    public function test_parent_app_page_ignores_non_https_apk_url(): void
    {
        config(['services.parentapp.apk_url' => 'http://insecure.example/parentapp.apk']);

        $response = $this->get('/parentapp');

        $response->assertOk();
        $response->assertDontSee('insecure.example', false);
        $response->assertSee('data-parent-apk="disabled"', false);
    }

    public function test_sitemap_lists_parent_app_once(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($xml, '<loc>'.url('/parentapp').'</loc>'));
    }
}
