{{--
  SOFTEL motion system — behaviour (zero dependencies). Include once, just before </body>.

  Markup API
    data-animate="fade-up|fade-in|slide-in|slide-in-end"   reveal when scrolled into view
    data-delay="150"                                        extra delay in ms
    data-animate-children="fade-up" [data-stagger="80"]     reveal every direct child in sequence (stagger step in ms)
    data-counter [data-counter-duration="1400"]             count up from 0 to the number found in the element's text,
                                                            keeping any prefix/suffix ("15+", "+15", "100%")
  slide-in starts from the inline-start side, so RTL mirrors automatically (see partials/motion-styles).
--}}
<script>
  (function () {
    'use strict';

    var reduce = false;
    try { reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { }
    var canObserve = 'IntersectionObserver' in window;
    var armed = !reduce && canObserve;           // false → content stays in its final state, nothing animates

    var REVEAL_MS = 600, MAX_STAGGER = 400;
    var SKIP = { SCRIPT: 1, STYLE: 1, TEMPLATE: 1, LINK: 1 };

    /* 1 ─ Expand data-animate-children into per-child data-animate (+ stagger delay). */
    if (armed) {
      document.querySelectorAll('[data-animate-children]').forEach(function (group) {
        var kind = group.getAttribute('data-animate-children') || 'fade-up';
        var step = parseInt(group.getAttribute('data-stagger'), 10);
        if (isNaN(step)) { step = 80; }
        var base = parseInt(group.getAttribute('data-delay'), 10) || 0;
        var i = 0;
        Array.prototype.forEach.call(group.children, function (child) {
          if (SKIP[child.tagName]) { return; }
          if (!child.hasAttribute('data-animate')) {
            child.setAttribute('data-animate', kind);
            child.style.setProperty('--mx-delay', (base + Math.min(i * step, MAX_STAGGER)) + 'ms');
          }
          i++;
        });
      });
    }

    /* 2 ─ Explicit data-delay on single elements. */
    document.querySelectorAll('[data-animate][data-delay]').forEach(function (el) {
      var d = parseInt(el.getAttribute('data-delay'), 10);
      if (!isNaN(d)) { el.style.setProperty('--mx-delay', d + 'ms'); }
    });

    /* 3 ─ Scroll reveal. */
    var targets = document.querySelectorAll('[data-animate]');
    if (armed && targets.length) {
      void document.body.offsetHeight;           // commit the hidden start state so above-the-fold elements transition too

      var done = function (el, delayMs) {
        window.setTimeout(function () { el.classList.add('is-done'); }, REVEAL_MS + delayMs + 80);
      };
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) { return; }
          var el = entry.target;
          io.unobserve(el);
          el.classList.add('is-visible');
          done(el, parseInt((el.style.getPropertyValue('--mx-delay') || '0'), 10) || 0);
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.01 });
      targets.forEach(function (el) { io.observe(el); });
    }

    /* 4 ─ Counters. */
    var NUMBER = /^([^\d]*)(\d+(?:[.,]\d+)?)([^\d]*)$/;
    var counters = [];
    document.querySelectorAll('[data-counter]').forEach(function (el) {
      if (el.children.length) { return; }        // only plain-text elements
      var text = el.textContent.trim();
      var m = NUMBER.exec(text);
      if (!m) { return; }                        // e.g. "Multi-sector" — leave untouched
      var raw = m[2], sep = raw.indexOf(',') > -1 ? ',' : '.';
      var decimals = raw.indexOf(sep) > -1 ? raw.length - raw.indexOf(sep) - 1 : 0;
      counters.push({
        el: el, prefix: m[1], suffix: m[3], decimals: decimals, sep: sep,
        target: parseFloat(raw.replace(',', '.')),
        duration: parseInt(el.getAttribute('data-counter-duration'), 10) || 1400,
        final: text
      });
    });

    function render(c, value) {
      var s = c.decimals ? value.toFixed(c.decimals).replace('.', c.sep) : String(Math.round(value));
      c.el.textContent = c.prefix + s + c.suffix;
    }
    function run(c) {
      var start = null;
      (function frame(ts) {
        if (start === null) { start = ts; }
        var t = Math.min((ts - start) / c.duration, 1);
        var eased = t === 1 ? 1 : 1 - Math.pow(2, -10 * t);       // easeOutExpo: fast start, soft landing
        render(c, c.target * eased);
        if (t < 1) { window.requestAnimationFrame(frame); } else { c.el.textContent = c.final; }
      })(performance.now());
    }

    if (armed && counters.length) {
      counters.forEach(function (c) { render(c, 0); c.el.setAttribute('data-counter-final', c.final); });
      var cio = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) { return; }
          cio.unobserve(entry.target);
          counters.some(function (c) { if (c.el === entry.target) { run(c); return true; } return false; });
        });
      }, { threshold: 0.4 });
      counters.forEach(function (c) { cio.observe(c.el); });
    }

    /* 5 ─ Public helpers for page scripts (menus, dialogs). */
    window.SoftelMotion = {
      reduced: reduce,
      /* Show an element that is toggled with the `hidden` class, using the drawer animation. */
      showMenu: function (el) {
        window.clearTimeout(el._mxTimer);
        el.classList.remove('hidden', 'mx-drawer-leave');
        void el.offsetWidth;
        el.classList.add('mx-drawer-enter');
      },
      hideMenu: function (el) {
        window.clearTimeout(el._mxTimer);
        el.classList.remove('mx-drawer-enter');
        if (reduce) { el.classList.add('hidden'); return; }
        el.classList.add('mx-drawer-leave');
        el._mxTimer = window.setTimeout(function () {
          el.classList.add('hidden');
          el.classList.remove('mx-drawer-leave');
        }, 150);
      },
      /* Close a <dialog class="mx-dialog"> after its leave animation. */
      closeDialog: function (dlg) {
        if (!dlg.open) { return; }
        if (reduce) { dlg.close(); return; }
        dlg.classList.add('is-closing');
        window.setTimeout(function () { dlg.classList.remove('is-closing'); dlg.close(); }, 150);
      }
    };
  })();
</script>
