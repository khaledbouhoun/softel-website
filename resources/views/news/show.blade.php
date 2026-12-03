@extends('layouts.app')

@section('title', $post->title)

@section('content')

    <style>
        .news-prose { line-height: 1.85; }
        .news-prose > * + * { margin-top: 1rem; }
        .news-prose h1, .news-prose h2, .news-prose h3 { font-weight: 800; line-height: 1.3; margin-top: 1.75rem; }
        .news-prose h1 { font-size: 1.6rem; } .news-prose h2 { font-size: 1.35rem; } .news-prose h3 { font-size: 1.15rem; }
        .news-prose ul { list-style: disc; padding-inline-start: 1.5rem; }
        .news-prose ol { list-style: decimal; padding-inline-start: 1.5rem; }
        .news-prose a { color: #009EE0; font-weight: 600; text-decoration: underline; }
        .news-prose blockquote { border-inline-start: 4px solid #009EE0; padding-inline-start: 1rem; color: #64748B; }
        .news-prose img { max-width: 100%; border-radius: .75rem; }
        .news-prose code { background: rgba(100,116,139,.15); padding: .1rem .35rem; border-radius: .25rem; }
    </style>

    <article class="bg-white dark:bg-[#0B0F14] py-16">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-6">
            <a href="{{ route('news.index', $currentLocale) }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#009EE0] hover:text-[#0088c2]">
                <svg class="h-4 w-4 flip-rtl rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                <span>{{ __('site.news_back') }}</span>
            </a>

            <header class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    @if ($post->hasBadge())
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold {{ $post->badgeClasses() }}"
                              @if ($post->badgeStyle()) style="{{ $post->badgeStyle() }}" @endif>{{ $post->badgeText }}</span>
                    @endif
                    @if ($post->publishedAt)
                        <time datetime="{{ $post->publishedAt->toIso8601String() }}" class="text-sm text-[#64748B] dark:text-[#94A3B8]">
                            {{ __('site.news_published_on', ['date' => $post->publishedAt->locale($currentLocale)->translatedFormat('j F Y')]) }}
                        </time>
                    @endif
                </div>
                <h1 dir="auto" class="text-3xl sm:text-4xl font-extrabold leading-tight text-[#111111] dark:text-[#F8FAFC]">{{ $post->title }}</h1>

                @if ($post->eventTime)
                    <p class="inline-flex items-center gap-2 rounded-lg bg-gray-50 dark:bg-[#111820] border border-[#E2E8F0] dark:border-[#26313C] px-4 py-2.5 font-semibold text-[#334155] dark:text-[#CBD5E1]">
                        <svg class="h-5 w-5 shrink-0 text-[#009EE0]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" role="img" aria-label="{{ __('site.news_event_time') }}"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" /></svg>
                        <span dir="auto">{{ $post->eventTime }}</span>
                    </p>
                @endif
            </header>

            @if ($post->imageUrl)
                <img src="{{ $post->imageUrl }}" alt="" class="w-full rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] object-cover max-h-[70vh]">
            @endif

            <div dir="auto" class="news-prose text-[#334155] dark:text-[#CBD5E1]">{!! $post->contentHtml() !!}</div>

            @if ($post->actionUrl)
                <div class="pt-4">
                    <a href="{{ $post->actionUrl }}" target="_blank" rel="noopener noreferrer"
                       class="mx-btn inline-flex items-center gap-2 rounded-xl bg-[#009EE0] px-7 py-3.5 font-bold text-white shadow-lg shadow-[#009EE0]/25 transition hover:bg-[#0088c2] focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 dark:focus:ring-offset-[#0B0F14]">
                        <span dir="auto">{{ $post->actionLabel() }}</span>
                        <svg class="h-4 w-4 flip-rtl" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M10 6H6.75A1.75 1.75 0 0 0 5 7.75v9.5C5 18.22 5.78 19 6.75 19h9.5c.97 0 1.75-.78 1.75-1.75V14" /></svg>
                    </a>
                </div>
            @endif
        </div>
    </article>

@endsection
