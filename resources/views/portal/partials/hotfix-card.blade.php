@php
  $params = ['locale' => $currentLocale, 'id' => $interventionId, 'attachmentId' => $a['id']];
@endphp
<div class="flex flex-wrap items-center gap-3 rounded-2xl border-2 border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 p-4">
  <span aria-hidden="true" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-xl text-white">🩹</span>
  <div class="min-w-0 flex-1">
    <p class="text-sm font-extrabold text-emerald-800 dark:text-emerald-200">{{ __('site.portal_hotfix_title') }}</p>
    <p class="truncate text-sm text-emerald-900 dark:text-emerald-100" dir="auto" title="{{ $a['name'] ?? '' }}">{{ $a['name'] ?? '' }} <span class="text-xs opacity-80" dir="ltr">· {{ \App\Support\PortalFormat::fileSize($a['size'] ?? 0) }}</span></p>
    <p class="text-xs text-emerald-700 dark:text-emerald-300">{{ __('site.portal_hotfix_hint') }}</p>
  </div>
  <a href="{{ route('portal.interventions.download', $params) }}" class="mx-btn mx-btn-green rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">{{ __('site.portal_download') }}</a>
</div>
