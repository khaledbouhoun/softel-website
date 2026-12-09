@extends('layouts.app')

@section('title', 'فضاء الولي')
@section('description', 'فضاء الولي من SOFTEL: تطبيق أندرويد لأولياء التلاميذ لمتابعة النتائج الدراسية والغيابات والسلوك وحفظ القرآن الكريم مع إشعارات فورية.')

@section('content')
  @php
    // Material Symbols (rounded style) SVG paths, inlined to avoid adding a dependency.
    $icons = [
      'quran' => 'M21 5c-1.11-.35-2.33-.5-3.5-.5-1.95 0-4.05.4-5.5 1.5-1.45-1.1-3.55-1.5-5.5-1.5S2.45 4.9 1 6v14.65c0 .25.25.5.5.5.1 0 .15-.05.25-.05C3.1 20.45 5.05 20 6.5 20c1.95 0 4.05.4 5.5 1.5 1.35-.85 3.8-1.5 5.5-1.5 1.65 0 3.35.3 4.75 1.05.1.05.15.05.25.05.25 0 .5-.25.5-.5V6c-.6-.45-1.25-.75-2-1zm0 13.5c-1.1-.35-2.3-.5-3.5-.5-1.7 0-4.15.65-5.5 1.5V8c1.35-.85 3.8-1.5 5.5-1.5 1.2 0 2.4.15 3.5.5v11.5z',
      'results' => 'M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z',
      'calendar' => 'M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zM9 14H7v-2h2v2zm4 0h-2v-2h2v2zm4 0h-2v-2h2v2zm-8 4H7v-2h2v2zm4 0h-2v-2h2v2zm4 0h-2v-2h2v2z',
      'star' => 'M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z',
      'bell' => 'M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z',
      'group' => 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z',
      'key' => 'M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v4h4v-4h2v-4H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z',
      'receipt' => 'M18 17H6v-2h12v2zm0-4H6v-2h12v2zm0-4H6V7h12v2zM3 22l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20z',
      'mail' => 'M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z',
      'school' => 'M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3 1 9l11 6 9-4.91V17h2V9L12 3z',
    ];

    $features = [
      ['quran', 'متابعة حفظ القرآن الكريم', 'الاطلاع على تقدّم الحفظ خلال الفصل والسنة الدراسية.'],
      ['results', 'النتائج الدراسية', 'النتائج والمعدلات حسب الفصل لكل مادة.'],
      ['calendar', 'الغيابات والتأخر', 'تقويم شهري يوضّح الغيابات والتأخر والخروج.'],
      ['star', 'السيرة والسلوك', 'نقاط التميز والتنبيهات والملاحظات السلوكية.'],
      ['bell', 'إشعارات فورية', 'تنبيه فوري عند تسجيل غياب أو ملاحظة سلوكية جديدة.'],
      ['group', 'عدة أبناء في حساب واحد', 'التبديل بين ملفات الأبناء، مع معلومات المؤسسة والرصيد المالي.'],
    ];

    $steps = [
      ['حمّل التطبيق', 'ثبّتوا تطبيق فضاء الولي على هاتف أندرويد.'],
      ['أدخل رمز التفعيل', 'أدخلوا الرمز الذي سلّمته لكم المؤسسة التعليمية.'],
      ['ابدأ المتابعة', 'اختاروا ملف الابن واطّلعوا على آخر المعلومات.'],
    ];

    // Real app screenshots; personal data (names, school, contact details) is blurred.
    $screens = [
      ['splash.webp', 'شاشة البداية'],
      ['home-light.webp', 'الصفحة الرئيسية'],
      ['quran.webp', 'متابعة حفظ القرآن'],
      ['results.webp', 'النتائج والمعدلات'],
      ['absences.webp', 'تقويم الغيابات'],
      ['home-girl-dark.webp', 'ملف ابن آخر'],
      ['home-dark.webp', 'الوضع الداكن'],
    ];

    $codeSources = [
      ['receipt', 'وصل التسجيل', 'يُطبع الرمز على وصل تسجيل التلميذ في المؤسسة.'],
      ['mail', 'رسالة من الإدارة', 'قد تُرسله الإدارة عبر رسالة نصية SMS أو بريد إلكتروني.'],
      ['school', 'المؤسسة مباشرةً', 'يمكنكم طلبه من إدارة المؤسسة التعليمية مباشرةً.'],
    ];
  @endphp

  {{-- Self-contained styles: the page does not depend on Tailwind classes being present in the compiled CSS. --}}
  <style>
    .pa { --pa-primary:#0C6B58; --pa-primary-2:#107C41; --pa-mint:#E4F3F0; --pa-bg:#F6FAF8; --pa-surface:#FFFFFF; --pa-border:#E2E8F0; --pa-ink:#1E293B; --pa-muted:#64748B; --pa-gold:#E4AC49; --pa-accent:#0C6B58;
      background:var(--pa-bg); color:var(--pa-ink); overflow:hidden; line-height:1.6; }
    html.dark .pa { --pa-bg:#0F172A; --pa-surface:#1E293B; --pa-border:#334155; --pa-ink:#F8FAFC; --pa-muted:#94A3B8; --pa-mint:rgba(20,184,166,.12); --pa-accent:#14B8A6; }
    .pa *, .pa *::before, .pa *::after { box-sizing:border-box; }
    .pa ::selection { background:#0C6B58 !important; color:#fff !important; }
    .pa svg { display:block; flex-shrink:0; }
    .pa-wrap { max-width:80rem; margin:0 auto; padding:0 1.5rem; }
    .pa-narrow { max-width:64rem; }
    .pa-section { padding:4rem 0; position:relative; isolation:isolate; }
    .pa-center { text-align:center; }
    .pa-eyebrow { color:var(--pa-accent); font-weight:700; margin:0; }
    .pa-h2 { font-size:1.875rem; font-weight:800; line-height:1.3; margin:.75rem 0 0; }
    .pa-muted { color:var(--pa-muted); }
    .pa-accent { color:var(--pa-accent); }
    .pa-glow { position:absolute; z-index:-1; border-radius:9999px; pointer-events:none; background:radial-gradient(circle, rgba(16,124,65,.18) 0%, rgba(16,124,65,0) 70%); }
    html.dark .pa-glow { background:radial-gradient(circle, rgba(20,184,166,.16) 0%, rgba(20,184,166,0) 70%); }
    .pa-ring { position:absolute; z-index:-1; border-radius:9999px; pointer-events:none; border:1px solid rgba(12,107,88,.14); }
    html.dark .pa-ring { border-color:rgba(20,184,166,.14); }
    .pa-card { background:var(--pa-surface); border:1px solid var(--pa-border); border-radius:20px; box-shadow:0 4px 14px rgba(15,23,42,.05); }
    html.dark .pa-card { box-shadow:none; }
    .pa-icon { display:inline-flex; align-items:center; justify-content:center; width:3rem; height:3rem; border-radius:1rem; background:var(--pa-mint); color:var(--pa-accent); }
    .pa-icon svg { width:1.5rem; height:1.5rem; }
    .pa-tile { background:linear-gradient(160deg,#093F31,#01251C); }

    /* Hero */
    .pa-hero { display:grid; gap:3.5rem; align-items:center; padding:4rem 0; }
    .pa-hero-copy { text-align:center; }
    .pa-brand { display:flex; align-items:center; justify-content:center; gap:1rem; margin-bottom:1.5rem; }
    .pa-logo { width:5rem; height:5rem; border-radius:22px; overflow:hidden; box-shadow:0 10px 24px rgba(9,63,49,.3); }
    .pa-logo img { width:100%; height:100%; object-fit:cover; display:block; }
    .pa-brand-name { font-size:1.5rem; font-weight:800; margin:0; line-height:1.3; }
    .pa-brand-sub { font-size:.875rem; margin:0; }
    .pa-h1 { font-size:2.25rem; font-weight:800; line-height:1.25; margin:0; }
    .pa-lead { font-size:1.125rem; line-height:2; max-width:36rem; margin:1.5rem auto 0; }
    .pa-actions { display:flex; flex-direction:column; align-items:center; gap:1rem; margin-top:2rem; }
    .pa-link { color:var(--pa-accent); font-weight:700; text-decoration:underline; text-decoration-color:var(--pa-gold); text-decoration-thickness:2px; text-underline-offset:4px; }
    .pa-note { display:flex; align-items:center; justify-content:center; gap:.5rem; font-size:.875rem; font-weight:500; margin:1rem 0 0; }
    .pa-note svg { width:1rem; height:1rem; color:var(--pa-gold); }
    .pa-phone-wrap { position:relative; width:100%; max-width:19rem; margin:0 auto; }
    .pa-phone { border:10px solid #093F31; background:#093F31; border-radius:42px; box-shadow:0 24px 60px rgba(9,63,49,.3); }
    .pa-phone img { display:block; width:100%; height:auto; border-radius:32px; }

    /* Buttons */
    .pa-btn { display:inline-flex; align-items:center; justify-content:center; gap:.75rem; height:56px; padding:0 1.75rem; border-radius:14px; font-size:1.0625rem; font-weight:800; color:#fff; text-decoration:none;
      background:linear-gradient(135deg,#0C6B58,#107C41); box-shadow:0 8px 20px rgba(12,107,88,.28); transition:filter .2s, transform .2s; }
    .pa-btn:hover { filter:brightness(1.07); transform:translateY(-1px); }
    .pa-btn svg { width:1.5rem; height:1.5rem; }
    .pa-btn-tag { font-size:.75rem; font-weight:700; background:rgba(255,255,255,.15); border-radius:.375rem; padding:.125rem .5rem; }
    .pa-btn-disabled, .pa-btn-disabled:hover { cursor:not-allowed; background:var(--pa-mint); color:var(--pa-accent); box-shadow:none; border:1px dashed currentColor; filter:none; transform:none; }
    .pa-cta .pa-btn-disabled { background:rgba(255,255,255,.08); color:#E4F3F0; }

    /* Grids */
    .pa-grid { display:grid; gap:1.25rem; margin-top:3rem; }
    .pa-feature { padding:1.5rem; transition:transform .2s; }
    .pa-feature:hover { transform:translateY(-4px); }
    .pa-feature h3, .pa-step h3, .pa-source h3 { font-size:1.25rem; font-weight:800; margin:1.25rem 0 0; }
    .pa-feature p, .pa-step p { margin:.5rem 0 0; line-height:1.75; }

    /* Steps */
    .pa-steps { background:linear-gradient(to left,#0C6B58,#107C41); color:#fff; overflow:hidden; }
    .pa-steps .pa-eyebrow { color:var(--pa-gold); }
    .pa-steps ol { list-style:none; padding:0; }
    .pa-step { border:1px solid rgba(255,255,255,.15); background:rgba(255,255,255,.1); border-radius:20px; padding:1.5rem; }
    .pa-step p { color:rgba(255,255,255,.8); }
    .pa-step-num { display:inline-flex; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:9999px; background:var(--pa-gold); color:#01251C; font-size:1.125rem; font-weight:800; }
    .pa-steps .pa-ring { border-color:rgba(255,255,255,.1); }

    /* Gallery */
    .pa-gallery { grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; }
    .pa-shot { margin:0; padding:.75rem; overflow:hidden; }
    .pa-shot img { display:block; width:100%; height:auto; aspect-ratio:9/19; object-fit:cover; object-position:top; border-radius:14px; }
    .pa-shot figcaption { padding-top:.75rem; text-align:center; font-size:.875rem; font-weight:700; }

    /* Activation code */
    .pa-code { padding:2rem; }
    .pa-code-head { display:flex; align-items:center; gap:1rem; }
    .pa-code-head .pa-icon { width:3.5rem; height:3.5rem; }
    .pa-code-head h2 { font-size:1.5rem; font-weight:800; margin:0; line-height:1.4; }
    .pa-code-head p { margin:.25rem 0 0; }
    .pa-source { border:1px solid var(--pa-border); border-radius:16px; padding:1.25rem; }
    .pa-source svg { width:1.5rem; height:1.5rem; color:var(--pa-accent); }
    .pa-source h3 { font-size:1rem; margin-top:.75rem; }
    .pa-source p { font-size:.875rem; line-height:1.6; margin:.25rem 0 0; }

    /* Final CTA */
    .pa-cta { position:relative; isolation:isolate; overflow:hidden; border-radius:28px; padding:3rem 2rem; text-align:center; color:#fff; }
    .pa-cta-logo { width:4rem; height:4rem; border-radius:18px; object-fit:cover; margin:0 auto; display:block; box-shadow:0 0 0 1px rgba(255,255,255,.15); }
    .pa-cta h2 { font-size:1.875rem; font-weight:800; margin:1.25rem 0 0; }
    .pa-cta p { max-width:36rem; margin:.75rem auto 0; line-height:2; color:rgba(255,255,255,.75); }
    .pa-cta .pa-cta-note { font-size:.875rem; color:rgba(255,255,255,.6); margin-top:1rem; }
    .pa-cta-actions { display:flex; justify-content:center; margin-top:2rem; }
    .pa-cta .pa-ring { border-color:rgba(255,255,255,.1); }
    .pa-cta-glow { position:absolute; z-index:-1; top:-4rem; right:-4rem; width:14rem; height:14rem; border-radius:9999px; background:rgba(16,124,65,.4); filter:blur(48px); }

    @media (min-width: 640px) {
      .pa-actions { flex-direction:row; justify-content:center; }
      .pa-h1 { font-size:3rem; }
      .pa-features, .pa-sources { grid-template-columns:repeat(2,minmax(0,1fr)); }
      .pa-sources { grid-template-columns:repeat(3,minmax(0,1fr)); }
      .pa-gallery { gap:1.5rem; }
      .pa-code { padding:2.5rem; }
    }
    @media (min-width: 768px) { .pa-steps ol { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media (min-width: 1024px) {
      .pa-hero { grid-template-columns:repeat(2,minmax(0,1fr)); padding:6rem 0; }
      .pa-hero-copy { text-align:right; }
      .pa-brand, .pa-note { justify-content:flex-start; }
      .pa-actions { justify-content:flex-start; }
      .pa-lead { margin-right:0; margin-left:0; }
      .pa-features { grid-template-columns:repeat(3,minmax(0,1fr)); }
      .pa-gallery { grid-template-columns:repeat(4,minmax(0,1fr)); }
    }
    @media (prefers-reduced-motion: reduce) { .pa-btn, .pa-feature { transition:none; } }
  </style>

  <div class="pa" lang="ar" dir="rtl">
    {{-- 1. Hero --}}
    <section class="pa-section" style="padding:0">
      <div class="pa-glow" style="right:-10rem; top:-6rem; width:34rem; height:34rem"></div>
      <div class="pa-glow" style="left:-8rem; bottom:-10rem; width:30rem; height:30rem"></div>
      <div class="pa-ring" style="left:-6rem; top:4rem; width:18rem; height:18rem"></div>
      <div class="pa-ring" style="left:-2.5rem; top:8rem; width:11rem; height:11rem"></div>

      <div class="pa-wrap pa-hero">
        <div class="pa-hero-copy">
          <div class="pa-brand">
            <span class="pa-logo pa-tile">
              <img src="{{ asset('images/parentapp/fdaa-awliya.png') }}" alt="شعار تطبيق فضاء الولي" width="80" height="80">
            </span>
            <div style="text-align:right">
              <p class="pa-brand-name">فضاء الولي</p>
              <p class="pa-brand-sub pa-muted">تطبيق أولياء التلاميذ من SOFTEL</p>
            </div>
          </div>

          <h1 class="pa-h1">تابعوا مسار أبنائكم الدراسي <span class="pa-accent">من هاتفكم</span></h1>
          <p class="pa-lead pa-muted">
            يساعدكم فضاء الولي على متابعة النتائج الدراسية والغيابات والسلوك وتقدّم حفظ القرآن الكريم، مع إشعارات فورية من المؤسسة التعليمية.
          </p>

          <div class="pa-actions">
            @include('parentapp.partials.download-button')
            <a href="#activation-code" class="pa-link">أين أجد رمز التفعيل؟</a>
          </div>
          <p class="pa-note pa-muted">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $icons['key'] }}"/></svg>
            يتطلب رمز تفعيل مُسلَّماً من المؤسسة التعليمية.
          </p>
        </div>

        <div class="pa-phone-wrap">
          <div class="pa-ring" style="inset:-2.5rem"></div>
          <div class="pa-phone">
            <img src="{{ asset('images/parentapp/home-light.webp') }}" alt="الصفحة الرئيسية في تطبيق فضاء الولي" width="540" height="1099">
          </div>
        </div>
      </div>
    </section>

    {{-- 2. Features --}}
    <section class="pa-section">
      <div class="pa-wrap">
        <div class="pa-center">
          <p class="pa-eyebrow">كل ما تحتاجونه في مكان واحد</p>
          <h2 class="pa-h2">متابعة أوضح لمسار أبنائكم</h2>
        </div>
        <div class="pa-grid pa-features">
          @foreach ($features as [$icon, $title, $description])
            <article class="pa-card pa-feature">
              <span class="pa-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $icons[$icon] }}"/></svg></span>
              <h3>{{ $title }}</h3>
              <p class="pa-muted">{{ $description }}</p>
            </article>
          @endforeach
        </div>
      </div>
    </section>

    {{-- 3. Onboarding steps --}}
    <section class="pa-section pa-steps">
      <div class="pa-ring" style="left:-5rem; top:-5rem; width:16rem; height:16rem"></div>
      <div class="pa-ring" style="right:2.5rem; bottom:-6rem; width:18rem; height:18rem"></div>
      <div class="pa-wrap">
        <div class="pa-center">
          <p class="pa-eyebrow">بداية بسيطة</p>
          <h2 class="pa-h2">ثلاث خطوات للبدء</h2>
        </div>
        <ol class="pa-grid">
          @foreach ($steps as $index => [$title, $description])
            <li class="pa-step">
              <span class="pa-step-num">{{ $index + 1 }}</span>
              <h3>{{ $title }}</h3>
              <p>{{ $description }}</p>
            </li>
          @endforeach
        </ol>
      </div>
    </section>

    {{-- 4. Screenshot gallery --}}
    <section class="pa-section">
      <div class="pa-wrap">
        <div class="pa-center">
          <p class="pa-eyebrow">واجهة بسيطة وواضحة</p>
          <h2 class="pa-h2">لقطات من التطبيق</h2>
        </div>
        <div class="pa-grid pa-gallery">
          @foreach ($screens as [$image, $label])
            <figure class="pa-card pa-shot">
              <img src="{{ asset('images/parentapp/'.$image) }}" alt="{{ $label }} في تطبيق فضاء الولي" width="540" height="1099" loading="lazy">
              <figcaption>{{ $label }}</figcaption>
            </figure>
          @endforeach
        </div>
      </div>
    </section>

    {{-- 5. Activation code --}}
    <section id="activation-code" class="pa-section" style="padding-top:0; scroll-margin-top:6rem">
      <div class="pa-wrap pa-narrow">
        <div class="pa-card pa-code">
          <div class="pa-code-head">
            <span class="pa-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $icons['key'] }}"/></svg></span>
            <div>
              <h2>من أين أحصل على رمز التفعيل؟</h2>
              <p class="pa-muted">رمز التفعيل خاص بكل ولي وتسلّمه المؤسسة التعليمية التي يدرس فيها أبناؤكم.</p>
            </div>
          </div>
          <div class="pa-grid pa-sources" style="margin-top:2rem; gap:1rem">
            @foreach ($codeSources as [$icon, $title, $description])
              <div class="pa-source">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $icons[$icon] }}"/></svg>
                <h3>{{ $title }}</h3>
                <p class="pa-muted">{{ $description }}</p>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    {{-- 6. Final CTA --}}
    <section class="pa-section" style="padding-top:0">
      <div class="pa-wrap pa-narrow">
        <div class="pa-cta pa-tile">
          <div class="pa-cta-glow"></div>
          <div class="pa-ring" style="left:-2.5rem; bottom:-5rem; width:15rem; height:15rem"></div>
          <img src="{{ asset('images/parentapp/fdaa-awliya.png') }}" alt="" width="64" height="64" class="pa-cta-logo">
          <h2>ابدأوا متابعة أبنائكم اليوم</h2>
          <p>حمّلوا فضاء الولي وفعّلوا حسابكم بالرمز المسلَّم من المؤسسة التعليمية.</p>
          <div class="pa-cta-actions">
            @include('parentapp.partials.download-button')
          </div>
          <p class="pa-cta-note">متوفر لهواتف أندرويد فقط، ويتطلب السماح بتثبيت التطبيقات من مصادر خارجية عند التثبيت من ملف APK.</p>
        </div>
      </div>
    </section>
  </div>
@endsection
