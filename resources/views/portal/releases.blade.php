@extends('portal.layout')
@section('heading', __('site.portal_nav_releases'))
@section('portal')
  <div class="space-y-5 max-w-4xl" data-animate-children="fade-up" data-stagger="60">
    @if ($maintenanceExpired ?? false)
      <x-alert type="warning">
        {{ __('site.portal_maintenance_expired_downloads') }}
        <a href="{{ route('portal.billing.index', $currentLocale) }}" class="font-bold underline">
          {{ __('site.portal_renew_now') }}
        </a>
      </x-alert>
    @endif

    @if (count($products ?? []) > 1 || ($selectedProduct ?? '') !== '')
      <nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('site.portal_filter_by_product') }}" data-testid="releases-product-filter">
        @php $pill = 'inline-flex items-center rounded-full border px-3 py-1.5 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0]'; @endphp
        <a href="{{ route('portal.releases.index', $currentLocale) }}" @if (($selectedProduct ?? '') === '') aria-current="true" @endif
          class="{{ $pill }} {{ ($selectedProduct ?? '') === '' ? 'border-[#009EE0] bg-[#009EE0] text-white' : 'border-[#E2E8F0] dark:border-[#26313C] text-slate-600 dark:text-slate-300 hover:border-[#009EE0] hover:text-[#009EE0]' }}">{{ __('site.portal_filter_all_products') }}</a>
        @foreach ($products as $slug => $name)
          <a href="{{ route('portal.releases.index', ['locale' => $currentLocale, 'product' => $slug]) }}" @if (($selectedProduct ?? '') === (string) $slug) aria-current="true" @endif
            class="{{ $pill }} {{ ($selectedProduct ?? '') === (string) $slug ? 'border-[#009EE0] bg-[#009EE0] text-white' : 'border-[#E2E8F0] dark:border-[#26313C] text-slate-600 dark:text-slate-300 hover:border-[#009EE0] hover:text-[#009EE0]' }}">{{ $name }}</a>
        @endforeach
      </nav>
    @endif

    @forelse ($releases as $r)
      @php
        $external = \App\Support\PortalFormat::safeUrl($r['download_url'] ?? null);
        $installer = $r['installer'] ?? null;
        // The CRM flags versions released after the maintenance plan expired; it also withholds their links.
        $locked = (bool) ($r['maintenance_required'] ?? false);
        $changelog = trim((string) ($r['changelog'] ?? ''));
      @endphp
      <article class="mx-card rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full bg-[#009EE0]/10 px-3 py-1 text-sm font-extrabold text-[#009EE0]" dir="ltr">v{{ ltrim((string) $r['version_number'], 'vV') }}</span>
            <h2 class="font-bold">{{ $r['product']['name'] ?? '' }}</h2>
          </div>
          <span class="text-xs text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_release_date') }}: {{ \App\Support\PortalFormat::date($r['release_date'] ?? null) }}</span>
        </div>

        @if ($changelog !== '')
          <details class="mx-details mt-3 group" @if ($loop->first) open @endif>
            <summary class="cursor-pointer select-none text-xs font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8] hover:text-[#009EE0]">{{ __('site.portal_changelog') }}</summary>
            <p class="mt-2 text-sm whitespace-pre-line text-[#334155] dark:text-[#CBD5E1]" dir="auto">{{ $changelog }}</p>
          </details>
        @endif

        <div class="mt-4 flex flex-wrap items-center gap-3">
          @if ($locked)
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-500/10 px-3 py-1 text-sm font-semibold text-amber-700 dark:text-amber-300">
              🔒 {{ __('site.portal_requires_active_maintenance') }}
            </span>
            <x-button variant="secondary" :href="route('portal.billing.index', $currentLocale)">{{ __('site.portal_renew_now') }}</x-button>
          @else
            @if ($installer)
              <a href="{{ route('portal.releases.download', ['locale' => $currentLocale, 'id' => $r['id']]) }}"
                 class="mx-btn mx-btn-green inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0F172A]">
                {{ __('site.portal_download_installer') }}
                <span class="text-xs font-normal opacity-90" dir="ltr">{{ $installer['name'] ?? '' }} · {{ \App\Support\PortalFormat::fileSize($installer['size'] ?? 0) }}</span>
              </a>
            @endif
            @if ($external)
              <x-button variant="secondary" :href="$external" target="_blank" rel="noopener noreferrer">{{ __('site.portal_download_link') }}</x-button>
            @endif
            @if (! $installer && ! $external)
              <span class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_no_download_yet') }}</span>
            @endif
          @endif
        </div>
      </article>
    @empty
      <x-empty-state :title="__('site.portal_no_releases')" :text="__('site.portal_no_releases_text')" />
    @endforelse
  </div>
@endsection
