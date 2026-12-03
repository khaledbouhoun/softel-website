@extends('layouts.app')

@section('title', __('site.home_company_title'))
@section('description', __('site.home_company_sub'))

@section('content')

    @php
        $arrow = '<svg class="h-4 w-4 flip-rtl" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>';

        $divisions = [
            ['n' => 1, 'href' => route('products.index', $currentLocale), 'icon' => 'M3 7h18M3 12h18M3 17h18M7 3v18'],
            ['n' => 2, 'href' => route('contact.create', $currentLocale), 'icon' => 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4'],
            ['n' => 3, 'href' => route('about', $currentLocale), 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
        ];

        $pillars = [
            1 => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
            2 => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
            3 => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        ];

        $nodes = [
            ['label' => 'erp', 'pos' => 'top-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2', 'icon' => 'M3 7h18M3 12h18M3 17h18M7 3v18'],
            ['label' => 'mobile', 'pos' => 'top-1/2 end-0 -translate-y-1/2', 'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
            ['label' => 'school', 'pos' => 'bottom-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
            ['label' => 'custom', 'pos' => 'top-1/2 start-0 -translate-y-1/2', 'icon' => 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4'],
        ];
    @endphp

    {{-- 1. Executive hero --}}
    <section class="relative overflow-hidden border-b border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#0B0F14]">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute -top-32 end-0 h-[26rem] w-[26rem] rounded-full bg-[#009EE0]/10 blur-3xl dark:bg-[#009EE0]/15"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#e2e8f01f_1px,transparent_1px),linear-gradient(to_bottom,#e2e8f01f_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_at_top,black,transparent_70%)] dark:opacity-20"></div>
        </div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 py-14 lg:grid-cols-12 lg:gap-8 lg:py-20">
            <div class="space-y-6 lg:col-span-7" data-animate-children="fade-up" data-stagger="90">
                <div class="inline-flex items-center gap-2 rounded-full border border-[#009EE0]/20 bg-sky-50 dark:bg-[#009EE0]/10 px-3.5 py-1.5 text-xs font-bold text-[#009EE0]">
                    <span class="h-2 w-2 rounded-full bg-[#009EE0]"></span>
                    <span>{{ __('site.home_company_badge') }}</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-[1.15] tracking-tight text-[#111111] dark:text-[#F8FAFC]">
                    {{ __('site.home_company_title') }}
                </h1>
                <p class="max-w-2xl text-base sm:text-lg leading-relaxed text-[#475569] dark:text-[#94A3B8]">
                    {{ __('site.home_company_sub') }}
                </p>
                <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                    <a href="{{ route('products.index', $currentLocale) }}" class="mx-btn inline-flex items-center justify-center gap-2 rounded-xl bg-[#009EE0] px-7 py-3.5 font-bold text-white shadow-lg shadow-[#009EE0]/25 transition hover:bg-[#0088c2] focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 dark:focus:ring-offset-[#0B0F14]">
                        <span>{{ __('site.home_company_cta_products') }}</span>{!! $arrow !!}
                    </a>
                    <a href="{{ route('contact.create', $currentLocale) }}" class="mx-btn inline-flex items-center justify-center rounded-xl border-2 border-[#009EE0] px-7 py-3 font-bold text-[#009EE0] transition hover:bg-sky-50 dark:hover:bg-[#009EE0]/10 focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 dark:focus:ring-offset-[#0B0F14]">
                        {{ __('site.home_company_cta_contact') }}
                    </a>
                </div>
            </div>

            {{-- Ecosystem visual --}}
            <div class="lg:col-span-5" data-animate="slide-in-end" data-delay="200" role="img" aria-label="{{ __('site.home_company_vis_label') }}">
                <div class="relative mx-auto aspect-square w-full max-w-[26rem]">
                    <div class="absolute inset-6 rounded-full bg-[#009EE0]/20 blur-3xl" aria-hidden="true"></div>
                    <svg class="absolute inset-0 h-full w-full text-[#009EE0]" viewBox="0 0 400 400" fill="none" aria-hidden="true">
                        <circle cx="200" cy="200" r="120" stroke="currentColor" stroke-opacity=".25" stroke-dasharray="4 6" />
                        <circle cx="200" cy="200" r="180" stroke="currentColor" stroke-opacity=".12" />
                        <path d="M200 60v80M200 260v80M60 200h80M260 200h80" stroke="currentColor" stroke-opacity=".5" stroke-width="1.5" />
                    </svg>

                    <div class="absolute start-1/2 top-1/2 flex h-28 w-28 -translate-x-1/2 -translate-y-1/2 rtl:translate-x-1/2 items-center justify-center rounded-3xl border border-[#009EE0]/30 bg-white dark:bg-[#111820] shadow-2xl shadow-[#009EE0]/20">
                        <img src="{{ asset('images/softel_logo_black.svg') }}"
                             data-light="{{ asset('images/softel_logo_black.svg') }}" data-dark="{{ asset('images/softel_logo_white.svg') }}"
                             data-logo-light="{{ asset('images/softel_logo_black.svg') }}" data-logo-dark="{{ asset('images/softel_logo_white.svg') }}"
                             alt="SOFTEL" class="h-8 w-auto max-w-[5.5rem] object-contain">
                    </div>

                    @foreach ($nodes as $node)
                        <div class="absolute {{ $node['pos'] }} flex w-32 flex-col items-center gap-1.5 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] text-[#009EE0] shadow-lg">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $node['icon'] }}" /></svg>
                            </span>
                            <span class="text-[11px] font-bold leading-tight text-[#111111] dark:text-[#F8FAFC]">{{ __('site.home_company_vis_'.$node['label']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 2. SOFTEL at a glance --}}
    <section class="border-b border-[#E2E8F0] dark:border-[#26313C] bg-gray-50 dark:bg-[#0e141b]">
        <dl data-animate-children="fade-up" data-stagger="120" class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 py-8 sm:grid-cols-3 sm:divide-x sm:divide-[#E2E8F0] dark:sm:divide-[#26313C] rtl:sm:divide-x-reverse">
            @foreach (['years', 'local', 'sectors'] as $k)
                <div class="px-4 text-center">
                    <dt class="text-2xl sm:text-3xl font-extrabold text-[#009EE0]" data-counter>{{ __('site.home_company_stat_'.$k.'_value') }}</dt>
                    <dd class="mt-1 text-sm font-semibold text-[#475569] dark:text-[#94A3B8]">{{ __('site.home_company_stat_'.$k) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- 3. Core business divisions --}}
    <section class="bg-white dark:bg-[#0B0F14] py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="mx-auto mb-10 max-w-2xl space-y-2 text-center" data-animate="fade-up">
                <div class="text-xs font-bold uppercase tracking-wider text-[#009EE0]">{{ __('site.home_company_div_badge') }}</div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8FAFC]">{{ __('site.home_company_div_title') }}</h2>
            </div>

            <div class="grid gap-6 md:grid-cols-3" data-animate-children="fade-up" data-stagger="100">
                @foreach ($divisions as $d)
                    <a href="{{ $d['href'] }}" class="group flex flex-col rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-7 shadow-sm mx-card focus:outline-none focus:ring-2 focus:ring-[#009EE0]">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl border border-[#009EE0]/20 bg-sky-50 dark:bg-[#009EE0]/10 text-[#009EE0] transition group-hover:bg-[#009EE0] group-hover:text-white">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $d['icon'] }}" /></svg>
                        </span>
                        <h3 class="mt-5 text-lg font-bold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.home_company_div'.$d['n'].'_title') }}</h3>
                        <p class="mt-2 flex-grow text-sm leading-relaxed text-[#475569] dark:text-[#94A3B8]">{{ __('site.home_company_div'.$d['n'].'_desc') }}</p>
                        <span class="mt-5 inline-flex items-center gap-1.5 border-t border-[#E2E8F0] dark:border-[#26313C] pt-4 text-sm font-bold text-[#009EE0] transition group-hover:gap-2.5">
                            <span>{{ __('site.home_company_div'.$d['n'].'_cta') }}</span>{!! $arrow !!}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Why partner with SOFTEL --}}
    <section class="border-y border-[#E2E8F0] dark:border-[#26313C] bg-gray-50 dark:bg-[#0e141b] py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="mx-auto mb-10 max-w-2xl space-y-2 text-center" data-animate="fade-up">
                <div class="text-xs font-bold uppercase tracking-wider text-[#009EE0]">{{ __('site.home_company_why_badge') }}</div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8FAFC]">{{ __('site.home_company_why_title') }}</h2>
            </div>

            <div class="grid gap-8 md:grid-cols-3" data-animate-children="fade-up" data-stagger="100">
                @foreach ($pillars as $n => $icon)
                    <div class="flex items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#009EE0] text-white shadow-md shadow-[#009EE0]/25">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                        </span>
                        <div>
                            <h3 class="font-bold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.home_company_why'.$n.'_title') }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#475569] dark:text-[#94A3B8]">{{ __('site.home_company_why'.$n.'_desc') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4b. Latest news (pinned first); hidden when there is nothing to show --}}
    @if (isset($latestNews) && $latestNews->isNotEmpty())
        <section class="bg-white dark:bg-[#0B0F14] py-16 lg:py-20 border-t border-[#E2E8F0] dark:border-[#26313C]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="mb-10 flex flex-wrap items-end justify-between gap-4" data-animate="fade-up">
                    <div class="space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#009EE0]">{{ __('site.news_badge') }}</div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8FAFC]">{{ __('site.news_title') }}</h2>
                    </div>
                    <a href="{{ route('news.index', $currentLocale) }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#009EE0] hover:text-[#0088c2]">
                        <span>{{ __('site.news_all') }}</span>{!! $arrow !!}
                    </a>
                </div>
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-animate-children="fade-up" data-stagger="80">
                    @foreach ($latestNews as $post)
                        <x-news-card :post="$post" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Compact corporate call to action --}}
    <section class="relative overflow-hidden bg-[#010101] py-14 text-white">
        <div class="pointer-events-none absolute -top-24 end-0 h-72 w-72 rounded-full bg-[#009EE0]/20 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-8 px-4 sm:px-6 lg:grid-cols-12">
            <div class="space-y-3 lg:col-span-7" data-animate="slide-in">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ __('site.home_company_cta_title') }}</h2>
                <p class="max-w-xl text-gray-300">{{ __('site.home_company_cta_sub') }}</p>
                <div class="flex flex-wrap gap-x-6 gap-y-2 pt-2 text-sm font-semibold text-gray-200" dir="ltr">
                    <a href="tel:+213798757380" class="transition-colors hover:text-[#009EE0]">0798 75 73 80</a>
                    <a href="tel:+213558925355" class="transition-colors hover:text-[#009EE0]">0558 92 53 55</a>
                    <a href="mailto:info@softel.dz" class="transition-colors hover:text-[#009EE0]">info@softel.dz</a>
                </div>
            </div>
            <div class="lg:col-span-5 lg:text-end" data-animate="slide-in-end" data-delay="120">
                <a href="{{ route('contact.create', $currentLocale) }}" class="mx-btn inline-flex items-center justify-center gap-2 rounded-xl bg-[#009EE0] px-7 py-3.5 font-bold text-white shadow-lg shadow-[#009EE0]/25 transition hover:bg-[#0088c2] focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 focus:ring-offset-[#010101]">
                    <span>{{ __('site.home_company_cta_button') }}</span>{!! $arrow !!}
                </a>
            </div>
        </div>
    </section>

@endsection
