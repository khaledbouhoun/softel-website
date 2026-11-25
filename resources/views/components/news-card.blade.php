@props(['post'])

{{-- One news card: badge, image, event time, excerpt and (optional) call-to-action. Pinned posts are highlighted. --}}
<article
  class="group flex flex-col overflow-hidden rounded-2xl border bg-white dark:bg-[#111820] mx-card {{ $post->isPinned ? 'border-[#009EE0] ring-1 ring-[#009EE0]/40 shadow-md shadow-[#009EE0]/10' : 'border-[#E2E8F0] dark:border-[#26313C]' }}">
  @if ($post->imageUrl)
    <a href="{{ route('news.show', [$currentLocale, $post->slug]) }}" class="block aspect-[16/9] overflow-hidden bg-gray-100 dark:bg-[#0B0F14]" tabindex="-1" aria-hidden="true">
      <img src="{{ $post->imageUrl }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
    </a>
  @endif

  <div class="flex flex-grow flex-col gap-3 p-6">
    <div class="flex flex-wrap items-center gap-2">
      @if ($post->hasBadge())
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold {{ $post->badgeClasses() }}"
              @if ($post->badgeStyle()) style="{{ $post->badgeStyle() }}" @endif>{{ $post->badgeText }}</span>
      @endif
      @if ($post->isPinned)
        <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#009EE0]">
          <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M10.9 2.1a1 1 0 0 0-1.8 0L7.6 5.4 4 6a1 1 0 0 0-.6 1.7l2.6 2.6-.6 3.6a1 1 0 0 0 1.4 1l3.2-1.7 3.2 1.7a1 1 0 0 0 1.4-1l-.6-3.6 2.6-2.6A1 1 0 0 0 16 6l-3.6-.6-1.5-3.3Z"/></svg>
          {{ __('site.news_pinned') }}
        </span>
      @endif
    </div>

    <h3 dir="auto" class="text-lg font-bold leading-snug text-[#111111] dark:text-[#F8FAFC]">
      <a href="{{ route('news.show', [$currentLocale, $post->slug]) }}" class="hover:text-[#009EE0] focus:outline-none focus:underline">{{ $post->title }}</a>
    </h3>

    @if ($post->eventTime)
      <p class="inline-flex items-center gap-2 rounded-lg bg-gray-50 dark:bg-[#0B0F14] border border-[#E2E8F0] dark:border-[#26313C] px-3 py-2 text-sm font-semibold text-[#334155] dark:text-[#CBD5E1]">
        <svg class="h-4 w-4 shrink-0 text-[#009EE0]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" role="img" aria-label="{{ __('site.news_event_time') }}"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" /></svg>
        <span dir="auto">{{ $post->eventTime }}</span>
      </p>
    @endif

    @if ($post->excerpt !== '')
      <p dir="auto" class="flex-grow text-sm leading-relaxed text-[#475569] dark:text-[#94A3B8]">{{ $post->excerpt }}</p>
    @endif

    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-[#E2E8F0] dark:border-[#26313C] pt-4">
      @if ($post->actionUrl)
        <a href="{{ $post->actionUrl }}" target="_blank" rel="noopener noreferrer"
           class="mx-btn inline-flex items-center gap-2 rounded-lg bg-[#009EE0] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#0088c2] focus:outline-none focus:ring-2 focus:ring-[#009EE0] focus:ring-offset-2 dark:focus:ring-offset-[#111820]">
          <span dir="auto">{{ $post->actionLabel() }}</span>
          <svg class="h-4 w-4 flip-rtl" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M10 6H6.75A1.75 1.75 0 0 0 5 7.75v9.5C5 18.22 5.78 19 6.75 19h9.5c.97 0 1.75-.78 1.75-1.75V14" /></svg>
        </a>
      @endif
      <a href="{{ route('news.show', [$currentLocale, $post->slug]) }}"
         class="inline-flex items-center gap-1.5 text-sm font-bold text-[#009EE0] hover:text-[#0088c2]">
        <span>{{ __('site.news_read_more') }}</span>
        <svg class="h-4 w-4 flip-rtl" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
      </a>
    </div>
  </div>
</article>
