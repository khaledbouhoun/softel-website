{{-- The customer's exact licence (plan, version, modules, extensions) from the CRM "configuration". Expects $configuration. --}}
@php
  $cfg = (array) $configuration;
  $locale = app()->getLocale();
  $label = fn (array $i) => (string) (($i['name_i18n'][$locale] ?? null) ?: ($i['name'] ?? $i['code'] ?? ''));
  $planName = (string) (($cfg['plan_name_i18n'][$locale] ?? null) ?: ($cfg['plan_name'] ?? $cfg['plan'] ?? ''));
@endphp
<div class="mt-4 rounded-xl border border-[#E2E8F0] dark:border-[#26313C] bg-gray-50 dark:bg-[#0e141b] p-3" data-licence>
  <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">{{ __('site.portal_licence_title') }}</h3>
  <dl class="mt-2 space-y-2 text-sm">
    <div class="flex flex-wrap items-center gap-2">
      <dt class="font-semibold">{{ __('site.portal_licence_plan') }}</dt>
      <dd><span class="rounded-full bg-[#009EE0]/10 px-2.5 py-0.5 text-xs font-bold text-[#009EE0]">{{ $planName }}</span></dd>
      @if (! empty($cfg['variants']))
        <dt class="font-semibold">{{ __('site.portal_licence_variant') }}</dt>
        <dd class="flex gap-1">
          @foreach ($cfg['variants'] as $v)
            <span class="rounded-full border border-[#009EE0] px-2.5 py-0.5 text-xs font-bold text-[#009EE0]">{{ $v }}</span>
          @endforeach
        </dd>
      @endif
    </div>
    @if (! empty($cfg['modules']))
      <div>
        <dt class="font-semibold">{{ __('site.portal_licence_modules') }}</dt>
        <dd class="mt-1 flex flex-wrap gap-1.5">
          @foreach ($cfg['modules'] as $m)
            <span class="rounded-lg border border-[#E2E8F0] dark:border-[#26313C] px-2 py-0.5 text-xs">{{ $label($m) }}@if (! empty($m['level'])) · {{ $m['level'] }}@endif</span>
          @endforeach
        </dd>
      </div>
    @endif
    @if (! empty($cfg['addons']))
      <div>
        <dt class="font-semibold">{{ __('site.portal_licence_addons') }}</dt>
        <dd class="mt-1 flex flex-wrap gap-1.5">
          @foreach ($cfg['addons'] as $a)
            <span class="rounded-lg border border-[#E2E8F0] dark:border-[#26313C] px-2 py-0.5 text-xs">{{ $label($a) }}@if (! empty($a['variants'])) · {{ implode('/', $a['variants']) }}@endif</span>
          @endforeach
        </dd>
      </div>
    @endif
  </dl>
</div>
