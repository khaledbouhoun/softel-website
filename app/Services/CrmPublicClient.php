<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Read-only client for the CRM's PUBLIC API (/api/public/v1, no credentials): the marketing catalogue.
 * The CRM is the single source of truth; responses are cached so the website keeps working (and stays fast)
 * between catalogue edits. A failed call is never cached and degrades to an empty catalogue.
 */
class CrmPublicClient
{
    public const LIST_KEY = 'public_products';

    /** @return Collection<int, Product> sorted as the CRM sorts them (sort_order) */
    public function products(): Collection
    {
        $items = Cache::get(self::LIST_KEY);

        if ($items === null) {
            $items = $this->fetch('products');

            if ($items === null) {
                return collect();
            }

            Cache::put(self::LIST_KEY, $items, $this->ttl());
        }

        return collect($items)->map(fn ($item) => Product::fromApi((array) $item))->values();
    }

    public function product(string $slug): ?Product
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return null;
        }

        $key = 'public_product.'.$slug;
        $item = Cache::get($key);

        if ($item === null) {
            $item = $this->fetch('products/'.$slug);

            if ($item === null) {
                return null;
            }

            Cache::put($key, $item, $this->ttl());
        }

        return Product::fromApi((array) $item);
    }

    /** Drops the cached catalogue (e.g. after the CRM changed it). */
    public function forget(): void
    {
        Cache::forget(self::LIST_KEY);
    }

    /** @return array<mixed>|null decoded "data" or null when unavailable / not found */
    private function fetch(string $path): ?array
    {
        $base = $this->baseUrl();

        if ($base === null) {
            Log::warning('crm.public_not_configured');

            return null;
        }

        try {
            $response = Http::acceptJson()->timeout((int) config('services.crm.timeout', 10))->get($base.'/'.$path);

            if ($response->status() === 404) {
                return null;
            }

            $response->throw();
            $data = $response->json('data');

            return is_array($data) ? $data : null;
        } catch (RequestException|ConnectionException $e) {
            Log::warning('crm.public_unavailable', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** CRM_PUBLIC_API_URL, or the portal URL (…/api/portal/v1) pointed at /api/public/v1. */
    private function baseUrl(): ?string
    {
        $explicit = config('services.crm.public_url');
        if (filled($explicit)) {
            return rtrim((string) $explicit, '/');
        }

        $portal = (string) config('services.crm.base_url');
        if ($portal === '') {
            return null;
        }

        return preg_replace('#/api/portal/v1/?$#', '/api/public/v1', rtrim($portal, '/')) ?: null;
    }

    private function ttl(): int
    {
        return (int) config('services.crm.public_cache_ttl', 3600);
    }
}
