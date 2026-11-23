{{--
  SOFTEL motion system — styles (shared by layouts/app.blade.php, portal/layout.blade.php, portal/unavailable.blade.php).
  Companion: partials/motion-script.blade.php (scroll reveal, counters).

  Tailwind runs from the Play CDN here (no Vite pipeline), so the reusable motion primitives are plain CSS.
  Direction-aware values use CSS variables + [dir="rtl"], never hard-coded left/right.
--}}
<script>
  /* Arm scroll-reveal only when it can actually run; otherwise [data-animate] content stays visible (no-JS / reduced motion safe). */
  (function () {
    try {
      if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('motion-ready');
      }
    } catch (e) { }
  })();
</script>
<style>
  :root {
    --mx-ease: cubic-bezier(.22, 1, .36, 1);
    --mx-rise: 24px;
    --mx-slide-x: -32px;  /* slide-in starts from the inline-start side: left in LTR … */
    --mx-nudge: 2px;
  }
  [dir="rtl"] {
    --mx-slide-x: 32px;   /* … right in RTL */
    --mx-nudge: -2px;
  }

  /* ───────── 1. Scroll reveal ─────────
     Applied only while html.motion-ready and until JS marks the element .is-done, after which the element is
     un-styled again so its own hover/transform utilities (e.g. .mx-card) are not fought by the reveal rules. */
  html.motion-ready [data-animate]:not(.is-done) {
    opacity: 0;
    transition: opacity .6s var(--mx-ease), transform .6s var(--mx-ease);
    transition-delay: var(--mx-delay, 0ms);
    will-change: opacity, transform;
  }
  html.motion-ready [data-animate="fade-up"]:not(.is-done)      { transform: translate3d(0, var(--mx-rise), 0); }
  html.motion-ready [data-animate="slide-in"]:not(.is-done)     { transform: translate3d(var(--mx-slide-x), 0, 0); }
  html.motion-ready [data-animate="slide-in-end"]:not(.is-done) { transform: translate3d(calc(var(--mx-slide-x) * -1), 0, 0); }
  html.motion-ready [data-animate].is-visible:not(.is-done)     { opacity: 1; transform: none; }

  [data-counter] { font-variant-numeric: tabular-nums; }

  /* ───────── 3. Micro-interactions (duration-200 ease-out) ─────────
     `body` prefix lifts specificity above the Tailwind CDN's own `transition` utilities regardless of injection order. */
  body .mx-btn {
    --mx-glow: 0 158 224;
    transition: transform 200ms ease-out, box-shadow 200ms ease-out, background-color 200ms ease-out,
                border-color 200ms ease-out, color 200ms ease-out, opacity 200ms ease-out;
  }
  body .mx-btn-danger { --mx-glow: 239 68 68; }
  body .mx-btn-green  { --mx-glow: 5 150 105; }
  @media (hover: hover) {
    body .mx-btn:hover:not(:disabled):not([aria-disabled="true"]) {
      transform: scale(1.02);
      box-shadow: 0 8px 20px -6px rgb(var(--mx-glow) / .45);
    }
  }
  body .mx-btn:active:not(:disabled):not([aria-disabled="true"]) {
    transform: scale(.98);
    box-shadow: 0 2px 8px -2px rgb(var(--mx-glow) / .35);
  }

  body .mx-card {
    transition: transform 200ms ease-out, box-shadow 200ms ease-out, border-color 200ms ease-out;
  }
  @media (hover: hover) {
    body .mx-card:hover {
      transform: translateY(-4px);
      border-color: #009EE0;
      box-shadow: 0 10px 15px -3px rgb(0 0 0 / .1), 0 4px 6px -4px rgb(0 0 0 / .1);
    }
    html.dark body .mx-card:hover {
      box-shadow: 0 12px 28px -10px rgb(0 158 224 / .30);
    }
  }

  /* Animated underline for top-level navigation (grows from the inline-start edge, so RTL mirrors automatically). */
  body .mx-nav-link { position: relative; padding-block: .25rem; }
  body .mx-nav-link::after {
    content: "";
    position: absolute;
    inset-inline: 0;
    bottom: -2px;
    height: 2px;
    border-radius: 2px;
    background: #009EE0;
    transform: scaleX(0);
    transform-origin: left center;
    transition: transform 200ms ease-out;
  }
  [dir="rtl"] body .mx-nav-link::after { transform-origin: right center; }
  body .mx-nav-link:hover::after,
  body .mx-nav-link:focus-visible::after,
  body .mx-nav-link[aria-current="page"]::after { transform: scaleX(1); }

  /* Pill highlight for sidebar / drawer items. */
  body .mx-pill {
    transition: background-color 200ms ease-out, color 200ms ease-out, transform 200ms ease-out;
  }
  @media (hover: hover) {
    body .mx-pill:hover { transform: translateX(var(--mx-nudge)); }
  }

  /* ───────── 4. Menus, dialogs, disclosure ───────── */
  @keyframes mx-pop-in   { from { opacity: 0; transform: scale(.95); } to { opacity: 1; transform: scale(1); } }
  @keyframes mx-pop-out  { from { opacity: 1; transform: scale(1); }   to { opacity: 0; transform: scale(.95); } }
  @keyframes mx-fade-in  { from { opacity: 0; } to { opacity: 1; } }
  @keyframes mx-fade-out { from { opacity: 1; } to { opacity: 0; } }
  @keyframes mx-fade-down { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }

  .mx-drawer-enter { animation: mx-pop-in 200ms ease-out both; transform-origin: top center; }
  .mx-drawer-leave { animation: mx-pop-out 150ms ease-in both; transform-origin: top center; }

  dialog.mx-dialog[open]                { animation: mx-pop-in 200ms ease-out; }
  dialog.mx-dialog[open]::backdrop      { animation: mx-fade-in 200ms ease-out; }
  dialog.mx-dialog.is-closing           { animation: mx-pop-out 150ms ease-in forwards; }
  dialog.mx-dialog.is-closing::backdrop { animation: mx-fade-out 150ms ease-in forwards; }

  details.mx-details[open] > *:not(summary) { animation: mx-fade-down 200ms ease-out; }

  /* ───────── 5. Reduced motion & print ───────── */
  @media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto !important; }
    [data-animate], [data-animate-children] > * {
      opacity: 1 !important;
      transform: none !important;
      transition: none !important;
      animation: none !important;
    }
    body .mx-btn, body .mx-card, body .mx-pill, body .mx-nav-link::after { transition: none !important; }
    body .mx-btn:hover, body .mx-btn:active, body .mx-card:hover, body .mx-pill:hover { transform: none !important; }
    .mx-drawer-enter, .mx-drawer-leave,
    dialog.mx-dialog[open], dialog.mx-dialog[open]::backdrop,
    dialog.mx-dialog.is-closing, dialog.mx-dialog.is-closing::backdrop,
    details.mx-details[open] > *:not(summary) { animation: none !important; }
  }
  @media print {
    [data-animate] { opacity: 1 !important; transform: none !important; transition: none !important; }
  }
</style>
