<?php

namespace App\Models;

use App\Http\Controllers\NewsImageController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A news item / announcement. NOT a database model: the CRM is the single source of truth and posts are fetched
 * from its public API (see App\Services\CrmPublicClient). Kept in App\Models so views keep the same API.
 */
class NewsPost
{
    /** Preset badge colours understood by the CRM → Tailwind classes (light and dark). */
    private const BADGE_PRESETS = [
        'primary' => 'bg-sky-100 text-[#007bb3] dark:bg-[#009EE0]/20 dark:text-sky-300',
        'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
        'danger' => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300',
        'info' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
        'neutral' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
    ];

    public function __construct(
        public readonly ?int $id,
        public readonly string $slug,
        public readonly string $title,
        public readonly string $excerpt,
        public readonly string $content,
        public readonly ?string $badgeText,
        public readonly ?string $badgeColor,
        public readonly ?string $imageUrl,
        public readonly ?string $actionUrl,
        public readonly ?string $actionButtonText,
        public readonly ?string $eventTime,
        public readonly bool $isPinned,
        public readonly ?Carbon $publishedAt,
    ) {}

    /** @param  array<string, mixed>  $data  one item of GET /api/public/v1/news */
    public static function fromApi(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int) $data['id'] : null,
            slug: (string) ($data['slug'] ?? ''),
            title: (string) ($data['title'] ?? ''),
            excerpt: (string) ($data['excerpt'] ?? ''),
            content: (string) ($data['content'] ?? ''),
            badgeText: self::text($data['badge_text'] ?? null),
            badgeColor: self::text($data['badge_color'] ?? null),
            imageUrl: self::imageUrl($data['image_url'] ?? null),
            actionUrl: self::httpUrl($data['action_url'] ?? null),
            actionButtonText: self::text($data['action_button_text'] ?? null),
            eventTime: self::text($data['event_time'] ?? null),
            isPinned: (bool) ($data['is_pinned'] ?? false),
            publishedAt: filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : null,
        );
    }

    public function hasBadge(): bool
    {
        return $this->badgeText !== null;
    }

    /** Tailwind classes for a preset colour, or the neutral-brand default when the colour is a hex value / unknown. */
    public function badgeClasses(): string
    {
        if (isset(self::BADGE_PRESETS[$this->badgeColor ?? ''])) {
            return self::BADGE_PRESETS[$this->badgeColor];
        }

        return $this->hex() === null ? self::BADGE_PRESETS['primary'] : '';
    }

    /** Inline style for a custom hex colour (already validated), otherwise null. */
    public function badgeStyle(): ?string
    {
        $hex = $this->hex();

        return $hex === null ? null : "background-color: {$hex}26; color: {$hex}; border: 1px solid {$hex}4D;";
    }

    private function hex(): ?string
    {
        if ($this->badgeColor === null || ! preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $this->badgeColor)) {
            return null;
        }

        $hex = substr($this->badgeColor, 1);

        return '#'.(strlen($hex) === 3 ? preg_replace('/(.)/', '$1$1', $hex) : $hex);
    }

    /** Markdown → safe HTML: raw HTML is stripped, unsafe links are dropped and links open in a new tab. */
    public function contentHtml(): string
    {
        $html = Str::markdown($this->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return (string) preg_replace('/<a href=/', '<a target="_blank" rel="noopener noreferrer" href=', $html);
    }

    /** Label of the call-to-action button; falls back to a generic one. */
    public function actionLabel(): string
    {
        return $this->actionButtonText ?? __('site.news_default_action');
    }

    private static function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : $value;
    }

    /** CRM uploads (…/storage/news/images/<file>) go through the website; external image URLs are kept as they are. */
    private static function imageUrl(mixed $value): ?string
    {
        $url = self::httpUrl($value);

        if ($url !== null && preg_match('#/storage/news/images/('.NewsImageController::PATTERN.')$#', (string) parse_url($url, PHP_URL_PATH), $m)) {
            return route('news.image', ['file' => $m[1]]);
        }

        return $url;
    }

    /** Professional gradient palette for posts without a picture; one is picked per post so neighbouring tiles differ. */
    private const TILE_GRADIENTS = [
        ['#009EE0', '#005f8a'],  // brand blue
        ['#0F766E', '#0B3B4A'],  // teal
        ['#4F46E5', '#1E1B4B'],  // indigo
        ['#7C3AED', '#3B1D6E'],  // violet
        ['#B45309', '#5A2A0A'],  // amber / bronze
        ['#BE185D', '#4A0E2E'],  // raspberry
        ['#15803D', '#0B3D20'],  // green
        ['#334155', '#0F172A'],  // slate
    ];

    /** CSS background for the title-only tile, stable for a given post. */
    public function tileBackground(): string
    {
        [$from, $to] = self::TILE_GRADIENTS[crc32($this->slug) % count(self::TILE_GRADIENTS)];

        return "linear-gradient(135deg, {$from} 0%, {$to} 100%)";
    }

    /** Short "2d" style age for the feed header; null without a date. */
    public function timeAgo(): ?string
    {
        return $this->publishedAt?->locale(app()->getLocale())->diffForHumans(['short' => true, 'parts' => 1]);
    }

    /** Only absolute http(s) URLs are ever rendered (never javascript: or data:). */
    private static function httpUrl(mixed $value): ?string
    {
        $value = self::text($value);

        return $value !== null && preg_match('#^https?://#i', $value) ? $value : null;
    }
}
