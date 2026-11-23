@php
  // Prospect trial requests confirmed by staff (or already holding an active/upcoming trial) get a direct way in.
  $reqState = \App\Support\PortalState::forRequest($req);
  $linkedTrial = is_array($req['trial'] ?? null) ? $req['trial'] : null;
  $showTrialAction = ($req['type'] ?? null) === 'trial' && ($linkedTrial !== null || in_array($reqState, ['scheduled', 'handled'], true));
  $trialDirectUrl = \App\Support\PortalFormat::safeUrl($linkedTrial['url'] ?? null);
@endphp
@if ($showTrialAction)
  @if ($trialDirectUrl)
    <a href="{{ $trialDirectUrl }}" target="_blank" rel="noopener noreferrer" data-testid="open-trial-action"
      class="mx-btn mx-btn-green inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0F172A]">
      {{ __('site.portal_open_trial') }} <span aria-hidden="true" class="flip-rtl">&rarr;</span>
    </a>
  @else
    <a href="{{ route('portal.trials', $currentLocale) }}" data-testid="open-trial-action"
      class="mx-btn mx-btn-green inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0F172A]">
      {{ __('site.portal_open_trial') }} <span aria-hidden="true" class="flip-rtl">&rarr;</span>
    </a>
  @endif
@endif
