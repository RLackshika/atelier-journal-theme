/* v142: hover effects on phones and tablets.
   Touch screens have no hover, so the card under the finger gets the class .sgv-tap while it is pressed
   (and for a moment afterwards). assets/css/touch-hover.css gives that class the same look as a mouse hover.
   - Scrolling or swiping never triggers it (the browser cancels the touch).
   - A tap on a card that links to another page waits a fraction of a second so the effect can be seen
     (skipped when the visitor prefers reduced motion). */
(() => {
  'use strict';
  const d = document, CLS = 'sgv-tap', HOLD = 900, NAV_DELAY = 180;
  const cards = '.event-card, .atelier-event-tile, .atelier-quick-link, .news-line, .sgv-useful-links__card, .sgv-book, .staff-card, .atelier-highlight, .value-card, .achievement-tile, .former-principal, .sgv-results__item';
  const reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  let current = [], timer = 0, lastTouch = 0;

  const clear = () => {
    clearTimeout(timer);
    current.forEach(n => n.classList.remove(CLS));
    current = [];
  };

  // :hover applies to the element and all of its parents, so the class does too.
  d.addEventListener('pointerdown', e => {
    if (e.pointerType === 'mouse') return;
    lastTouch = Date.now();
    clear();
    for (let n = e.target; n && n.nodeType === 1 && n !== d.body && n !== d.documentElement; n = n.parentElement) {
      n.classList.add(CLS);
      current.push(n);
    }
  }, { passive: true });

  d.addEventListener('pointerup', e => {
    if (e.pointerType === 'mouse') return;
    clearTimeout(timer);
    timer = setTimeout(clear, HOLD);
  }, { passive: true });
  d.addEventListener('pointercancel', clear, { passive: true });
  window.addEventListener('scroll', () => { if (current.length && Date.now() - lastTouch < 400) clear(); }, { passive: true });

  d.addEventListener('click', e => {
    if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (reduce.matches || Date.now() - lastTouch > 800) return;
    const a = e.target.closest && e.target.closest('a[href]');
    if (!a || !a.closest(cards)) return;
    if ((a.target && a.target !== '_self') || a.hasAttribute('download')) return;
    const href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript):/i.test(href)) return;
    e.preventDefault();
    setTimeout(() => { window.location.href = a.href; }, NAV_DELAY);
  });
})();
