<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Plans / modules stay internal (the public page is a simple presentation) and the customer's exact licence in the portal (data comes from the CRM API). */
class ProductConfiguratorPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private static function gestcom(): array
    {
        $core = fn (string $code, string $en, string $fr) => ['code' => $code, 'name' => $en, 'name_i18n' => ['en' => $en, 'fr' => $fr, 'ar' => $en], 'is_addon' => false];
        $addon = fn (string $code, string $en, ?string $group = null) => ['code' => $code, 'name' => $en, 'name_i18n' => ['en' => $en, 'fr' => $en, 'ar' => $en], 'is_addon' => true, 'exclusive_group' => $group];
        $rule = fn (string $code, bool $required, ?string $level = null) => ['module_code' => $code, 'is_required' => $required, 'is_optional' => ! $required, 'default_level' => $level, 'allowed_levels' => $level ? [$level] : []];

        return [
            'id' => 1, 'slug' => 'gestcom', 'sort_order' => 1, 'image_url' => null, 'image_path' => null, 'gallery' => [],
            'title' => ['en' => 'GESTCOM', 'fr' => 'GESTCOM', 'ar' => 'GESTCOM'],
            'summary' => ['en' => 'Commerce suite', 'fr' => 'Suite commerce', 'ar' => 'x'],
            'description' => ['en' => 'About', 'fr' => 'A propos', 'ar' => 'x'],
            'tech_stack' => ['en' => [], 'fr' => [], 'ar' => []], 'has_demo' => false,
            'modules' => [$core('achat', 'Purchasing', 'Achat'), $core('stock', 'Stock', 'Stock'), $addon('paye', 'Payroll'), $addon('production_kit', 'Production KIT', 'production')],
            'plans' => [
                ['code' => 'basic', 'name' => 'Basic', 'name_i18n' => ['en' => 'Basic', 'fr' => 'Basic', 'ar' => 'Basic'], 'variant_mode' => 'none', 'allowed_variants' => [], 'allow_addons' => false, 'enforce_exclusive_groups' => true, 'rules' => [$rule('achat', true, 'low'), $rule('stock', true, 'low')]],
                ['code' => 'standard', 'name' => 'Standard', 'name_i18n' => ['en' => 'Standard', 'fr' => 'Standard', 'ar' => 'Standard'], 'variant_mode' => 'single', 'allowed_variants' => ['A', 'B'], 'allow_addons' => true, 'enforce_exclusive_groups' => true, 'rules' => [$rule('achat', true, 'standard'), $rule('stock', false, 'high'), $rule('paye', false), $rule('production_kit', false)]],
            ],
        ];
    }

    public function test_product_from_api_keeps_plans_and_modules(): void
    {
        $product = Product::fromApi(self::gestcom());

        $this->assertTrue($product->hasPlans());
        $this->assertCount(2, $product->plans);
        $this->assertSame('Purchasing', $product->moduleName('achat', 'en'));
        $this->assertSame('Achat', $product->moduleName('achat', 'fr'));
        $this->assertSame('unknown', $product->moduleName('unknown'));
    }

    public function test_products_without_plans_are_unchanged(): void
    {
        $product = Product::fromApi(['slug' => 'plain', 'title' => ['en' => 'Plain']]);

        $this->assertFalse($product->hasPlans());
        $this->assertSame([], $product->modules);
    }

    public function test_public_product_page_stays_simple_and_hides_plans_and_modules(): void
    {
        config(['services.crm.base_url' => 'http://crm.test/api/portal/v1', 'services.crm.public_url' => null]);
        Cache::flush();
        $this->seed();
        Http::fake(['*/api/public/v1/products*' => Http::response(['success' => true, 'message' => 'OK', 'data' => self::gestcom()])]);

        $this->get('/en/products/gestcom')->assertOk()
            ->assertSee('Commerce suite')
            ->assertDontSee('Plans & modules')
            ->assertDontSee('data-plan="basic"', false)
            ->assertDontSee('data-plan="standard"', false)
            ->assertDontSee('Choose one version: A / B')
            ->assertDontSee('Production KIT');
    }

    public function test_portal_shows_the_customers_plan_variant_modules_and_addons(): void
    {
        $view = $this->view('portal.partials.product-licence', ['configuration' => [
            'plan' => 'standard', 'plan_name' => 'Standard', 'plan_name_i18n' => ['en' => 'Standard', 'fr' => 'Standard'],
            'variants' => ['A'],
            'modules' => [['code' => 'achat', 'name' => 'Purchasing', 'name_i18n' => ['en' => 'Purchasing'], 'level' => 'standard', 'variants' => ['A']]],
            'addons' => [['code' => 'importation', 'name' => 'Import', 'name_i18n' => ['en' => 'Import'], 'level' => null, 'variants' => ['A']]],
        ]]);

        $view->assertSee('Your licence')->assertSee('Standard')->assertSee('Purchasing')->assertSee('standard')->assertSee('Import');
        $view->assertSee('data-licence', false);
    }
}
