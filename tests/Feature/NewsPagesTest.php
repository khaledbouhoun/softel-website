<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array<string, mixed>> */
    private array $posts = [];

    private bool $crmDown = false;

    private ?string $image = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.crm.base_url' => 'http://crm.test/api/portal/v1', 'services.crm.public_url' => null]);
        Cache::flush();

        $this->posts = [
            $this->makePost(['id' => 1, 'slug' => 'maintenance', 'title' => 'Planned maintenance', 'badge_text' => 'تنبيه هام', 'badge_color' => 'warning',
                'event_time' => 'اليوم من 16:00 إلى 17:00', 'is_pinned' => true, 'content' => 'The server will be **offline**.']),
            $this->makePost(['id' => 2, 'slug' => 'survey', 'title' => 'Customer survey', 'badge_text' => 'استبيان', 'badge_color' => '#D97706',
                'action_url' => 'https://forms.gle/abc', 'action_button_text' => 'املأ الاستبيان', 'image_url' => 'https://cdn.test/a.jpg']),
        ];

        Http::fake(function (Request $request) {
            if ($this->crmDown) {
                throw new ConnectionException('down');
            }

            $url = $request->url();
            if (str_contains($url, '/storage/news/images/')) {
                return $this->image ? Http::response($this->image, 200, ['Content-Type' => 'image/png']) : Http::response('', 404);
            }
            if (preg_match('#/api/public/v1/news/([a-z0-9-]+)#', $url, $m)) {
                $found = collect($this->posts)->firstWhere('slug', $m[1]);

                return $found
                    ? Http::response(['success' => true, 'data' => $found])
                    : Http::response(['success' => false, 'error_code' => 'NOT_FOUND'], 404);
            }

            if (str_contains($url, '/api/public/v1/news')) {
                return Http::response(['success' => true, 'data' => $this->posts, 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => count($this->posts)]]);
            }

            return Http::response(['success' => true, 'data' => []]);
        });
    }

    /** @param  array<string, mixed>  $over */
    private function makePost(array $over = []): array
    {
        return $over + [
            'id' => 9, 'slug' => 'post', 'title' => 'Post', 'excerpt' => 'An excerpt', 'content' => 'Body', 'badge_text' => null, 'badge_color' => null,
            'image_url' => null, 'action_url' => null, 'action_button_text' => null, 'event_time' => null, 'is_pinned' => false,
            'published_at' => '2026-11-24T10:00:00+01:00', 'updated_at' => '2026-11-24T10:00:00+01:00',
        ];
    }

    public function test_the_feed_renders_badge_event_time_image_and_call_to_action(): void
    {
        $html = $this->get('/en/news')->assertOk()->getContent();

        $this->assertStringContainsString('Planned maintenance', $html);
        $this->assertStringContainsString('تنبيه هام', $html);
        $this->assertStringContainsString('اليوم من 16:00 إلى 17:00', $html);
        $this->assertStringContainsString('Pinned', $html);
        $this->assertStringContainsString('https://cdn.test/a.jpg', $html);
        $this->assertMatchesRegularExpression('#<a href="https://forms\.gle/abc" target="_blank" rel="noopener noreferrer"#', $html);
        $this->assertStringContainsString('املأ الاستبيان', $html);
        $this->assertStringContainsString('#D97706', $html, 'a custom hex colour becomes an inline style');
        $this->assertStringContainsString('bg-amber-100', $html, 'a preset colour becomes Tailwind classes');
    }

    public function test_crm_uploads_are_served_through_the_website(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $this->posts = [$this->makePost(['slug' => 'pic', 'title' => 'Pic', 'image_url' => 'http://localhost:8000/storage/news/images/abc123.png'])];
        $this->image = $png;

        $html = $this->get('/en/news')->assertOk()->getContent();
        $this->assertStringContainsString('/media/news/abc123.png', $html);
        $this->assertStringNotContainsString('localhost:8000/storage', $html);

        $this->get('/media/news/abc123.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        @unlink(storage_path('app/news-media/abc123.png'));
        $this->get('/media/news/..%2Fenv')->assertNotFound();
    }

    public function test_title_only_posts_get_a_coloured_tile_and_no_comment_or_send_buttons(): void
    {
        $this->posts = [$this->makePost(['slug' => 'a-title-only', 'title' => 'Only a title'])];

        $html = $this->get('/en/news')->assertOk()->getContent();

        $this->assertStringContainsString('linear-gradient(135deg', $html);
        $this->assertStringNotContainsString('M6 12 3.27 3.13', $html, 'no send button');
        $this->assertStringNotContainsString('M2.25 12.76c0 1.6', $html, 'no comment button');
    }

    public function test_the_feed_is_available_in_every_language(): void
    {
        foreach (['en', 'fr', 'ar'] as $locale) {
            $this->get("/{$locale}/news")->assertOk()->assertSee('Customer survey');
        }
    }

    public function test_unsafe_action_urls_and_markup_are_never_rendered(): void
    {
        $this->posts = [$this->makePost([
            'slug' => 'evil', 'title' => 'Evil', 'action_url' => 'javascript:alert(1)', 'action_button_text' => 'Click',
            'content' => "Hello **safe** <script>alert('x')</script> [bad](javascript:alert(1)) [good](https://example.com)\n\n<script>alert('block')</script>",
        ])];

        $page = $this->get('/en/news/evil')->assertOk();
        $html = $page->getContent();

        $this->assertStringNotContainsString("<script>alert('x')", $html);
        $this->assertStringNotContainsString("<script>alert('block')", $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringContainsString('<strong>safe</strong>', $html);
        $this->assertStringContainsString('target="_blank" rel="noopener noreferrer" href="https://example.com"', $html);
        $this->assertStringNotContainsString('>Click<', $html, 'no button without a valid http(s) link');
    }

    public function test_a_post_page_shows_its_details(): void
    {
        $this->get('/en/news/survey')->assertOk()->assertSee('Customer survey')->assertSee('املأ الاستبيان');
    }

    public function test_an_unknown_post_is_a_404(): void
    {
        $this->get('/en/news/nope')->assertNotFound();
        $this->get('/en/news/Not_A_Slug')->assertNotFound();
    }

    public function test_the_home_page_shows_the_latest_news(): void
    {
        $this->get('/en')->assertOk()->assertSee('Planned maintenance')->assertSee(route('news.index', 'en'), false);
    }

    public function test_pages_still_render_when_the_crm_is_unreachable(): void
    {
        $this->crmDown = true;

        $this->get('/en/news')->assertOk()->assertSee('No news yet');
        $this->get('/en')->assertOk()->assertDontSee('Planned maintenance');
        $this->get('/en/news/maintenance')->assertNotFound();
    }

    public function test_the_last_good_feed_is_served_while_the_crm_is_down(): void
    {
        $this->get('/en/news')->assertOk()->assertSee('Planned maintenance');

        // The short cache expires, then the CRM goes down: the stale copy keeps the page useful.
        Cache::forget('public_news.1.9');
        $this->crmDown = true;

        $this->get('/en/news')->assertOk()->assertSee('Planned maintenance');
    }

    public function test_the_navigation_links_to_the_news(): void
    {
        $this->get('/en')->assertSee(route('news.index', 'en'), false);
    }
}
