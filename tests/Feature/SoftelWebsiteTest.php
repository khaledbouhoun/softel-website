<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SoftelWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Services and testimonials still live in this site's database; products come from the CRM public API.
        $this->seed();

        config(['services.crm.base_url' => 'http://crm.test/api/portal/v1', 'services.crm.public_url' => null]);
        Cache::flush();
        $this->catalogue = self::defaultCatalogue();
        $this->fakeCatalogue();
    }

    /** @var array<int, array<string, mixed>> */
    private array $catalogue = [];

    private bool $crmDown = false;

    /** @return array<string, mixed> */
    private static function apiProduct(string $slug, array $title, array $tech, int $sort, ?string $image = null): array
    {
        return [
            'id' => $sort, 'slug' => $slug, 'sort_order' => $sort, 'image_url' => $image, 'image_path' => null, 'gallery' => [],
            'title' => $title,
            'summary' => ['en' => "Summary of {$title['en']}", 'fr' => "Résumé de {$title['fr']}", 'ar' => "ملخص {$title['ar']}"],
            'description' => ['en' => "About {$title['en']}", 'fr' => "À propos de {$title['fr']}", 'ar' => "حول {$title['ar']}"],
            'tech_stack' => $tech, 'has_demo' => false,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function defaultCatalogue(): array
    {
        $tech = [
            'en' => ['Purchasing', 'Sales', 'Inventory', 'Treasury'],
            'fr' => ['Achats', 'Ventes', 'Gestion des stocks', 'Trésorerie'],
            'ar' => ['المشتريات', 'المبيعات', 'إدارة المخزون', 'الخزينة'],
        ];

        return [
            self::apiProduct('gestcom', ['en' => 'GESTCOM — Commercial Management', 'fr' => 'GESTCOM — Gestion Commerciale', 'ar' => 'جيستكوم — التسيير التجاري'], $tech, 1),
            self::apiProduct('gestcom-importation', ['en' => 'GESTCOM — Importation', 'fr' => 'GESTCOM — Importation', 'ar' => 'جيستكوم — تسيير الاستيراد'], $tech, 2),
            self::apiProduct('gestcom-production', ['en' => 'GESTCOM — Production', 'fr' => 'GESTCOM — Production', 'ar' => 'جيستكوم — تسيير الإنتاج'], $tech, 3),
            self::apiProduct('gestcom-paie', ['en' => 'GESTCOM — Payroll', 'fr' => 'GESTCOM — Paie', 'ar' => 'جيستكوم — تسيير الأجور'], $tech, 4),
        ];
    }

    /** Serves $this->catalogue through the CRM public endpoints (list and detail). */
    private function fakeCatalogue(): void
    {
        Http::fake(function (Request $request) {
            if ($this->crmDown) {
                throw new ConnectionException('down');
            }

            if (! str_contains($request->url(), '/api/public/v1/products')) {
                return Http::response(['success' => false], 500);
            }

            $path = trim(explode('/api/public/v1/products', $request->url())[1], '/');
            if ($path === '') {
                return Http::response(['success' => true, 'message' => 'OK', 'data' => $this->catalogue, 'meta' => ['total' => count($this->catalogue)]]);
            }

            $found = collect($this->catalogue)->firstWhere('slug', $path);

            return $found
                ? Http::response(['success' => true, 'message' => 'OK', 'data' => $found])
                : Http::response(['success' => false, 'message' => 'Product not found.', 'error_code' => 'NOT_FOUND'], 404);
        });
    }

    public function test_root_redirects_to_default_locale(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/en');
    }

    public function test_english_homepage_renders_successfully(): void
    {
        $response = $this->get('/en');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee(trans('site.home_company_title', [], 'en'));
        $response->assertSee(trans('site.home_company_div_title', [], 'en'));
        $response->assertSee(trans('site.home_company_why_title', [], 'en'));
        $response->assertSee('images/softel_logo_black.svg');
        $response->assertSee('images/softel_logo_white.svg');
        $response->assertSee('info@softel.dz');
        $response->assertSee('0798 75 73 80');
        $response->assertSee('Mohammadia, Algiers');
    }

    public function test_french_homepage_renders_successfully(): void
    {
        $response = $this->get('/fr');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee(trans('site.home_company_title', [], 'fr'));
        $response->assertSee(trans('site.home_company_div_title', [], 'fr'));
        $response->assertSee(trans('site.home_company_why_title', [], 'fr'));
        $response->assertSee('images/softel_logo_black.svg');
        $response->assertSee('images/softel_logo_white.svg');
        $response->assertSee('info@softel.dz');
    }

    public function test_arabic_homepage_renders_with_rtl(): void
    {
        $response = $this->get('/ar');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee(trans('site.home_company_title', [], 'ar'));
        $response->assertSee(trans('site.home_company_div_title', [], 'ar'));
        $response->assertSee(trans('site.home_company_why_title', [], 'ar'));
        $response->assertSee('images/softel_logo_black.svg');
        $response->assertSee('images/softel_logo_white.svg');
        $response->assertSee('SOFTEL');
    }

    public function test_all_four_services_are_accessible_by_slug(): void
    {
        $services = ['development', 'consulting-support', 'training', 'after-sales-support'];

        foreach ($services as $slug) {
            $service = Service::where('slug', $slug)->first();
            $this->assertNotNull($service, "Service {$slug} should exist in database");

            $response = $this->get("/en/services/{$slug}");
            $response->assertStatus(200);
            $response->assertSee($service->getLocalized('title'));
        }
    }

    public function test_about_page_renders_successfully(): void
    {
        $response = $this->get('/en/about');

        $response->assertStatus(200);
        $response->assertSee('About SOFTEL');
        $response->assertSee('2010');
        $response->assertSee('SOFTEL SARL');
    }

    public function test_product_image_assets_exist_in_public_directory(): void
    {
        $expectedFiles = [
            'images/gestcom.png',
            'images/gestcom-importation.png',
            'images/gestcom-production.png',
            'images/gestcom-paie.png',
        ];

        foreach ($expectedFiles as $relPath) {
            $fullPath = public_path($relPath);
            $this->assertFileExists($fullPath, "Image asset {$relPath} must exist in public directory");
            $this->assertGreaterThan(0, filesize($fullPath), "Image asset {$relPath} must not be empty");
        }
    }

    public function test_localized_subpages_and_routes_render(): void
    {
        // French subpages
        $this->get('/fr/about')->assertStatus(200)->assertSee('À propos de SOFTEL');
        $this->get('/fr/services')->assertStatus(200)->assertSee('Nos Services');
        $this->get('/fr/contact')->assertStatus(200)->assertSee('Contactez-nous');

        // Arabic subpages
        $this->get('/ar/about')->assertStatus(200)->assertSee('عن شركة Softel')->assertSee('dir="rtl"', false);
        $this->get('/ar/services')->assertStatus(200)->assertSee('خدماتنا')->assertSee('dir="rtl"', false);
        $this->get('/ar/contact')->assertStatus(200)->assertSee('تواصل معنا')->assertSee('dir="rtl"', false);
    }

    public function test_logo_assets_exist_in_public_directory(): void
    {
        $this->assertFileExists(public_path('images/softel_logo_black.svg'));
        $this->assertFileExists(public_path('images/softel_logo_white.svg'));
        $this->assertGreaterThan(0, filesize(public_path('images/softel_logo_black.svg')));
        $this->assertGreaterThan(0, filesize(public_path('images/softel_logo_white.svg')));
    }

    public function test_theme_system_and_toggle_are_rendered(): void
    {
        $response = $this->get('/en');

        $response->assertStatus(200);
        // Anti-FOUC script and dark mode configuration
        $response->assertSee("localStorage.getItem('theme')", false);
        // Tailwind is compiled at build time (tailwind.config.js) instead of configured inline for the Play CDN.
        $response->assertDontSee('cdn.tailwindcss.com', false);
        $tailwind = file_get_contents(base_path('tailwind.config.js'));
        $this->assertStringContainsString("darkMode: 'class'", $tailwind);
        $this->assertStringContainsString("dark: '#0B0F14'", $tailwind);

        // Selection contrast styling
        $response->assertSee('*::selection', false);
        $response->assertSee('.bg-softel-blue::selection', false);

        // Theme switch buttons (desktop and mobile)
        $response->assertSee('theme-toggle-btn', false);
        $response->assertSee('data-logo-light', false);
        $response->assertSee('data-logo-dark', false);
    }

    public function test_products_come_from_the_crm_public_api_not_the_local_database(): void
    {
        $this->assertFalse(Schema::hasTable('products'), 'The local products table must be gone');

        $this->get('/en/products')->assertOk()->assertSee('GESTCOM — Commercial Management');
        Http::assertSent(fn (Request $r) => $r->url() === 'http://crm.test/api/public/v1/products' && ! $r->hasHeader('Authorization') && ! $r->hasHeader('X-Portal-Key'));
    }

    public function test_the_public_catalogue_is_cached(): void
    {
        $this->get('/en/products')->assertOk();
        $this->get('/fr/products')->assertOk();
        $this->get('/en')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_products_page_renders_and_gestcom_is_accessible(): void
    {
        $this->get('/en/products')->assertOk()->assertSee('GESTCOM');
        $this->get('/en/products/gestcom')->assertOk()->assertSee('GESTCOM')->assertSee('Purchasing');
    }

    public function test_tech_stack_renders_in_all_three_languages(): void
    {
        foreach (['en' => ['Purchasing', 'Treasury'], 'fr' => ['Achats', 'Trésorerie'], 'ar' => ['المشتريات', 'الخزينة']] as $locale => $words) {
            foreach (["/{$locale}/products", "/{$locale}/products/gestcom"] as $url) {
                $response = $this->get($url)->assertOk()->assertDontSee('>Array<', false);
                foreach ($words as $word) {
                    $response->assertSee($word);
                }
                if ($locale === 'ar') {
                    $response->assertSee('dir="rtl"', false);
                }
            }
        }
    }

    public function test_missing_translations_fall_back_to_english(): void
    {
        $this->catalogue[] = self::apiProduct('fallback-tech', ['en' => 'English Only', 'fr' => 'English Only', 'ar' => 'English Only'], ['en' => ['English Exclusive Tech'], 'fr' => ['English Exclusive Tech'], 'ar' => ['English Exclusive Tech']], 9);

        foreach (['fr', 'ar'] as $locale) {
            $this->get("/{$locale}/products")->assertOk()->assertSee('English Exclusive Tech');
            $this->get("/{$locale}/products/fallback-tech")->assertOk()->assertSee('English Exclusive Tech');
        }

        // The raw CRM payload may even omit the other languages entirely.
        Cache::flush();
        $this->catalogue = [['id' => 9, 'slug' => 'en-only', 'title' => ['en' => 'EN Only Title'], 'summary' => ['en' => 'EN sum'], 'description' => ['en' => 'EN desc'], 'tech_stack' => ['en' => ['Only EN Module']], 'sort_order' => 1]];
        $this->get('/ar/products/en-only')->assertOk()->assertSee('EN Only Title')->assertSee('Only EN Module');
    }

    public function test_bundled_images_are_used_until_the_crm_provides_one(): void
    {
        foreach (['gestcom', 'gestcom-importation', 'gestcom-production', 'gestcom-paie'] as $slug) {
            $this->assertFileExists(public_path("images/{$slug}.png"));
        }

        $list = $this->get('/en/products')->assertOk();
        $list->assertSee(asset('images/gestcom.png'), false)->assertSee(asset('images/gestcom-paie.png'), false);
        $this->get('/en/products/gestcom')->assertOk()->assertSee(asset('images/gestcom.png'), false);
        $this->get('/en/products')->assertOk()->assertSee(asset('images/gestcom-production.png'), false);
    }

    public function test_crm_image_url_wins_over_the_bundled_picture(): void
    {
        $this->catalogue[0]['image_url'] = 'https://cdn.example.com/uploads/gestcom-new.png';

        $this->get('/en/products')->assertOk()->assertSee('https://cdn.example.com/uploads/gestcom-new.png', false);
        $this->get('/en/products/gestcom')->assertOk()->assertSee('https://cdn.example.com/uploads/gestcom-new.png', false);
    }

    public function test_product_fallback_logo_rendered_when_there_is_no_image(): void
    {
        $this->catalogue[] = self::apiProduct('test-fallback-product', ['en' => 'Test Fallback Solution', 'fr' => 'Solution Test', 'ar' => 'حل تجريبي'], ['en' => ['Module']], 99);

        $this->get('/en/products')->assertOk()->assertSee('Test Fallback Solution')->assertSee('images/softel_logo_black.svg');
        $this->get('/en/products/test-fallback-product')->assertOk()->assertSee('images/softel_logo_black.svg');
    }

    public function test_unknown_product_is_a_404_and_an_unreachable_crm_degrades_gracefully(): void
    {
        $this->get('/en/products/does-not-exist')->assertNotFound();

        Cache::flush();
        $this->crmDown = true;
        $this->get('/en/products')->assertOk()->assertSee(__('site.products_empty_title'));
        $this->get('/en')->assertOk();
        $this->get('/en/products/gestcom')->assertNotFound();
    }

    public function test_contact_page_has_no_form_and_guides_visitors_to_sign_up(): void
    {
        $page = $this->get('/en/contact')->assertOk();

        $page->assertSee('Mohammadia, Algiers')->assertSee('info@softel.dz')->assertSee('href="tel:+213558925355"', false)->assertSee('wa.me/213558925355', false)
            ->assertSee('Start Your Digital Transformation')->assertSee('Create an Account')
            ->assertSee('/en/dash/sign-up', false)
            ->assertDontSee('Send Us a Message')->assertDontSee('<form', false)->assertDontSee('name="message"', false);

        $this->get('/ar/contact')->assertOk()->assertSee('ابدأ تحولك الرقمي')->assertSee('/ar/dash/sign-up', false)->assertSee('dir="rtl"', false);
        $this->get('/fr/contact')->assertOk()->assertSee('Créer un compte');
    }

    public function test_contact_page_forwards_the_product_of_interest_to_sign_up(): void
    {
        $this->get('/en/contact?product=gestcom')->assertOk()->assertSee('/en/dash/sign-up?product=gestcom', false);
    }

    public function test_old_contact_form_endpoint_redirects_to_sign_up_and_stores_nothing(): void
    {
        $this->post('/en/contact', ['name' => 'Karim', 'email' => 'k@example.dz', 'message' => 'Hi'])
            ->assertRedirect(route('portal.register', 'en'));

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_product_detail_page_renders_product_specific_whatsapp_cta_and_phone_link(): void
    {
        $labels = ['en' => 'Contact us about this product', 'fr' => 'Contactez-nous à propos de ce produit', 'ar' => 'تواصل معنا حول هذا المنتج'];

        foreach (['gestcom', 'gestcom-importation', 'gestcom-production', 'gestcom-paie'] as $slug) {
            $product = Product::fromApi(collect($this->catalogue)->firstWhere('slug', $slug));

            foreach ($labels as $locale => $label) {
                $title = $product->getLocalized('title', $locale);
                $response = $this->get("/{$locale}/products/{$slug}")->assertOk()->assertSee($title)->assertSee($label)
                    ->assertSee('href="tel:+213558925355"', false)->assertSee('0558 92 53 55');

                $url = $product->getWhatsAppUrl($locale);
                $this->assertStringStartsWith('https://wa.me/213558925355?text=', $url);
                $response->assertSee(e($url), false);

                parse_str(parse_url($url, PHP_URL_QUERY), $query);
                $this->assertStringContainsString($title, $query['text']);
                $this->assertStringContainsString(['en' => 'Hello SOFTEL,', 'fr' => 'Bonjour SOFTEL,', 'ar' => 'مرحباً SOFTEL،'][$locale], $query['text']);
            }
        }
    }

    public function test_whatsapp_message_falls_back_to_english_for_unknown_locale(): void
    {
        $product = Product::fromApi($this->catalogue[0]);

        $message = $product->getWhatsAppMessage('de');
        $this->assertStringContainsString('Hello SOFTEL,', $message);
        $this->assertStringContainsString($product->getLocalized('title', 'en'), $message);
    }
}
