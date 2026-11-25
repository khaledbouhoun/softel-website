{{-- Plans (Basic / Standard / Full...) and their modules, as published by the CRM public API. Expects $product (App\Models\Product). --}}
@if ($product->hasPlans())
  <section class="mb-8" data-product-plans>
    <h3 class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8] uppercase tracking-wider mb-3">{{ __('site.products_plans_title') }}</h3>
    <div class="grid gap-3 sm:grid-cols-{{ min(count($product->plans), 3) }}">
      @foreach ($product->plans as $plan)
        @php
          $rules = collect($plan['rules'] ?? []);
          $required = $rules->where('is_required', true);
          $optionalModules = $rules->where('is_required', false)->filter(fn ($r) => ! (bool) (collect($product->modules)->firstWhere('code', $r['module_code'])['is_addon'] ?? false));
          $addons = $rules->where('is_required', false)->filter(fn ($r) => (bool) (collect($product->modules)->firstWhere('code', $r['module_code'])['is_addon'] ?? false));
          $variants = implode(' / ', (array) ($plan['allowed_variants'] ?? []));
          $mode = $plan['variant_mode'] ?? 'none';
        @endphp
        <article class="rounded-2xl border border-[#E2E8F0] dark:border-[#26313C] bg-gray-50 dark:bg-[#111820] p-4" data-plan="{{ $plan['code'] }}">
          <h4 class="text-base font-extrabold text-[#111111] dark:text-[#F8FAFC]">{{ \App\Models\Product::itemName($plan) }}</h4>
          @if ($mode !== 'none' && $variants !== '')
            <p class="mt-1 text-xs font-semibold text-[#009EE0]">
              {{ __($mode === 'all' ? 'site.products_plan_variants_all' : ($mode === 'single' ? 'site.products_plan_variants_one' : 'site.products_plan_variants_many'), ['variants' => $variants]) }}
            </p>
          @endif

          @if ($required->isNotEmpty())
            <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">{{ __('site.products_plan_included') }}</p>
            <ul class="mt-1 space-y-1 text-sm text-[#334155] dark:text-[#CBD5E1]">
              @foreach ($required as $r)
                <li>{{ $product->moduleName($r['module_code']) }}@if (! empty($r['default_level'])) <span class="text-xs text-[#64748B]">({{ $r['default_level'] }})</span>@endif</li>
              @endforeach
            </ul>
          @endif

          @if ($optionalModules->isNotEmpty())
            <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">{{ __('site.products_plan_optional') }}</p>
            <ul class="mt-1 space-y-1 text-sm text-[#334155] dark:text-[#CBD5E1]">
              @foreach ($optionalModules as $r)
                <li>{{ $product->moduleName($r['module_code']) }}@if (! empty($r['default_level'])) <span class="text-xs text-[#64748B]">({{ $r['default_level'] }})</span>@endif</li>
              @endforeach
            </ul>
          @endif

          @if ($addons->isNotEmpty())
            <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-[#64748B] dark:text-[#94A3B8]">{{ __('site.products_plan_addons') }}</p>
            <ul class="mt-1 space-y-1 text-sm text-[#334155] dark:text-[#CBD5E1]">
              @foreach ($addons as $r)
                @php $mod = collect($product->modules)->firstWhere('code', $r['module_code']); @endphp
                <li>{{ $product->moduleName($r['module_code']) }}@if (! empty($mod['exclusive_group']) && ($plan['enforce_exclusive_groups'] ?? true)) <span class="text-xs text-[#64748B]">· {{ __('site.products_plan_exclusive') }}</span>@endif</li>
              @endforeach
            </ul>
          @endif
        </article>
      @endforeach
    </div>
  </section>
@endif
