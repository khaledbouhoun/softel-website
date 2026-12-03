<?php

namespace App\Models;

/**
 * A public marketing product. NOT a database model: the CRM is the single source of truth and the catalogue is
 * fetched from its public API (see App\Services\CrmPublicClient). Kept in App\Models so views keep the same API.
 */
class Product
{
    /**
     * @param  array<string, string>  $title
     * @param  array<string, string>  $summary
     * @param  array<string, string>  $description
     * @param  array<string, array<int, string>>  $tech_stack
     * @param  array<int, array<string, mixed>>  $plans  configurable plans (Basic / Standard / Full...) with their module rules
     * @param  array<int, array<string, mixed>>  $modules  modules and add-ons the plans pick from
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $slug,
        public readonly ?string $image,
        public readonly array $title,
        public readonly array $summary,
        public readonly array $description,
        public readonly array $tech_stack,
        public readonly int $sort_order = 0,
        public readonly array $plans = [],
        public readonly array $modules = [],
    ) {}

    /** @param  array<string, mixed>  $data  one item of GET /api/public/v1/products */
    public static function fromApi(array $data): self
    {
        $slug = (string) ($data['slug'] ?? '');
        $image = $data['image_url'] ?? null;

        // No picture uploaded in the CRM yet: use the one shipped with the website, when there is one.
        if (blank($image) && $slug !== '' && is_file(public_path("images/{$slug}.png"))) {
            $image = "images/{$slug}.png";
        }

        return new self(
            id: isset($data['id']) ? (int) $data['id'] : null,
            slug: $slug,
            image: filled($image) ? (string) $image : null,
            title: (array) ($data['title'] ?? []),
            summary: (array) ($data['summary'] ?? []),
            description: (array) ($data['description'] ?? []),
            tech_stack: (array) ($data['tech_stack'] ?? []),
            sort_order: (int) ($data['sort_order'] ?? 0),
            plans: array_values(array_filter((array) ($data['plans'] ?? []), 'is_array')),
            modules: array_values(array_filter((array) ($data['modules'] ?? []), 'is_array')),
        );
    }

    public function hasPlans(): bool
    {
        return $this->plans !== [];
    }

    /**
     * Localized label of a plan or module item returned by the CRM ({name, name_i18n: {ar,fr,en}}).
     *
     * @param  array<string, mixed>  $item
     */
    public static function itemName(array $item, ?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $i18n = (array) ($item['name_i18n'] ?? []);

        return (string) ($i18n[$locale] ?? $item['name'] ?? $i18n['en'] ?? $item['code'] ?? '');
    }

    /** Display name of a module/add-on code of this product. */
    public function moduleName(string $code, ?string $locale = null): string
    {
        foreach ($this->modules as $module) {
            if (($module['code'] ?? null) === $code) {
                return self::itemName($module, $locale);
            }
        }

        return $code;
    }

    public function getLocalized(string $field, ?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $value = (array) ($this->{$field} ?? []);

        return $value[$locale] ?? $value['en'] ?? '';
    }

    /**
     * Generate the localized pre-filled WhatsApp contact message.
     */
    public function getWhatsAppMessage(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $title = $this->getLocalized('title', $locale);

        $template = __('site.products_whatsapp_message', ['product' => $title], $locale);

        if ($template === 'site.products_whatsapp_message' || empty($template)) {
            $template = __('site.products_whatsapp_message', ['product' => $title], 'en');
        }

        return $template;
    }

    /**
     * Generate the direct WhatsApp contact URL with encoded message.
     */
    public function getWhatsAppUrl(?string $locale = null): string
    {
        $phone = '213558925355';
        $message = $this->getWhatsAppMessage($locale);

        return 'https://wa.me/'.$phone.'?text='.urlencode($message);
    }

    /**
     * Get the localized tech stack for the given or current locale with English fallback.
     *
     * @return array<int, string>
     */
    public function getLocalizedTechStack(?string $locale = null): array
    {
        $locale = $locale ?: app()->getLocale();
        $raw = $this->tech_stack;

        if (! is_array($raw)) {
            return [];
        }

        // Multilingual structure: ['en' => [...], 'fr' => [...], 'ar' => [...]]
        if (isset($raw[$locale]) && is_array($raw[$locale]) && ! empty($raw[$locale])) {
            return array_values($raw[$locale]);
        }

        if (isset($raw['en']) && is_array($raw['en']) && ! empty($raw['en'])) {
            return array_values($raw['en']);
        }

        // Legacy flat list fallback: ['Purchasing', 'Sales', ...]
        if (array_is_list($raw)) {
            return $raw;
        }

        return [];
    }

    /**
     * Accessor for localized tech stack.
     *
     * @return array<int, string>
     */
    public function getLocalizedTechStackAttribute(): array
    {
        return $this->getLocalizedTechStack();
    }
}
