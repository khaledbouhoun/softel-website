<?php

namespace Tests\Feature;

use App\Services\CrmPublicClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmCatalogueChangedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.crm.key' => 'test-shared-key',
            'services.crm.public_url' => 'https://crm.test/api/public/v1',
        ]);
    }

    private function fakeCatalogue(string $name): void
    {
        Http::fake(['crm.test/*' => Http::response(['data' => [['slug' => 'gestcom', 'name' => $name]]])]);
    }

    public function test_rejects_missing_or_wrong_key(): void
    {
        $this->postJson('/api/crm/catalogue-changed')->assertForbidden();
        $this->postJson('/api/crm/catalogue-changed', [], ['X-Crm-Key' => 'nope'])->assertForbidden();
    }

    public function test_rejects_everything_when_no_key_is_configured(): void
    {
        config(['services.crm.key' => '']);
        $this->postJson('/api/crm/catalogue-changed', [], ['X-Crm-Key' => ''])->assertForbidden();
    }

    public function test_valid_call_drops_the_cached_catalogue(): void
    {
        $client = app(CrmPublicClient::class);

        $this->fakeCatalogue('Old name');
        $client->products();
        Http::assertSentCount(1);

        $client->products();
        Http::assertSentCount(1); // served from cache

        $this->postJson('/api/crm/catalogue-changed', [], ['X-Crm-Key' => 'test-shared-key'])
            ->assertOk()->assertJson(['ok' => true]);

        $client->products();
        Http::assertSentCount(2); // refetched after the flush
    }
}
