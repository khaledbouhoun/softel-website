@props(['post'])

{{-- One news post, Instagram-style: author header, square media, action row, caption. Pinned posts are marked. --}}
@php($url = route('news.show', [$currentLocale, $post->slug]))
<article class="group flex flex-col overflow-hidden rounded-2xl border bg-white dark:bg-[#111820] mx-card {{ $post->isPinned ? 'border-[#009EE0] ring-1 ring-[#009EE0]/40' : 'border-[#E2E8F0] dark:border-[#26313C]' }}">
  {{-- Header: avatar, name, age --}}
  <header class="flex items-center gap-3 px-4 py-3">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-tr from-[#009EE0] via-[#7C3AED] to-[#F472B6] p-[2px]">
      <span class="flex h-full w-full items-center justify-center rounded-full bg-white p-1.5 dark:bg-[#111820]">
        <img src="{{ asset('images/softel_logo_black.svg') }}" data-light="{{ asset('images/softel_logo_black.svg') }}" data-dark="{{ asset('images/softel_logo_white.svg') }}" alt="" class="h-full w-full object-contain">
      </span>
    </span>
    <div class="min-w-0 flex-1 leading-tight">
      <p class="text-sm font-bold text-[#111111] dark:text-[#F8FAFC]" dir="ltr">Softel</p>
      @if ($post->timeAgo())
        <time datetime="{{ $post->publishedAt->toIso8601String() }}" class="text-xs text-[#64748B] dark:text-[#94A3B8]">{{ $post->timeAgo() }}</time>
      @endif
    </div>
    @if ($post->isPinned)
      <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#009EE0]">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M10.9 2.1a1 1 0 0 0-1.8 0L7.6 5.4 4 6a1 1 0 0 0-.6 1.7l2.6 2.6-.6 3.6a1 1 0 0 0 1.4 1l3.2-1.7 3.2 1.7a1 1 0 0 0 1.4-1l-.6-3.6 2.6-2.6A1 1 0 0 0 16 6l-3.6-.6-1.5-3.3Z"/></svg>
        {{ __('site.news_pinned') }}
      </span>
    @endif
  </header>

  {{-- Media: square, like a feed post. Text-only posts get a branded tile showing the title. --}}
  <a href="{{ $url }}" class="relative block aspect-square overflow-hidden bg-gray-100 dark:bg-[#0B0F14]" tabindex="-1" aria-hidden="true">
    @if ($post->imageUrl)
      <img src="{{ $post->imageUrl }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
    @else
      <div class="flex h-full w-full items-center justify-center p-8 text-center" style="background: {{ $post->tileBackground() }};">
        <span dir="auto" class="line-clamp-6 text-2xl font-extrabold leading-snug text-white">{{ $post->title }}</span>
      </div>
    @endif
    @if ($post->hasBadge())
      <span class="absolute start-3 top-3 inline-flex items-center rounded-full px-3 py-1 text-xs font-bold shadow-sm backdrop-blur {{ $post->badgeClasses() }}"
            @if ($post->badgeStyle()) style="{{ $post->badgeStyle() }}" @endif>{{ $post->badgeText }}</span>
    @endif
  </a>

  {{-- Caption --}}
  <div class="flex flex-grow flex-col gap-2 px-4 pb-4 pt-3">
    <p dir="auto" class="text-sm leading-relaxed text-[#334155] dark:text-[#CBD5E1]">
      <a href="{{ $url }}" class="font-bold text-[#111111] hover:text-[#009EE0] dark:text-[#F8FAFC]">{{ $post->title }}</a>
      @if ($post->excerpt !== '')
        <span class="line-clamp-3">{{ $post->excerpt }}</span>
      @endif
    </p>

    @if ($post->eventTime)
      <p class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-gray-50 px-3 py-1.5 text-xs font-semibold text-[#334155] dark:border-[#26313C] dark:bg-[#0B0F14] dark:text-[#CBD5E1]">
        <svg class="h-4 w-4 shrink-0 text-[#009EE0]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" role="img" aria-label="{{ __('site.news_event_time') }}"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" /></svg>
        <span dir="auto">{{ $post->eventTime }}</span>
      </p>
    @endif

    @if ($post->actionUrl)
      <a href="{{ $post->actionUrl }}" target="_blank" rel="noopener noreferrer"
         class="mx-btn mt-1 inline-flex w-full items-center justify-center rounded-lg bg-[#009EE0] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#0088c2] focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 dark:focus:ring-offset-[#111820]">
        <span dir="auto">{{ $post->actionLabel() }}</span>
      </a>
    @endif
  </div>
</article>
