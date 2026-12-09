{{-- Android APK CTA: active only when PARENT_APP_APK_URL is a valid HTTPS URL (see ParentAppController). --}}
@if ($apkDownloadUrl)
  <a href="{{ $apkDownloadUrl }}" rel="noopener" class="pa-btn" data-parent-apk="active">
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
    <span>تحميل التطبيق للأندرويد</span>
    <span class="pa-btn-tag" dir="ltr">APK</span>
  </a>
@else
  <span class="pa-btn pa-btn-disabled" role="button" aria-disabled="true" data-parent-apk="disabled">
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
    <span>تحميل التطبيق للأندرويد قريباً</span>
  </span>
@endif
