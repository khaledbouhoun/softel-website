<?php

namespace Tests\Feature;

use App\Services\CrmPublicClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmCatalogueResilienceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.crm.public_url' => 'https://crm.test/api/public/v1']);
    }

    public function test_a_down_crm_serves_the_last_good_catalogue_and_is_left_alone_for_a_while(): void
    {
        $client = app(CrmPublicClient::class);
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            if ($calls === 1) {
                return Http::response(['data' => [['slug' => 'gestcom', 'name' => 'GestCom']]]);
            }
            throw new ConnectionException('timed out');
        });

        $this->assertCount(1, $client->products());

        $client->forget(); // e.g. an edit in the CRM while it then goes down
        $this->assertCount(1, $client->products(), 'stale copy served');
        $this->assertCount(1, $client->products(), 'still stale, CRM not retried');
        $this->assertSame(2, $calls);
    }

    public function test_a_removed_product_is_not_resurrected_from_the_stale_copy(): void
    {
        $client = app(CrmPublicClient::class);
        Http::fake(['crm.test/*' => Http::sequence()
            ->push(['data' => ['slug' => 'gestcom', 'name' => 'GestCom']])
            ->push(['message' => 'Not found'], 404)]);

        $this->assertNotNull($client->product('gestcom'));
        $client->forget();
        $this->assertNull($client->product('gestcom'));
    }

    public function test_never_reached_crm_gives_an_empty_catalogue(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->assertCount(0, app(CrmPublicClient::class)->products());
    }
}
