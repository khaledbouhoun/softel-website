@php
  // Standalone dashboard-style error card (no marketing header/footer). Works for the CRM-unreachable page and for
  // 403 / 404 / 419 / 429 / 500 errors raised inside the portal prefix.
  $errorStatus = $errorStatus ?? 503;
  $locale = $currentLocale ?? (in_array(request()->segment(1), ['en', 'fr', 'ar'], true) ? request()->segment(1) : config('app.locale', 'en'));
  $rtl = $isRtl ?? ($locale === 'ar');
  $key = in_array($errorStatus, [403, 404, 419, 429, 500], true) ? 'portal_error_'.$errorStatus : 'portal_unavailable';
  $errorTitle = __('site.'.$key.'_title');
  $errorText = __('site.'.$key.'_text');
  $isOutage = $key === 'portal_unavailable';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ $errorTitle }} | SOFTEL</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script>
    (function () {
      try {
        var stored = localStorage.getItem('theme');
        if (stored === 'dark' || (!stored && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.classList.add('dark');
        }
      } catch (e) { }
    })();
    window.toggleTheme = function () {
      var isDark = document.documentElement.classList.toggle('dark');
      try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) { }
    };
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: { extend: { colors: { softel: { blue: '#009EE0', 'blue-hover': '#0082BA' } } } },
    };
  </script>
  <style>
    body { font-family: {!! $rtl ? "'Alexandria', sans-serif" : "'Readex Pro', sans-serif" !!}; }
    .theme-sun-icon { display: none; }
    html.dark .theme-sun-icon { display: block; }
    html.dark .theme-moon-icon { display: none; }
  </style>
  @include('partials.motion-styles')
</head>
<body class="min-h-screen bg-[#F1F5F9] dark:bg-[#0B1118] text-[#111111] dark:text-[#F8FAFC] antialiased">
  <button type="button" onclick="toggleTheme()" aria-label="{{ __('site.ui_toggle_theme') }}"
          class="fixed top-4 end-4 inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] text-[#475569] dark:text-[#94A3B8] hover:bg-[#F8FAFC] dark:hover:bg-[#16202A]">
    <svg class="theme-moon-icon h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/></svg>
    <svg class="theme-sun-icon h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
  </button>

  <main class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md text-center">
      <img src="{{ asset('images/softel_logo_black.svg') }}" data-light="{{ asset('images/softel_logo_black.svg') }}" data-dark="{{ asset('images/softel_logo_white.svg') }}" alt="SOFTEL" class="mx-auto h-9 w-auto dark:hidden">
      <img src="{{ asset('images/softel_logo_white.svg') }}" alt="" class="mx-auto h-9 w-auto hidden dark:block" aria-hidden="true">

      <div data-animate="fade-up" class="mt-8 rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-8 shadow-sm">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
        </div>
        @unless ($isOutage)
          <p class="mt-4 text-sm font-semibold tracking-widest text-[#64748B] dark:text-[#94A3B8]" dir="ltr">{{ $errorStatus }}</p>
        @endunless
        <h1 class="mt-3 text-xl sm:text-2xl font-extrabold">{{ $errorTitle }}</h1>
        <p class="mt-2 text-sm text-[#475569] dark:text-[#94A3B8]">{{ $errorText }}</p>

        <div class="mt-6 flex flex-col sm:flex-row justify-center gap-3">
          <a href="{{ route('portal.dashboard', $locale) }}"
             class="mx-btn inline-flex items-center justify-center rounded-lg bg-[#009EE0] hover:bg-[#0082BA] px-5 py-2.5 text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 dark:focus:ring-offset-[#0F172A]">
            {{ $isOutage ? __('site.portal_try_again') : __('site.portal_back_dashboard') }}
          </a>
          <a href="{{ route('home', $locale) }}"
             class="inline-flex items-center justify-center rounded-lg border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] px-5 py-2.5 text-sm font-semibold text-[#334155] dark:text-[#CBD5E1] hover:bg-[#F8FAFC] dark:hover:bg-[#16202A]">
            {{ __('site.portal_back_home') }}
          </a>
        </div>
      </div>
    </div>
  </main>
  @include('partials.motion-script')
</body>
</html>
