@extends('layouts.app')

@section('title', __('site.contact_title'))
@section('description', __('site.contact_subtitle'))

@section('content')

    {{-- Contact Header Banner --}}
    <section class="bg-gray-50 dark:bg-[#0e141b] border-b border-[#E2E8F0] dark:border-[#26313C] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="max-w-3xl space-y-4" data-animate-children="fade-up" data-stagger="90">
                <div class="inline-flex items-center gap-2 text-[#009EE0] font-bold text-xs uppercase tracking-wider">
                    <span class="w-6 h-0.5 bg-[#009EE0]"></span>
                    <span>{{ __('site.contact_badge') }}</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">
                    {{ __('site.contact_title') }}
                </h1>
                <p class="text-lg text-[#475569] dark:text-[#94A3B8] leading-relaxed">
                    {{ __('site.contact_subtitle') }}
                </p>
            </div>
        </div>
    </section>

    {{-- Contact information & customer-area call to action --}}
    <section class="py-20 bg-white dark:bg-[#0B0F14]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="grid lg:grid-cols-12 gap-12 items-start">
                {{-- Left: Contact Information Cards --}}
                <div class="lg:col-span-5 space-y-6" data-animate="slide-in">
                    <div class="p-8 rounded-2xl bg-[#010101] text-white space-y-8 shadow-xl border border-gray-800">
                        <div>
                            <h2 class="text-2xl font-bold text-white mb-2">{{ __('site.contact_info_title') }}</h2>
                            <p class="text-sm text-gray-400">
                                {{ __('site.contact_info_desc') }}
                            </p>
                        </div>

                        {{-- Address --}}
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-[#009EE0]/10 flex items-center justify-center text-[#009EE0] flex-shrink-0 mt-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div class="space-y-1.5">
                                <h3 class="text-xs font-bold text-gray-400 uppercase mb-1">{{ __('site.contact_address_label') }}</h3>
                                <p class="text-sm text-gray-200 leading-relaxed">
                                    {{ __('site.contact_address_value') }}
                                </p>
                                <a href="{{ __('site.contact_map_link') }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-[#009EE0] hover:text-[#0088c2] hover:underline pt-1">
                                    <span>{{ __('site.contact_view_maps') }}</span>
                                    <svg class="w-3.5 h-3.5 flip-rtl" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            </div>
                        </div>

                        {{-- Phones --}}
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-[#009EE0]/10 flex items-center justify-center text-[#009EE0] flex-shrink-0 mt-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-gray-400 uppercase mb-1">{{ __('site.contact_phone_label') }}</h3>
                                <div class="space-y-1 text-sm font-semibold text-white" dir="ltr">
                                    <div><a href="tel:+213798757380" class="hover:text-[#009EE0] transition-colors">0798 75 73 80</a></div>
                                    <div><a href="tel:+213558925355" class="hover:text-[#009EE0] transition-colors">0558 92 53 55</a></div>
                                    <div><a href="tel:+21320242020" class="hover:text-[#009EE0] transition-colors">020 24 20 20</a></div>
                                </div>
                            </div>
                        </div>

                        {{-- Email --}}
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-[#009EE0]/10 flex items-center justify-center text-[#009EE0] flex-shrink-0 mt-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-gray-400 uppercase mb-1">{{ __('site.contact_email_label') }}</h3>
                                <a href="mailto:info@softel.dz" class="text-sm font-semibold text-[#009EE0] hover:underline" dir="ltr">
                                    info@softel.dz
                                </a>
                            </div>
                        </div>

                        {{-- Working Hours --}}
                        <div class="flex items-start gap-4 pt-4 border-t border-gray-800">
                            <div class="w-10 h-10 rounded-xl bg-[#009EE0]/10 flex items-center justify-center text-[#009EE0] flex-shrink-0 mt-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-gray-400 uppercase mb-1">{{ __('site.contact_hours_label') }}</h3>
                                <p class="text-sm text-gray-300">
                                    {{ __('site.contact_hours_value') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right: guide visitors into the customer area (they become a tracked prospect in the CRM) --}}
                <div data-animate="slide-in-end" data-delay="100" class="lg:col-span-7 bg-white dark:bg-[#111820] rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] p-8 sm:p-10 shadow-sm">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-[#009EE0]/10 text-[#009EE0]" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </span>
                    <h2 class="mt-5 text-2xl sm:text-3xl font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.contact_portal_card_title') }}</h2>
                    <p class="mt-3 text-[#475569] dark:text-[#94A3B8] leading-relaxed">{{ __('site.contact_portal_card_text') }}</p>

                    <ul class="mt-6 space-y-3 text-sm text-[#334155] dark:text-[#CBD5E1]">
                        @foreach (['contact_portal_benefit_demo', 'contact_portal_benefit_request', 'contact_portal_benefit_tickets'] as $key)
                            <li class="flex items-start gap-3">
                                <svg class="w-5 h-5 mt-0.5 shrink-0 text-[#10B981]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                <span>{{ __('site.'.$key) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <x-button :href="route('portal.register', ['locale' => $currentLocale] + $registerParams)">{{ __('site.contact_create_account') }}</x-button>
                        <a href="https://wa.me/213558925355?text={{ urlencode(__('site.contact_whatsapp_message')) }}" target="_blank" rel="noopener noreferrer"
                           class="mx-btn mx-btn-green inline-flex items-center justify-center gap-2 rounded-lg border border-[#25D366] px-5 py-2.5 text-sm font-semibold text-[#128C7E] dark:text-[#25D366] hover:bg-[#25D366]/10 transition">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.48A11.9 11.9 0 0012.04 0C5.46 0 .1 5.36.1 11.94c0 2.1.55 4.15 1.6 5.96L0 24l6.26-1.64a11.9 11.9 0 005.78 1.48h.01c6.58 0 11.94-5.36 11.94-11.94 0-3.19-1.24-6.19-3.47-8.42zM12.05 21.8h-.01a9.9 9.9 0 01-5.04-1.38l-.36-.21-3.72.97.99-3.62-.24-.37a9.87 9.87 0 01-1.52-5.25c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 012.9 6.99c0 5.46-4.44 9.9-9.9 9.9zm5.43-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/></svg>
                            {{ __('site.contact_whatsapp_cta') }}
                        </a>
                    </div>
                    <p class="mt-5 text-sm text-[#64748B] dark:text-[#94A3B8]">
                        {{ __('site.contact_have_account') }}
                        <a href="{{ route('portal.login', $currentLocale) }}" class="font-semibold text-[#009EE0] hover:underline">{{ __('site.contact_sign_in') }}</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive Map Section --}}
    <section class="pb-20 bg-gray-50 dark:bg-[#0e141b]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="rounded-2xl overflow-hidden border border-[#E2E8F0] dark:border-[#26313C] bg-white dark:bg-[#111820] shadow-sm" data-animate="fade-up">
                <div class="p-6 border-b border-[#E2E8F0] dark:border-[#26313C] flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-[#009EE0]/10 flex items-center justify-center text-[#009EE0] flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-[#111111] dark:text-[#F8FAFC]">{{ __('site.contact_map_title') }}</h3>
                            <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">{{ __('site.contact_address_value') }}</p>
                        </div>
                    </div>
                    <a href="{{ __('site.contact_map_link') }}" target="_blank" rel="noopener noreferrer"
                       class="mx-btn inline-flex items-center gap-2 bg-[#009EE0] hover:bg-[#0088c2] text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow-sm transition">
                        <span>{{ __('site.contact_view_maps') }}</span>
                        <svg class="w-4 h-4 flip-rtl" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                </div>
                <div class="relative h-80 sm:h-96 w-full bg-gray-100 dark:bg-[#0B0F14]">
                    <iframe
                        src="https://maps.google.com/maps?q=36.742105,3.1767661&hl={{ $currentLocale }}&z=16&output=embed"
                        class="w-full h-full border-0"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="{{ __('site.contact_map_title') }}">
                    </iframe>
                </div>
            </div>
        </div>
    </section>

@endsection
