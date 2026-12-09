@php
  // SEO head tags shared by the public layout. Pages set @section('title') and, optionally,
  // @section('description'); everything else (canonical, hreflang, Open Graph) is derived
  // from the current named route so every localized URL points at its siblings.
  $seoLocales = ['en' => 'en_US', 'fr' => 'fr_FR', 'ar' => 'ar_DZ'];
  $seoRoute = request()->route();
  $seoRouteName = $seoRoute?->getName();
  $seoParams = $seoRoute?->parameters() ?? [];
  // Single-language pages (e.g. /parentapp) have no localized siblings: no hreflang alternates.
  $seoSingleLocale = $singleLocalePage ?? false;
  $seoUrlFor = function (string $locale) use ($seoRouteName, $seoParams, $seoSingleLocale) {
      if ($seoSingleLocale && $seoRouteName) {
          return route($seoRouteName, $seoParams);
      }

      return $seoRouteName
          ? route($seoRouteName, array_merge($seoParams, ['locale' => $locale]))
          : url('/'.$locale);
  };
  // Customer dashboard, error pages ($exception is set by Laravel's error views) and anything
  // that is not a named public page stay out of search engines.
  $seoIndexable = $seoRouteName !== null
      && ! str_starts_with($seoRouteName, 'portal.')
      && ! isset($exception);
  $seoTitle = trim($__env->yieldContent('title', config('app.name', 'SOFTEL'))).' | SOFTEL';
  $seoDescription = \Illuminate\Support\Str::limit(
      trim(preg_replace('/\s+/', ' ', strip_tags($__env->yieldContent('description', __('site.home_company_sub'))))),
      160
  );
  $seoCanonical = $seoUrlFor($currentLocale);
@endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDescription }}">
@if ($seoIndexable)
  <link rel="canonical" href="{{ $seoCanonical }}">
@unless ($seoSingleLocale)
@foreach ($seoLocales as $seoLocale => $seoOg)
  <link rel="alternate" hreflang="{{ $seoLocale }}" href="{{ $seoUrlFor($seoLocale) }}">
@endforeach
  <link rel="alternate" hreflang="x-default" href="{{ $seoUrlFor(config('app.fallback_locale', 'en')) }}">
@endunless
@else
  <meta name="robots" content="noindex, nofollow">
@endif
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="SOFTEL">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDescription }}">
  <meta property="og:url" content="{{ $seoCanonical }}">
  <meta property="og:locale" content="{{ $seoLocales[$currentLocale] ?? 'en_US' }}">
@foreach ($seoSingleLocale ? [] : $seoLocales as $seoLocale => $seoOg)
@if ($seoLocale !== $currentLocale)
  <meta property="og:locale:alternate" content="{{ $seoOg }}">
@endif
@endforeach
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="{{ $seoTitle }}">
  <meta name="twitter:description" content="{{ $seoDescription }}">
@if ($seoRouteName === 'home')
  <script type="application/ld+json">{!! json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'Organization',
      'name' => 'SOFTEL',
      'url' => url('/'),
      'logo' => asset('images/softel_logo_black.svg'),
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
