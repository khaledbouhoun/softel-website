@extends('layouts.app')

@section('title', __('site.nav_news'))

@section('content')

    <section class="bg-gray-50 dark:bg-[#0e141b] border-b border-[#E2E8F0] dark:border-[#26313C] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="max-w-3xl space-y-4" data-animate-children="fade-up" data-stagger="90">
                <div class="inline-flex items-center gap-2 text-[#009EE0] font-bold text-xs uppercase tracking-wider">
                    <span class="w-6 h-0.5 bg-[#009EE0]"></span>
                    <span>{{ __('site.news_badge') }}</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.news_title') }}</h1>
                <p class="text-lg text-[#475569] dark:text-[#94A3B8] leading-relaxed">{{ __('site.news_subtitle') }}</p>
            </div>
        </div>
    </section>

    <section class="py-20 bg-white dark:bg-[#0B0F14]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            @if ($posts->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" data-animate-children="fade-up" data-stagger="70">
                    @foreach ($posts as $post)
                        <x-news-card :post="$post" />
                    @endforeach
                </div>

                @if ($lastPage > 1)
                    <nav class="mt-12 flex items-center justify-center gap-3" aria-label="Pagination">
                        @if ($currentPage > 1)
                            <a href="{{ route('news.index', $currentLocale) }}?page={{ $currentPage - 1 }}"
                               class="rounded-lg border border-[#E2E8F0] dark:border-[#26313C] px-4 py-2 text-sm font-bold text-[#009EE0] hover:bg-sky-50 dark:hover:bg-[#009EE0]/10">{{ __('site.news_prev') }}</a>
                        @endif
                        <span class="text-sm text-[#64748B] dark:text-[#94A3B8]" dir="ltr">{{ $currentPage }} / {{ $lastPage }}</span>
                        @if ($currentPage < $lastPage)
                            <a href="{{ route('news.index', $currentLocale) }}?page={{ $currentPage + 1 }}"
                               class="rounded-lg border border-[#E2E8F0] dark:border-[#26313C] px-4 py-2 text-sm font-bold text-[#009EE0] hover:bg-sky-50 dark:hover:bg-[#009EE0]/10">{{ __('site.news_next') }}</a>
                        @endif
                    </nav>
                @endif
            @else
                <x-empty-state :title="__('site.news_empty_title')" :text="__('site.news_empty_desc')" />
            @endif
        </div>
    </section>

@endsection
