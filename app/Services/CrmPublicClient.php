<?php

namespace App\Services;

use App\Http\Controllers\NewsImageController;
use App\Models\NewsPost;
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

    /** Bumped by forget(): every catalogue cache key embeds it, so one bump drops the list and every product. */
    public const VERSION_KEY = 'public_products.version';

    private const NEWS_DOWN_KEY = 'public_news_down';

    private const CATALOGUE_DOWN_KEY = 'public_products_down';

    /** @return Collection<int, Product> sorted as the CRM sorts them (sort_order) */
    public function products(): Collection
    {
        $items = $this->cachedCatalogue(self::LIST_KEY, 'products');

        if ($items === null) {
            return collect();
        }

        return collect($items)->map(fn ($item) => Product::fromApi((array) $item))->values();
    }

    public function product(string $slug): ?Product
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return null;
        }

        $item = $this->cachedCatalogue('public_product.'.$slug, 'products/'.$slug);

        if ($item === null) {
            return null;
        }

        return Product::fromApi((array) $item);
    }

    /**
     * One page of live news (pinned first, then newest). Cached briefly so a maintenance notice reaches the site
     * quickly. When the CRM is unreachable the last good copy is served (and the CRM is left alone for 30 s), so an
     * outage never slows the pages that show news.
     *
     * @return array{items: Collection<int, NewsPost>, meta: array<string, mixed>}
     */
    public function news(int $page = 1, int $perPage = 12): array
    {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, 50));
        $key = "public_news.{$page}.{$perPage}";
        $payload = Cache::get($key);

        if ($payload === null) {
            $payload = Cache::has(self::NEWS_DOWN_KEY) ? null : $this->fetchWithMeta('news', ['page' => $page, 'per_page' => $perPage]);

            if ($payload !== null) {
                Cache::put($key, $payload, $this->newsTtl());
                Cache::put($key.'.stale', $payload, 86400);
            } else {
                Cache::put(self::NEWS_DOWN_KEY, true, 30);
                $payload = Cache::get($key.'.stale');
            }
        }

        if ($payload === null) {
            return ['items' => collect(), 'meta' => []];
        }

        return [
            'items' => collect($payload['data'])->map(fn ($item) => NewsPost::fromApi((array) $item))->values(),
            'meta' => (array) ($payload['meta'] ?? []),
        ];
    }

    public function newsPost(string $slug): ?NewsPost
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return null;
        }

        $key = 'public_news_post.'.$slug;
        $item = Cache::get($key);

        if ($item === null) {
            $item = $this->fetch('news/'.$slug);

            if ($item === null) {
                return null;
            }

            Cache::put($key, $item, $this->newsTtl());
        }

        return NewsPost::fromApi((array) $item);
    }

    /** Raw bytes of an uploaded news image from the CRM's public storage, or null when unavailable. */
    public function newsImage(string $file): ?string
    {
        $base = $this->baseUrl();

        if ($base === null || ! preg_match('/^'.NewsImageController::PATTERN.'$/', $file)) {
            return null;
        }

        $media = config('services.crm.media_url') ?: preg_replace('#/api/public/v1$#', '', $base);

        try {
            $response = Http::timeout(min((int) config('services.crm.timeout', 10), 5))
                ->get(rtrim((string) $media, '/').'/storage/news/images/'.$file);

            return $response->successful() && str_starts_with((string) $response->header('Content-Type'), 'image/') ? $response->body() : null;
        } catch (ConnectionException $e) {
            Log::warning('crm.news_image_unavailable', ['file' => $file, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** Drops the cached catalogue, list and every product page (called when the CRM reports a change). */
    public function forget(): void
    {
        Cache::forever(self::VERSION_KEY, $this->catalogueVersion() + 1);
    }

    /**
     * Cached catalogue entry. When the CRM is slow or down, the last good copy (kept a week, across flushes)
     * is served and the CRM is left alone for 30 s, so an outage never ties up the website's PHP workers.
     *
     * @return array<mixed>|null
     */
    private function cachedCatalogue(string $name, string $path): ?array
    {
        $key = $this->catalogueKey($name);
        $data = Cache::get($key);

        if ($data !== null) {
            return $data;
        }

        $data = Cache::has(self::CATALOGUE_DOWN_KEY) ? null : $this->fetch($path, $notFound);

        if ($data !== null) {
            Cache::put($key, $data, $this->ttl());
            Cache::put($name.'.stale', $data, 604800);

            return $data;
        }

        if ($notFound ?? false) {
            return null; // the CRM answered: really gone, never resurrect a stale copy
        }

        Cache::put(self::CATALOGUE_DOWN_KEY, true, 30);

        return Cache::get($name.'.stale');
    }

    private function catalogueVersion(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 0);
    }

    private function catalogueKey(string $key): string
    {
        return $key.'.v'.$this->catalogueVersion();
    }

    /** @return array<mixed>|null decoded "data" or null when unavailable / not found */
    private function fetch(string $path, ?bool &$notFound = null): ?array
    {
        $notFound = false;
        $base = $this->baseUrl();

        if ($base === null) {
            Log::warning('crm.public_not_configured');

            return null;
        }

        try {
            // Short: a slow CRM must not hold a website worker (a stale copy is served instead).
            $timeout = min((int) config('services.crm.timeout', 10), 5);
            $response = Http::acceptJson()->connectTimeout(3)->timeout($timeout)->get($base.'/'.$path);

            if ($response->status() === 404) {
                $notFound = true;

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

    /**
     * Like fetch() but keeps the pagination meta, and gives up quickly (news is decoration on busy pages).
     *
     * @param  array<string, int|string>  $query
     * @return array{data: array<mixed>, meta: array<string, mixed>}|null
     */
    private function fetchWithMeta(string $path, array $query = []): ?array
    {
        $base = $this->baseUrl();

        if ($base === null) {
            Log::warning('crm.public_not_configured');

            return null;
        }

        try {
            $timeout = min((int) config('services.crm.timeout', 10), 5);
            $response = Http::acceptJson()->timeout($timeout)->get($base.'/'.$path, $query)->throw();
            $data = $response->json('data');

            return is_array($data) ? ['data' => $data, 'meta' => (array) $response->json('meta')] : null;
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

    private function newsTtl(): int
    {
        return (int) config('services.crm.news_cache_ttl', 120);
    }
}
