@extends('portal.layout')
@section('heading', __('site.portal_welcome', ['name' => $overview['account']['name'] ?? '']))

@php
  use App\Support\PortalFormat;

  $m = $overview['maintenance'] ?? null;            // null for accounts that are not customers yet
  $mStatus = is_array($m) ? ($m['status'] ?? 'none') : null; // active | expiring_soon | expired | none
  $mDays = is_array($m) && isset($m['days_remaining']) ? (int) $m['days_remaining'] : null;
  $mDate = is_array($m) ? PortalFormat::date($m['expires_at'] ?? null) : '';
  $isProspectView = \App\Http\Middleware\PortalCustomerOnly::isProspect(session(\App\Services\PortalSession::ACCOUNT, []));
  $card = 'rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-5';

  $banner = match ($mStatus) {
    'active' => ['emerald', '🟢', __('site.portal_banner_active', ['date' => $mDate]), false],
    'expiring_soon' => ['amber', '🟡', __('site.portal_banner_expiring', ['days' => $mDays, 'date' => $mDate]), true],
    'expired' => ['red', '🔴', __('site.portal_banner_expired', ['date' => $mDate]), true],
    'none' => ['slate', 'ℹ️', __('site.portal_banner_none'), false],
    default => null,
  };
  $bannerStyles = [
    'emerald' => 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300',
    'amber' => 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300',
    'red' => 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800 text-red-700 dark:text-red-300',
    'slate' => 'bg-slate-50 dark:bg-slate-800/40 border-[#E2E8F0] dark:border-[#26313C] text-slate-600 dark:text-slate-300',
  ];

  $renewalValue = match ($mStatus) {
    'expired' => __('site.portal_billing_expired'),
    'active', 'expiring_soon' => $mDays !== null ? __('site.portal_kpi_days', ['days' => $mDays]) : '—',
    default => '—',
  };
  $renewalTone = match ($mStatus) {
    'expired' => 'text-[#EF4444]',
    'expiring_soon' => 'text-[#F59E0B]',
    'active' => 'text-[#10B981]',
    default => 'text-[#111111] dark:text-[#F8FAFC]',
  };
@endphp

@section('portal')
  {{-- Subscription banner --}}
  @if ($banner)
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 {{ $bannerStyles[$banner[0]] }}" role="status">
      <span class="font-semibold">{{ $banner[1] }} {{ $banner[2] }}</span>
      @if ($banner[3])
        <a href="{{ route('portal.billing.index', $currentLocale) }}" class="mx-btn rounded-lg bg-[#009EE0] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0082BA] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0] focus-visible:ring-offset-2">{{ __('site.portal_renew_now') }}</a>
      @endif
    </div>
  @endif

  @if ($isProspectView)
    {{-- New clients: one obvious way forward instead of empty licence/renewal counters --}}
    <section class="{{ $card }} sm:p-6" data-testid="prospect-get-started" aria-labelledby="get-started-heading">
      <h2 id="get-started-heading" class="text-xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.portal_start_title') }}</h2>
      <p class="mt-1 text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_start_text') }}</p>
      <div class="mt-5 grid gap-3 sm:grid-cols-3">
        @foreach (['demo' => 'portal_choice_presentation', 'trial' => 'portal_choice_demo_version', 'quotation' => 'portal_choice_quotation'] as $startType => $startKey)
          <a href="{{ route('portal.request.create', ['locale' => $currentLocale, 'type' => $startType]) }}"
            class="group flex h-full flex-col rounded-xl border-2 border-[#E2E8F0] dark:border-[#26313C] p-4 transition-colors hover:border-[#009EE0] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0]">
            <span class="font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.'.$startKey) }}</span>
            <span class="mt-1 flex-1 text-xs text-[#64748B] dark:text-[#94A3B8]">{{ __('site.'.$startKey.'_text') }}</span>
            <span class="mt-3 text-sm font-semibold text-[#009EE0]">{{ __('site.portal_start_cta') }} <span aria-hidden="true" class="inline-block flip-rtl transition-transform group-hover:translate-x-0.5">&rarr;</span></span>
          </a>
        @endforeach
      </div>
    </section>
  @else
  {{-- KPI cards --}}
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-animate-children="fade-up" data-stagger="70">
    <div class="{{ $card }} mx-card">
      <p class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_kpi_products') }}</p>
      <p data-counter class="mt-1 text-3xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ (int) ($overview['products_count'] ?? 0) }}</p>
    </div>
    <div class="{{ $card }} mx-card">
      <p class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_kpi_open_interventions') }}</p>
      <p data-counter class="mt-1 text-3xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ (int) ($overview['open_interventions_count'] ?? 0) }}</p>
    </div>
    <div class="{{ $card }} mx-card">
      <p class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_kpi_renewal') }}</p>
      <p data-counter class="mt-1 text-3xl font-extrabold {{ $renewalTone }}">{{ $renewalValue }}</p>
    </div>
    <div class="{{ $card }} mx-card">
      <p class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_kpi_appointments') }}</p>
      <p data-counter class="mt-1 text-3xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ (int) ($overview['upcoming_appointments_count'] ?? 0) }}</p>
    </div>
  </div>
  @endif

  <div class="mt-8 grid gap-8 lg:grid-cols-3">
    {{-- Left: upcoming appointments (customers) or unified demos & trials (prospects) --}}
    @if ($isProspectView)
      <section class="lg:col-span-2" data-testid="prospect-demos-trials" aria-labelledby="demos-trials-heading">
        <h2 id="demos-trials-heading" class="text-lg font-extrabold">{{ __('site.portal_demos_trials_title') }}</h2>
        <p class="mt-1 text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_demos_trials_text') }}</p>

        <h3 class="mt-5 text-xs font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_demos_subtitle_appointments') }}</h3>
        <div class="mt-2 space-y-3" data-animate-children="fade-up" data-stagger="70">
          @forelse (($overview['upcoming_appointments'] ?? []) as $appt)
            @include('portal.partials.appointment-card', ['appt' => $appt])
          @empty
            <x-empty-state :title="__('site.portal_no_upcoming')" :text="__('site.portal_no_upcoming_text')">
              <x-button :href="route('portal.request.create', $currentLocale)">{{ __('site.portal_nav_new_request') }}</x-button>
            </x-empty-state>
          @endforelse
        </div>

        <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_demos_subtitle_trials') }}</h3>
        <div class="mt-2 grid gap-3 md:grid-cols-2" data-animate-children="fade-up" data-stagger="70">
          @forelse (($overview['active_trials'] ?? []) as $trial)
            @include('portal.partials.trial-card', ['trial' => $trial])
          @empty
            <x-empty-state class="md:col-span-2" :title="__('site.portal_no_trials')" :text="__('site.portal_no_trials_text')" />
          @endforelse
        </div>
      </section>
    @else
    <div class="lg:col-span-2">
      <h2 class="text-lg font-extrabold">{{ __('site.portal_upcoming') }}</h2>
      <div class="mt-3 space-y-3" data-animate-children="fade-up" data-stagger="70">
        @forelse (($overview['upcoming_appointments'] ?? []) as $appt)
          @include('portal.partials.appointment-card', ['appt' => $appt])
        @empty
          <x-empty-state :title="__('site.portal_no_upcoming')" :text="__('site.portal_no_upcoming_text')">
            <x-button :href="route('portal.request.create', $currentLocale)">{{ __('site.portal_nav_new_request') }}</x-button>
          </x-empty-state>
        @endforelse
      </div>
    </div>

    @endif

    {{-- Right: trials + quick links --}}
    <div class="space-y-8 lg:col-span-1">
      @unless ($isProspectView)
      <div>
        <h2 class="text-lg font-extrabold">{{ __('site.portal_active_trials') }}</h2>
        <div class="mt-3 space-y-3" data-animate-children="fade-up" data-stagger="70">
          @forelse (($overview['active_trials'] ?? []) as $trial)
            @include('portal.partials.trial-card', ['trial' => $trial])
          @empty
            <x-empty-state :title="__('site.portal_no_trials')" />
          @endforelse
        </div>
      </div>
      @endunless

      <div>
        <h2 class="text-lg font-extrabold">{{ __('site.portal_quick_links') }}</h2>
        <div class="mt-3 space-y-2" data-animate-children="fade-up" data-stagger="70">
          <a href="{{ route('portal.interventions.create', $currentLocale) }}" class="{{ $card }} mx-card !py-3 flex items-center justify-between text-sm font-semibold hover:border-[#009EE0] hover:text-[#009EE0] transition-colors">
            <span>{{ __('site.portal_quick_new_support') }}</span><span aria-hidden="true" class="flip-rtl">&rarr;</span>
          </a>
          <a href="{{ route('portal.request.create', $currentLocale) }}" class="{{ $card }} mx-card !py-3 flex items-center justify-between text-sm font-semibold hover:border-[#009EE0] hover:text-[#009EE0] transition-colors">
            <span>{{ __('site.portal_nav_new_request') }}</span><span aria-hidden="true" class="flip-rtl">&rarr;</span>
          </a>
        </div>
      </div>
    </div>
  </div>
@endsection
