@extends('portal.layout')
@section('heading', __('site.portal_teaser_nav_'.$feature))
@section('portal')
  <div class="mx-auto max-w-2xl">
    <div data-animate="fade-up" class="relative overflow-hidden rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-8 sm:p-10 text-center shadow-sm">
      <div class="pointer-events-none absolute -top-16 -end-16 h-48 w-48 rounded-full bg-[#009EE0]/10 blur-2xl" aria-hidden="true"></div>

      <span class="relative inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-[#009EE0]/10 text-[#009EE0]" aria-hidden="true">
        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
      </span>

      <h2 class="relative mt-5 text-2xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.portal_teaser_title') }}</h2>
      <p class="relative mt-3 text-[#475569] dark:text-[#94A3B8] leading-relaxed">{{ __('site.portal_teaser_text_'.$feature) }}</p>

      <ul data-animate-children="fade-up" data-stagger="70" class="relative mt-6 space-y-2 text-start text-sm text-[#334155] dark:text-[#CBD5E1]">
        @foreach (['support', 'releases', 'products', 'billing'] as $perk)
          <li class="flex items-start gap-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#10B981]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
            <span>{{ __('site.portal_teaser_perk_'.$perk) }}</span>
          </li>
        @endforeach
      </ul>

      <div class="relative mt-8 flex flex-wrap items-center justify-center gap-3">
        <x-button :href="route('portal.request.create', ['locale' => $currentLocale, 'type' => 'quotation'])">{{ __('site.portal_teaser_buy') }}</x-button>
        <x-button variant="secondary" :href="route('portal.request.create', ['locale' => $currentLocale, 'type' => 'demo'])">{{ __('site.portal_teaser_demo') }}</x-button>
      </div>
    </div>
  </div>
@endsection
