@extends('portal.layout')
@section('heading', __('site.portal_billing'))

@php
  use App\Support\PortalFormat;

  $sub = (array) ($billing['subscription'] ?? []);
  $status = (string) ($sub['status'] ?? 'none'); // active | expiring_soon | expired | none
  $days = isset($sub['days_remaining']) ? (int) $sub['days_remaining'] : null;
  $pending = (array) ($billing['pending_renewal'] ?? []);
  $pendingStatus = (string) ($pending['status'] ?? '');   // pending_quote | quoted
  $invoices = (array) ($billing['invoices'] ?? []);
  $money = fn ($n) => number_format((float) $n, 0, ',', ' ');
  $cardClass = 'rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-5';
@endphp

@section('portal')
  <div x-data="{ renew: @js($errors->hasAny(['years', 'workstations_count', 'dossiers_count', 'notes'])) }" @keydown.escape.window="renew = false">

    {{-- Renewal tracker: waiting for Softel's price, then ready for cash payment --}}
    @if ($pending)
      @if ($pendingStatus === 'quoted')
        <div class="mb-5 rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/20 p-5" role="status">
          <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300">🟢 {{ __('site.portal_billing_quoted', ['amount' => $money($pending['amount_dzd'] ?? 0).' '.__('site.portal_billing_currency')]) }}</p>
          <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-300">
            {{ __('site.portal_billing_reference') }}: <span class="text-xl font-extrabold tracking-wide" dir="ltr">{{ $pending['reference'] ?? '' }}</span>
          </p>
          <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-300">{{ __('site.portal_billing_reference_hint') }} {{ __('site.portal_renewal_cash_notice') }}</p>
        </div>
      @else
        <x-alert type="warning" class="mb-5">
          <span class="font-semibold">🟡 {{ __('site.portal_billing_pending_quote') }}</span>
          — {{ __('site.portal_billing_years_n', ['n' => $pending['years'] ?? 1]) }}, {{ __('site.portal_billing_workstations_n', ['n' => $pending['workstations_count'] ?? 1]) }}, {{ __('site.portal_billing_dossiers_n', ['n' => $pending['dossiers_count'] ?? 1]) }}.
        </x-alert>
      @endif
    @endif

    {{-- A. Subscription status --}}
    <div class="grid gap-4 md:grid-cols-2" data-animate-children="fade-up" data-stagger="80">
      <div class="{{ $cardClass }} mx-card">
        <p class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_billing_license_card') }}</p>
        <p class="mt-2 flex items-center gap-2 text-lg font-extrabold">
          <span class="text-[#10B981]" aria-hidden="true">✅</span> {{ __('site.portal_lifetime_license') }}
        </p>
      </div>

      <div class="{{ $cardClass }} mx-card">
        <div class="flex items-start justify-between gap-3">
          <p class="text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_billing_plan_card') }}</p>
          @if ($status === 'expired')
            <x-status-badge tone="danger" :label="__('site.portal_billing_expired')" />
          @elseif ($status === 'expiring_soon')
            <x-status-badge tone="warning" :label="__('site.portal_billing_expiring_soon', ['days' => $days])" />
          @elseif ($status === 'active')
            <x-status-badge tone="success" :label="__('site.portal_billing_active')" />
          @else
            <x-status-badge tone="neutral" :label="__('site.portal_billing_none')" />
          @endif
        </div>
        @if (! empty($sub['expires_at']))
          <p class="mt-2 text-lg font-extrabold">{{ __('site.portal_billing_expires_on', ['date' => PortalFormat::date($sub['expires_at'])]) }}</p>
        @endif
        <div class="mt-4">
          <button type="button" @click="renew = true" class="mx-btn bg-[#009EE0] hover:bg-[#0082BA] text-white font-semibold rounded-lg px-4 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#009EE0] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0F172A]">
            {{ __('site.portal_renew_maintenance') }}
          </button>
        </div>
      </div>
    </div>

    {{-- B. Renewal modal --}}
    {{-- Outer wrapper only toggles display; Alpine waits for the backdrop/panel leave transitions before hiding it. --}}
    <div x-cloak x-show="renew" class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="renew-title">
      <div x-show="renew" class="absolute inset-0 bg-slate-900/60" @click="renew = false" aria-hidden="true"
        x-transition:enter="transition-opacity duration-200 ease-out motion-reduce:transition-none"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-150 ease-in motion-reduce:transition-none"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
      <form x-show="renew" method="POST" action="{{ route('portal.billing.renew', $currentLocale) }}"
        x-transition:enter="transition-all duration-200 ease-out transform motion-reduce:transition-none"
        x-transition:enter-start="opacity-0 scale-95 motion-reduce:scale-100" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition-all duration-150 ease-in transform motion-reduce:transition-none"
        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95 motion-reduce:scale-100"
        class="relative w-full max-w-md rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] p-6 shadow-xl">
        @csrf
        <h2 id="renew-title" class="text-lg font-extrabold">{{ __('site.portal_billing_modal_title') }}</h2>
        <p class="mt-2 text-sm text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_billing_modal_included') }}</p>

        <label for="renew-years" class="mt-5 block text-sm font-semibold">{{ __('site.portal_billing_years') }}</label>
        <select id="renew-years" name="years" class="mt-1 w-full rounded-lg border border-[#CBD5E1] dark:border-[#26313C] bg-white dark:bg-[#0F172A] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#009EE0]">
          @foreach ([1, 2, 3] as $n)
            <option value="{{ $n }}" @selected((int) old('years', $pending['years'] ?? 1) === $n)>{{ __('site.portal_billing_years_n', ['n' => $n]) }}</option>
          @endforeach
        </select>
        @error('years')<p class="mt-1 text-sm text-[#EF4444]">{{ $message }}</p>@enderror

        <div class="mt-4 grid grid-cols-2 gap-3">
          <div>
            <label for="renew-ws" class="block text-sm font-semibold">{{ __('site.portal_billing_workstations') }}</label>
            <input id="renew-ws" name="workstations_count" type="number" min="1" max="999" required value="{{ old('workstations_count', $pending['workstations_count'] ?? 1) }}" dir="ltr" class="mt-1 w-full rounded-lg border border-[#CBD5E1] dark:border-[#26313C] bg-white dark:bg-[#0F172A] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#009EE0]">
            @error('workstations_count')<p class="mt-1 text-sm text-[#EF4444]">{{ $message }}</p>@enderror
          </div>
          <div>
            <label for="renew-db" class="block text-sm font-semibold">{{ __('site.portal_billing_dossiers') }}</label>
            <input id="renew-db" name="dossiers_count" type="number" min="1" max="999" required value="{{ old('dossiers_count', $pending['dossiers_count'] ?? 1) }}" dir="ltr" class="mt-1 w-full rounded-lg border border-[#CBD5E1] dark:border-[#26313C] bg-white dark:bg-[#0F172A] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#009EE0]">
            @error('dossiers_count')<p class="mt-1 text-sm text-[#EF4444]">{{ $message }}</p>@enderror
          </div>
        </div>

        <label for="renew-notes" class="mt-4 block text-sm font-semibold">{{ __('site.portal_billing_notes') }}</label>
        <textarea id="renew-notes" name="notes" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border border-[#CBD5E1] dark:border-[#26313C] bg-white dark:bg-[#0F172A] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#009EE0]">{{ old('notes', $pending['notes'] ?? '') }}</textarea>
        @error('notes')<p class="mt-1 text-sm text-[#EF4444]">{{ $message }}</p>@enderror

        <p class="mt-3 text-xs text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_billing_quote_hint') }}</p>

        <x-alert type="info" class="mt-4">{{ __('site.portal_renewal_cash_notice') }}</x-alert>

        <div class="mt-5 flex justify-end gap-2">
          <x-button type="button" variant="secondary" @click="renew = false">{{ __('site.portal_billing_cancel') }}</x-button>
          <x-button>{{ __('site.portal_billing_send_quote') }}</x-button>
        </div>
      </form>
    </div>

    {{-- C. Invoices & receipts --}}
    <div class="mt-8" data-animate="fade-up">
      <h2 class="text-lg font-extrabold">{{ __('site.portal_billing_invoices') }}</h2>
      @if (count($invoices) === 0)
        <x-empty-state :title="__('site.portal_billing_no_documents')" class="mt-3" />
      @else
        <div class="mt-3 overflow-x-auto {{ $cardClass }} !p-0">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-[#E2E8F0] dark:border-[#26313C] text-start text-xs font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">
                @foreach (['number', 'type', 'date', 'amount', 'status', 'download'] as $col)
                  <th scope="col" class="px-4 py-3 text-start">{{ __('site.portal_billing_col_'.$col) }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#26313C]">
              @foreach ($invoices as $inv)
                @php $paid = ($inv['status'] ?? '') === 'paid_cash'; @endphp
                <tr>
                  <td class="px-4 py-3 font-semibold" dir="ltr">{{ $inv['number'] ?? '#'.($inv['id'] ?? '') }}</td>
                  <td class="px-4 py-3">{{ ($inv['type'] ?? '') === 'maintenance' ? __('site.portal_invoice_type_maintenance') : __('site.portal_invoice_type_license') }}</td>
                  <td class="px-4 py-3 whitespace-nowrap">{{ PortalFormat::date($inv['date'] ?? null) }}</td>
                  <td class="px-4 py-3 whitespace-nowrap" dir="ltr">{{ $money($inv['amount'] ?? 0) }}</td>
                  <td class="px-4 py-3">
                    <x-status-badge :tone="$paid ? 'success' : 'warning'" :label="($paid ? '🟢 ' : '🟡 ').($paid ? __('site.portal_invoice_paid_cash') : __('site.portal_invoice_pending_cash'))" />
                  </td>
                  <td class="px-4 py-3">
                    @if (! empty($inv['id']) && ! empty($inv['has_pdf']))
                      <a href="{{ route('portal.billing.invoice', ['locale' => $currentLocale, 'id' => $inv['id']]) }}" class="font-semibold text-[#009EE0] hover:underline">{{ __('site.portal_download') }}</a>
                    @else
                      <span class="text-[#64748B] dark:text-[#94A3B8]" title="{{ __('site.portal_billing_pdf_pending') }}">—</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>
@endsection
