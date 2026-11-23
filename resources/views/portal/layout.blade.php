@php
  $portalAccount = session(\App\Services\PortalSession::ACCOUNT, []);
  $awaitingCount = $awaitingCount ?? 0;
  $maintenanceExpired = $maintenanceExpired ?? false;
  // Prospects (not customers yet): client-only tabs carry a lock and open a teaser page.
  $isProspect = \App\Http\Middleware\PortalCustomerOnly::isProspect($portalAccount);
  $clientOnlyRoutes = ['portal.products', 'portal.interventions.index', 'portal.releases.index', 'portal.billing.index'];

  // Heroicons (outline) paths.
  $icons = [
    'overview' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
    'products' => 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
    'support' => 'M12 21a9 9 0 100-18 9 9 0 000 18zm0-5a4 4 0 100-8 4 4 0 000 8z',
    'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
    'download' => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3',
    'bell' => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
    'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
    'card' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
    'doc' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    'plus' => 'M12 4.5v15m7.5-7.5h-15',
    'user' => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0',
    'logout' => 'M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75',
    'lock' => 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z',
    'menu' => 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5',
    'chevrons' => 'M11.25 4.5l7.5 7.5-7.5 7.5m-6-15l7.5 7.5-7.5 7.5',
    'close' => 'M6 18L18 6M6 6l12 12',
  ];

  // [route, label key, active pattern, icon, badge]  — billing is skipped until its route exists (Part 3).
  $sections = [
    [null, [
      ['portal.dashboard', 'portal_nav_overview', 'portal.dashboard', 'overview', null],
    ]],
    ['portal_section_operations', [
      ['portal.products', 'portal_nav_products', 'portal.products', 'products', null],
      ['portal.interventions.index', 'portal_nav_support', 'portal.interventions.*', 'support', 'awaiting'],
      ['portal.appointments.index', 'portal_nav_appointments', 'portal.appointments.*', 'calendar', null],
    ]],
    ['portal_section_assets', [
      ['portal.releases.index', 'portal_nav_releases', 'portal.releases.*', 'download', 'lock'],
      ['portal.trials', 'portal_nav_trials', 'portal.trials', 'clock', null],
    ]],
    ['portal_section_billing', [
      ['portal.billing.index', 'portal_billing', 'portal.billing.*', 'card', null],
      ['portal.requests.index', 'portal_nav_requests', 'portal.requests.*', 'doc', null],
    ]],
  ];
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', __('site.portal_title')) | SOFTEL</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

  {{-- Fonts: Alexandria (Arabic), Readex Pro (French / English) --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

  {{-- Anti-FOUC theme init (same storage key as the public site) --}}
  <script>
    (function () {
      try {
        var stored = localStorage.getItem('theme');
        if (stored === 'dark' || (!stored && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.classList.add('dark');
        }
      } catch (e) { }
    })();
    function updateLogo(isDark) {
      document.querySelectorAll('img[data-light][data-dark]').forEach(function (img) {
        var src = isDark ? img.getAttribute('data-dark') : img.getAttribute('data-light');
        if (src && img.getAttribute('src') !== src) img.setAttribute('src', src);
      });
    }
    window.toggleTheme = function () {
      var isDark = document.documentElement.classList.toggle('dark');
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) { }
      updateLogo(isDark);
    };
    document.addEventListener('DOMContentLoaded', function () { updateLogo(document.documentElement.classList.contains('dark')); });
  </script>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: { softel: { blue: '#009EE0', 'blue-hover': '#0082BA' } },
          fontFamily: {
            sans: {!! $isRtl ? "['Alexandria', 'sans-serif']" : "['Readex Pro', 'sans-serif']" !!},
          },
        },
      },
    };
  </script>
  <style>
    [x-cloak] { display: none !important; }
    body { font-family: {!! $isRtl ? "'Alexandria', sans-serif" : "'Readex Pro', sans-serif" !!}; }
    ::selection { background-color: #009EE0; color: #fff; }
    .theme-sun-icon { display: none; }
    html.dark .theme-sun-icon { display: block; }
    html.dark .theme-moon-icon { display: none; }
    [dir="rtl"] .flip-rtl { transform: scaleX(-1); }
  </style>
  @include('partials.motion-styles')
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="antialiased bg-[#F8FAFC] dark:bg-[#0F172A] text-[#111111] dark:text-[#F8FAFC] min-h-screen"
  x-data="{
    open: false,
    collapsed: (function () { try { return localStorage.getItem('portal.sidebar') === 'collapsed'; } catch (e) { return false; } })(),
    toggleCollapsed() {
      this.collapsed = !this.collapsed;
      try { localStorage.setItem('portal.sidebar', this.collapsed ? 'collapsed' : 'expanded'); } catch (e) { }
    }
  }"
  @keydown.escape.window="open = false">

  {{-- Mobile backdrop --}}
  <div x-cloak x-show="open" @click="open = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden" aria-hidden="true"
    x-transition:enter="transition-opacity duration-200 ease-out motion-reduce:transition-none" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity duration-150 ease-in motion-reduce:transition-none" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

  {{-- ===== SIDEBAR (right in RTL, left in LTR via logical start-0) ===== --}}
  <aside id="portal-sidebar"
    class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col border-e border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] transition-[transform,width] duration-200 ease-out motion-reduce:transition-none lg:!translate-x-0"
    :class="[open ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:!translate-x-0', collapsed ? 'lg:w-16' : 'lg:w-64']"
    aria-label="{{ __('site.portal_title') }}">

    {{-- Logo + collapse --}}
    <div class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-[#E2E8F0] dark:border-[#26313C] px-4" :class="collapsed ? 'lg:px-2 lg:justify-center' : ''">
      <a href="{{ route('portal.dashboard', $currentLocale) }}" class="flex items-center focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0] rounded" aria-label="SOFTEL">
        <img src="{{ asset('images/softel_logo_black.svg') }}" data-light="{{ asset('images/softel_logo_black.svg') }}" data-dark="{{ asset('images/softel_logo_white.svg') }}" alt="SOFTEL" class="h-8 w-auto" :class="collapsed ? 'lg:hidden' : ''">
        <span class="hidden h-8 w-8 items-center justify-center rounded-lg bg-[#009EE0] text-sm font-extrabold text-white" :class="collapsed ? 'lg:inline-flex' : ''" aria-hidden="true">S</span>
      </a>
      <button type="button" @click="toggleCollapsed()" class="hidden lg:inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-[#009EE0] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0]"
        :class="collapsed ? 'lg:hidden' : ''" :aria-label="collapsed ? '{{ __('site.portal_expand_sidebar') }}' : '{{ __('site.portal_collapse_sidebar') }}'" title="{{ __('site.portal_collapse_sidebar') }}">
        <svg class="h-4 w-4 rotate-180 rtl:rotate-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['chevrons'] }}" /></svg>
      </button>
      <button type="button" @click="open = false" class="inline-flex lg:hidden h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="{{ __('site.portal_close_menu') }}">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['close'] }}" /></svg>
      </button>
    </div>

    {{-- Expand button (collapsed state only) --}}
    <button type="button" x-cloak x-show="collapsed" @click="toggleCollapsed()" class="mx-auto mt-2 hidden h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-[#009EE0]" :class="collapsed ? 'lg:inline-flex' : ''" aria-label="{{ __('site.portal_expand_sidebar') }}" title="{{ __('site.portal_expand_sidebar') }}">
      <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['chevrons'] }}" /></svg>
    </button>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-3" aria-label="{{ __('site.portal_title') }}">
      @foreach ($sections as [$sectionLabel, $items])
        @if ($sectionLabel)
          <p class="mb-1 mt-4 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400" :class="collapsed ? 'lg:hidden' : ''">{{ __('site.'.$sectionLabel) }}</p>
          <div class="my-3 hidden border-t border-[#E2E8F0] dark:border-[#26313C]" :class="collapsed ? 'lg:block' : ''"></div>
        @endif
        <ul class="space-y-0.5">
          @foreach ($items as [$route, $labelKey, $pattern, $icon, $badge])
            @continue(! \Illuminate\Support\Facades\Route::has($route))
            @php
              $active = request()->routeIs($pattern);
              $label = __('site.'.$labelKey);
            @endphp
            <li>
              <a href="{{ route($route, $currentLocale) }}" @if ($active) aria-current="page" @endif title="{{ $label }}"
                class="mx-pill group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0] {{ $active ? 'bg-[#009EE0]/10 text-[#009EE0] font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}" /></svg>
                <span class="min-w-0 flex-1 truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $label }}</span>

                @if ($isProspect && in_array($route, $clientOnlyRoutes, true))
                  <svg class="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-500" :class="collapsed ? 'lg:absolute lg:end-1 lg:top-0.5 lg:h-3 lg:w-3' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['lock'] }}" /></svg>
                  <span class="sr-only">{{ __('site.portal_teaser_locked') }}</span>
                @elseif ($badge === 'awaiting' && $awaitingCount > 0)
                  <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-500 px-1.5 text-[11px] font-bold text-white" title="{{ __('site.portal_badge_awaiting_reply') }}" :class="collapsed ? 'lg:absolute lg:end-1 lg:top-0.5 lg:h-4 lg:min-w-4 lg:px-1 lg:text-[9px]' : ''">{{ $awaitingCount }}</span>
                  <span class="sr-only">{{ __('site.portal_badge_awaiting_reply') }}</span>
                @elseif ($badge === 'lock' && $maintenanceExpired)
                  <svg class="h-4 w-4 shrink-0 text-amber-500" :class="collapsed ? 'lg:absolute lg:end-1 lg:top-0.5 lg:h-3 lg:w-3' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><title>{{ __('site.portal_badge_downloads_locked') }}</title><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['lock'] }}" /></svg>
                  <span class="sr-only">{{ __('site.portal_badge_downloads_locked') }}</span>
                @endif
              </a>
            </li>
          @endforeach
        </ul>
      @endforeach

      {{-- Primary CTA: licensed customers open a support request, prospects start a new request --}}
      @php
        $isCustomer = (bool) ($portalAccount['is_customer'] ?? false);
        $ctaRoute = $isCustomer ? 'portal.interventions.create' : 'portal.request.create';
        $ctaLabel = $isCustomer ? __('site.portal_nav_support_cta') : __('site.portal_nav_new_request');
        $ctaIcon = $isCustomer ? $icons['support'] : $icons['plus'];
      @endphp
      <div class="mt-5 border-t border-[#E2E8F0] dark:border-[#26313C] pt-4">
        <a href="{{ route($ctaRoute, $currentLocale) }}" title="{{ $ctaLabel }}" data-testid="sidebar-primary-cta"
          class="mx-btn flex items-center justify-center gap-2 rounded-lg bg-[#009EE0] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0082BA] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#111820]"
          :class="collapsed ? 'lg:px-0' : ''">
          <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ctaIcon }}" /></svg>
          <span :class="collapsed ? 'lg:hidden' : ''">{{ $ctaLabel }}</span>
        </a>
      </div>
    </nav>

    {{-- User footer --}}
    <div class="shrink-0 border-t border-[#E2E8F0] dark:border-[#26313C] p-3">
      <div class="flex items-center gap-3 px-1 pb-2" :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
        <x-avatar :name="$portalAccount['name'] ?? ''" :url="$portalAccount['avatar_url'] ?? null" size="h-9 w-9" />
        <span class="min-w-0 truncate text-sm font-semibold" :class="collapsed ? 'lg:hidden' : ''">{{ $portalAccount['name'] ?? '' }}</span>
      </div>
      <a href="{{ route('portal.profile', $currentLocale) }}" title="{{ __('site.portal_nav_profile') }}" @if (request()->routeIs('portal.profile*')) aria-current="page" @endif
        class="mx-pill flex items-center gap-3 rounded-lg px-3 py-2 text-sm {{ request()->routeIs('portal.profile*') ? 'bg-[#009EE0]/10 text-[#009EE0] font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
        :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['user'] }}" /></svg>
        <span :class="collapsed ? 'lg:hidden' : ''">{{ __('site.portal_nav_profile') }}</span>
      </a>
      <form method="POST" action="{{ route('portal.logout', $currentLocale) }}">
        @csrf
        <button type="submit" title="{{ __('site.portal_sign_out') }}"
          class="mx-pill flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-500 dark:text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/20 dark:hover:text-red-400"
          :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
          <svg class="h-5 w-5 shrink-0 rtl:-scale-x-100" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['logout'] }}" /></svg>
          <span :class="collapsed ? 'lg:hidden' : ''">{{ __('site.portal_sign_out') }}</span>
        </button>
      </form>
      <div class="mt-2 flex items-center gap-2 px-3 text-xs text-slate-400" :class="collapsed ? 'lg:justify-center lg:px-0' : ''" title="{{ __('site.portal_system_ok') }}">
        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
        <span :class="collapsed ? 'lg:hidden' : ''">{{ __('site.portal_system_ok') }}</span>
      </div>
    </div>
  </aside>

  {{-- ===== MAIN COLUMN ===== --}}
  <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out motion-reduce:transition-none" :class="collapsed ? 'lg:ps-16' : 'lg:ps-64'">

    {{-- Top bar --}}
    <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-[#E2E8F0] dark:border-[#26313C] bg-white/90 dark:bg-[#111820]/90 px-4 backdrop-blur sm:px-6 lg:px-8">
      <button type="button" @click="open = true" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 lg:hidden" aria-label="{{ __('site.portal_open_menu') }}" aria-controls="portal-sidebar">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['menu'] }}" /></svg>
      </button>

      {{-- Breadcrumb --}}
      <nav class="min-w-0 flex-1 text-sm text-slate-500 dark:text-slate-400" aria-label="Breadcrumb">
        @hasSection('breadcrumb')
          @yield('breadcrumb')
        @else
          <ol class="flex items-center gap-2 truncate">
            <li><a href="{{ route('portal.dashboard', $currentLocale) }}" class="hover:text-[#009EE0]">{{ __('site.portal_breadcrumb_home') }}</a></li>
            <li aria-hidden="true" class="text-slate-300 dark:text-slate-600 flip-rtl">&rsaquo;</li>
            <li class="truncate font-semibold text-[#111111] dark:text-[#F8FAFC]" aria-current="page">{{ $__env->yieldContent('heading', __('site.portal_nav_overview')) }}</li>
          </ol>
        @endif
      </nav>

      <div class="flex items-center gap-1.5">
        {{-- Language --}}
        <div class="flex items-center rounded-lg border border-[#E2E8F0] dark:border-[#26313C] bg-slate-50 dark:bg-[#0F172A] p-0.5 text-xs font-bold" role="group" aria-label="{{ __('site.portal_language') }}">
          @foreach (['en' => 'EN', 'fr' => 'FR', 'ar' => 'عربي'] as $code => $label)
            @php
              $targetUrl = route(
                \Illuminate\Support\Facades\Route::currentRouteName() ?: 'portal.dashboard',
                array_merge(\Illuminate\Support\Facades\Route::current() ? \Illuminate\Support\Facades\Route::current()->parameters() : [], ['locale' => $code])
              );
            @endphp
            <a href="{{ $targetUrl }}" @if ($currentLocale === $code) aria-current="true" @endif class="rounded-md px-2 py-1 transition-colors {{ $currentLocale === $code ? 'bg-[#009EE0] text-white' : 'text-slate-500 dark:text-slate-400 hover:text-[#009EE0]' }}">{{ $label }}</a>
          @endforeach
        </div>

        {{-- Updates bell --}}
        <a href="{{ route('portal.releases.index', $currentLocale) }}" title="{{ __('site.portal_notifications') }}" aria-label="{{ __('site.portal_notifications') }}"
          class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-[#009EE0]">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['bell'] }}" /></svg>
        </a>

        {{-- Theme --}}
        <button type="button" onclick="toggleTheme()" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-[#009EE0]" aria-label="{{ __('site.ui_toggle_theme') }}" title="{{ __('site.ui_toggle_theme') }}">
          <svg class="theme-sun-icon h-5 w-5 text-amber-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
          <svg class="theme-moon-icon h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" /></svg>
        </button>
      </div>
    </header>

    {{-- Content --}}
    <main class="flex-1 p-6 lg:p-8">
      <div class="mx-auto max-w-7xl">
        <h1 class="text-2xl font-extrabold text-[#111111] dark:text-[#F8FAFC] sm:text-3xl" data-animate="fade-up">@yield('heading')</h1>
        <div class="mt-5">@include('portal.partials.flash')</div>
        <div class="mt-6">@yield('portal')</div>
        @include('portal.partials.ai-assistant-slot')
      </div>
    </main>
  </div>

  @include('partials.motion-script')
  @include('portal.partials.once-script')
</body>
</html>
