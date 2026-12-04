/* Photograph protection (v117, deterrents only).
   - Win / Cmd key (before the screenshot shortcut is finished), screenshot keys, print, focus loss: photographs are blurred, a short
     message is shown, and they return to normal after a few seconds (or on refresh).
     This repeats every time it is attempted.
   - Zoom (pinch, Ctrl + wheel, Ctrl + / - / 0, double-tap, browser zoom) is blocked
     on pages that contain photographs. If zoom still gets through, photographs stay
     blurred until the zoom is reset.
   - Blocks right-click, long-press "save image", dragging, selection and save/print keys.
   Phones give websites no screenshot signal, so a phone screenshot cannot be detected. */
(() => {
  'use strict';
  const root = document.documentElement;
  const LOGO = '.brand,[data-sgv-allow-image]';
  // v133: protection covers only event photographs, achievement photographs and teachers' group photographs.
  // The server marks exactly those with data-sgv-protected; every other photograph on the site is left alone.
  const PHOTO = 'img[data-sgv-protected]';
  // v139: the "screenshots are not allowed" message is shown only where event photographs or staff photographs are on the page.
  // Staff photographs are served as ordinary images, so they are marked here to get the same blur shield.
  const STAFF = '.staff-card img,.staff-grid img,.teacher-year-grid img';
  const SCOPE = '[class*="event"]:not(body) img[data-sgv-protected],' + STAFF;
  const inScope = () => !!document.querySelector(SCOPE);
  const BLUR_MS = 6000;

  // v149: phones. Mobile browsers often report document.hasFocus() as false and fire window "blur" /
  // "pagehide" while scrolling or when the address bar moves, which left photographs blurred and nearly
  // black for good. On touch devices only a hidden tab counts as "away".
  const TOUCH = (window.matchMedia && matchMedia('(pointer:coarse)').matches) || (navigator.maxTouchPoints || 0) > 0;
  const awake = () => !document.hidden && (TOUCH || document.hasFocus());
  const hasPhotos = () => !!document.querySelector(PHOTO);

  /* ---------- message ---------- */
  let toast = null, toastTimer = 0;
  const say = text => {
    if (!document.body || !inScope()) return;
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'sgv-guard-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.appendChild(toast);
    }
    toast.textContent = text;
    void toast.offsetWidth;
    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 3200);
  };

  /* ---------- blur shield (screenshots, print, focus loss) ---------- */
  let shieldTimer = 0, zoomed = false;
  const unshield = () => {
    if (zoomed || !awake()) return;
    root.classList.remove('sgv-shield');
  };
  const shield = ms => {
    root.classList.add('sgv-shield');
    clearTimeout(shieldTimer);
    if (ms) shieldTimer = setTimeout(unshield, ms);
  };
  const screenshotAttempt = () => {
    shield(BLUR_MS);
    say('Screenshots are not allowed. These photographs belong to the school.');
  };

  document.addEventListener('visibilitychange', () => (document.hidden ? shield() : setTimeout(unshield, 150)));
  window.addEventListener('blur', () => { if (!TOUCH) shield(); });
  window.addEventListener('focus', () => setTimeout(unshield, 400));
  window.addEventListener('pagehide', () => { if (!TOUCH) shield(); });
  window.addEventListener('pageshow', () => setTimeout(unshield, 150));
  window.addEventListener('beforeprint', () => shield());
  window.addEventListener('afterprint', () => setTimeout(unshield, 300));

  const wipeClipboard = () => {
    try { if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(' ').catch(() => {}); } catch (e) {}
  };
  document.addEventListener('keydown', e => {
    const k = (e.key || '').toLowerCase();
    const printScreen = e.key === 'PrintScreen' || e.key === 'Snapshot';
    const winSnip = e.metaKey && e.shiftKey && e.code === 'KeyS';
    const macShot = e.metaKey && e.shiftKey && /^Digit[3456]$/.test(e.code);
    const printKey = (e.ctrlKey || e.metaKey) && k === 'p';
    const saveKey = (e.ctrlKey || e.metaKey) && k === 's';
    // Win / Cmd key: the screenshot shortcuts (Win+Shift+S, Cmd+Shift+3/4/5) are taken by the
    // operating system before the letter key reaches the page, so the photos must blur the
    // moment the Win / Cmd key goes down.
    if ((e.key === 'Meta' || e.key === 'OS') && hasPhotos()) { screenshotAttempt(); return; }
    if (printScreen || winSnip || macShot) { screenshotAttempt(); if (printScreen) wipeClipboard(); }
    else if (printKey) { e.preventDefault(); screenshotAttempt(); }
    else if (saveKey && hasPhotos()) { e.preventDefault(); shield(BLUR_MS); say('Saving this page is not allowed.'); }
  }, true);
  document.addEventListener('keyup', e => {
    if (e.key === 'PrintScreen' || e.key === 'Snapshot') { screenshotAttempt(); wipeClipboard(); }
    if ((e.key === 'Meta' || e.key === 'OS') && hasPhotos()) shield(BLUR_MS);
  }, true);

  /* ---------- zoom lock ---------- */
  let zoomOn = false;
  const zoomMessage = () => say('Zooming is not allowed on pages with photographs.');
  const enableZoomLock = () => {
    if (zoomOn || !hasPhotos()) return;
    zoomOn = true;
    root.classList.add('sgv-no-zoom');
    const meta = document.querySelector('meta[name="viewport"]');
    if (meta) meta.setAttribute('content', 'width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=no');

    // Ctrl/Cmd + mouse wheel, and trackpad pinch on desktop browsers.
    window.addEventListener('wheel', e => {
      if (e.ctrlKey || e.metaKey) { e.preventDefault(); zoomMessage(); }
    }, { passive: false, capture: true });

    // Keyboard zoom.
    document.addEventListener('keydown', e => {
      if (!(e.ctrlKey || e.metaKey)) return;
      if (['+', '=', '-', '_', '0', 'Add', 'Subtract'].includes(e.key)) { e.preventDefault(); zoomMessage(); }
    }, true);

    // Touch: two-finger pinch and double-tap zoom.
    document.addEventListener('touchstart', e => { if (e.touches.length > 1) { e.preventDefault(); zoomMessage(); } }, { passive: false, capture: true });
    document.addEventListener('touchmove', e => {
      if (e.touches.length > 1 || (typeof e.scale === 'number' && e.scale !== 1)) { e.preventDefault(); zoomMessage(); }
    }, { passive: false, capture: true });
    // Double-tap zoom is already off through touch-action (see sgv-guard.css); taps are never cancelled here.
    ['gesturestart', 'gesturechange', 'gestureend'].forEach(t =>
      document.addEventListener(t, e => { e.preventDefault(); if (t === 'gesturestart') zoomMessage(); }, { passive: false }));

    // Zoom that still gets through (browser menu zoom, some pinch gestures):
    // keep the photographs blurred until the zoom is back to normal.
    let baseRatio = window.devicePixelRatio || 1;
    let baseScreen = screen.width + 'x' + screen.height;
    const check = () => {
      const vv = window.visualViewport;
      const pinched = !!vv && vv.scale > 1.02;
      const screenNow = screen.width + 'x' + screen.height;
      if (screenNow !== baseScreen) { baseScreen = screenNow; baseRatio = window.devicePixelRatio || 1; } // moved to another monitor
      const menuZoom = !TOUCH && Math.abs((window.devicePixelRatio || 1) / baseRatio - 1) > 0.02;
      const now = pinched || menuZoom;
      if (now && !zoomed) { zoomed = true; root.classList.add('sgv-zoomed'); zoomMessage(); }
      else if (!now && zoomed) { zoomed = false; root.classList.remove('sgv-zoomed'); unshield(); }
    };
    window.addEventListener('resize', check);
    if (window.visualViewport) window.visualViewport.addEventListener('resize', check);
    check();
  };

  /* ---------- save / drag / selection / enlarge ---------- */
  // A photograph, or an element that holds only a photograph (the image itself ignores the pointer).
  const isPhoto = t => {
    if (!t || t.nodeType !== 1) return false;
    if (t.closest(LOGO)) return false;
    if (t.tagName === 'IMG') return t.hasAttribute('data-sgv-protected');
    return !!t.querySelector(PHOTO) && !t.textContent.trim();
  };
  ['contextmenu', 'dragstart', 'selectstart'].forEach(type =>
    document.addEventListener(type, e => { if (isPhoto(e.target)) e.preventDefault(); }, true));

  // Never let a link open an enlarged or original copy of a protected photograph.
  document.addEventListener('click', e => {
    const a = e.target.closest && e.target.closest('a.atelier-lightbox-link');
    if (a && a.querySelector('img')) { e.preventDefault(); e.stopImmediatePropagation(); zoomMessage(); }
  }, true);

  const mark = () => {
    document.querySelectorAll(STAFF).forEach(img => {
      if (!img.closest(LOGO) && !img.hasAttribute('data-sgv-protected')) img.setAttribute('data-sgv-protected', '1');
    });
    document.querySelectorAll(PHOTO + ':not([data-sgv-p])').forEach(img => {
      img.setAttribute('data-sgv-p', '');
      if (!img.closest(LOGO)) {
        img.setAttribute('draggable', 'false');
        img.style.webkitTouchCallout = 'none';
      }
    });
    enableZoomLock();
  };
  mark();
  let queued = false;
  new MutationObserver(() => {
    if (queued) return;
    queued = true;
    requestAnimationFrame(() => { queued = false; mark(); });
  }).observe(root, { childList: true, subtree: true });
})();