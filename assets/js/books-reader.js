/* v133: School books reader. Opens on the cover, then turns pages like a real book. */
(function () {
  'use strict';
  const cfg = window.sgvBooksConfig || {};
  const $ = id => document.getElementById(id);
  const dlg = $('sgv-reader'); if (!dlg) return;
  const stage = $('sgv-stage'), host = $('sgv-book'), count = $('sgv-count'), title = $('sgv-reader-title');
  const prev = $('sgv-prev'), next = $('sgv-next'), retry = $('sgv-retry'), hint = $('sgv-hint');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const drawn = new Set();
  let pdfjs = null, flip = null, doc = null, leaves = [], offset = 0, zoom = 1, lastCard = null, token = 0, current = null;

  /* Hosts often serve .mjs files with the wrong content type, and the site sends "nosniff",
     so a normal import() or Worker can be refused. Fetch the files and give them the right type. */
  async function blobOf(url) {
    const r = await fetch(url, { credentials: 'same-origin' });
    if (!r.ok) throw new Error('Reader file missing (' + r.status + ')');
    return URL.createObjectURL(new Blob([await r.text()], { type: 'text/javascript' }));
  }
  async function lib() {
    if (pdfjs) return pdfjs;
    try { pdfjs = await import(cfg.pdf); }
    catch (e) { pdfjs = await import(await blobOf(cfg.pdf)); }
    let worker = null;
    try { worker = new Worker(await blobOf(cfg.worker), { type: 'module' }); } catch (e) { worker = null; }
    if (worker) pdfjs.GlobalWorkerOptions.workerPort = worker;
    else pdfjs.GlobalWorkerOptions.workerSrc = cfg.worker;
    return pdfjs;
  }
  async function open(url) { const l = await lib(); return l.getDocument({ url, withCredentials: false }).promise; }
  async function paint(pdf, n, width, canvas) {
    const page = await pdf.getPage(n);
    const base = page.getViewport({ scale: 1 });
    const scale = Math.min(window.devicePixelRatio || 1, 2) * width / base.width;
    const vp = page.getViewport({ scale });
    canvas.width = Math.round(vp.width); canvas.height = Math.round(vp.height);
    await page.render({ canvasContext: canvas.getContext('2d', { alpha: false }), viewport: vp }).promise;
    return base.width / base.height;
  }

  /* Shelf thumbnails: page 1 is drawn only when a card scrolls into view */
  const cards = document.querySelectorAll('.sgv-book');
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return; io.unobserve(e.target); thumb(e.target);
  }), { rootMargin: '200px' }) : null;
  async function thumb(card) {
    const c = card.querySelector('canvas'); if (!c) return;
    try { const pdf = await open(card.dataset.pdf); await paint(pdf, 1, 360, c); card.classList.add('is-ready'); pdf.destroy(); }
    catch (e) { card.classList.add('is-plain'); }
  }
  cards.forEach(c => { c.querySelector('canvas') ? (io ? io.observe(c) : thumb(c)) : c.classList.add('is-ready'); c.addEventListener('click', () => start(c)); });

  function status(t) { count.textContent = t; }
  function sizeBook() {
    const sw = stage.clientWidth, sh = stage.clientHeight; if (!sw || !sh) return null;
    const ratio = current.ratio || 0.707, portrait = sw < 760;
    let h = Math.min(sh * 0.96, (portrait ? sw * 0.94 : sw * 0.9 / 2) / ratio);
    h = Math.max(260, h);
    return { w: Math.round(h * ratio), h: Math.round(h), portrait };
  }
  function updateCount() {
    if (!flip) return;
    const i = flip.getCurrentPageIndex(), n = leaves.length;
    const spread = flip.getOrientation() === 'landscape' && i > 0 && i < n - 1 ? (i + 1 + ' and ' + Math.min(i + 2, n)) : String(i + 1);
    status(i === 0 ? 'Front cover' : i >= n - 1 ? 'Back cover' : 'Pages ' + spread + ' of ' + n);
    prev.disabled = i <= 0; next.disabled = i >= n - 1;
    hint.hidden = i > 0;
    const land = flip.getOrientation() === 'landscape';
    host.style.translate = land && i === 0 ? (-current.pw / 2) + 'px 0' : land && i >= n - 1 ? (current.pw / 2) + 'px 0' : '0 0';
  }

  async function start(card) {
    lastCard = card; const my = ++token;
    current = { url: card.dataset.pdf, cover: card.dataset.cover, back: card.dataset.back, ratio: 0.707 };
    title.textContent = card.dataset.title || 'Book';
    host.innerHTML = ''; retry.hidden = true; prev.disabled = next.disabled = true; zoom = 1; hint.hidden = false;
    status('Opening book');
    if (!dlg.open) dlg.showModal();
    document.documentElement.classList.add('sgv-reader-open');
    try {
      doc = await open(current.url); if (my !== token) return;
      const total = doc.numPages;
      const first = await doc.getPage(1); const vp = first.getViewport({ scale: 1 }); current.ratio = vp.width / vp.height;
      leaves = [];
      if (current.cover) leaves.push({ type: 'img', src: current.cover });
      offset = leaves.length;
      for (let n = 1; n <= total; n++) leaves.push({ type: 'pdf', n });
      if (current.back) leaves.push({ type: 'img', src: current.back });
      if (leaves.length % 2) leaves.push({ type: 'blank' });
      build(my);
    } catch (e) { console.error('SGV book reader:', e); status('The book could not be opened' + (e && e.message ? ' (' + String(e.message).slice(0, 90) + ')' : '') + '.'); retry.hidden = false; }
  }

  function build(my) {
    const s = sizeBook(); if (!s) return requestAnimationFrame(() => build(my));
    if (flip) { try { flip.destroy(); } catch (e) {} flip = null; }
    host.innerHTML = ''; drawn.clear();
    current.pw = s.w;
    host.style.width = (s.portrait ? s.w : s.w * 2) + 'px'; host.style.height = s.h + 'px';
    const els = leaves.map((l, i) => {
      const d = document.createElement('div'); d.className = 'sgv-leaf'; d.dataset.density = (i === 0 || i === leaves.length - 1) ? 'hard' : 'soft';
      if (l.type === 'img') { const im = new Image(); im.src = l.src; im.alt = ''; im.draggable = false; d.appendChild(im); }
      else if (l.type === 'pdf') { const c = document.createElement('canvas'); c.setAttribute('role', 'img'); c.setAttribute('aria-label', 'Page ' + l.n); d.appendChild(c); }
      host.appendChild(d); return d;
    });
    flip = new St.PageFlip(host, {
      width: s.w, height: s.h, size: 'fixed', minWidth: 200, maxWidth: 2000, minHeight: 260, maxHeight: 2400,
      showCover: true, usePortrait: true, startPage: 0, startZIndex: 0, autoSize: false,
      flippingTime: reduce ? 1 : 950, drawShadow: true, maxShadowOpacity: .38, showPageCorners: true,
      mobileScrollSupport: false, swipeDistance: 24, clickEventForward: false, useMouseEvents: true, disableFlipByClick: false
    });
    flip.loadFromHTML(els);
    flip.on('flip', () => { updateCount(); paintAround(my); });
    flip.on('changeOrientation', () => { updateCount(); paintAround(my); });
    updateCount(); paintAround(my);
  }

  async function paintAround(my) {
    if (!flip || my !== token) return;
    const i = flip.getCurrentPageIndex(), want = [i - 1, i, i + 1, i + 2, i + 3];
    const w = Math.round(sizeBook().w * zoom * 1.3);
    for (const k of want) {
      const l = leaves[k]; if (!l || l.type !== 'pdf' || drawn.has(my + ':' + k)) continue;
      drawn.add(my + ':' + k);
      const c = host.querySelectorAll('.sgv-leaf')[k]?.querySelector('canvas'); if (!c) continue;
      try { await paint(doc, l.n, Math.max(w, 600), c); } catch (e) { drawn.delete(my + ':' + k); }
      if (my !== token) return;
    }
  }

  function go(dir) { if (!flip) return; dir > 0 ? flip.flipNext() : flip.flipPrev(); }
  prev.addEventListener('click', () => go(-1)); next.addEventListener('click', () => go(1));
  retry.addEventListener('click', () => lastCard && start(lastCard));
  $('sgv-close').addEventListener('click', () => dlg.close());
  $('sgv-zoom-in').addEventListener('click', () => setZoom(zoom + .25));
  $('sgv-zoom-out').addEventListener('click', () => setZoom(zoom - .25));
  function setZoom(z) { zoom = Math.max(1, Math.min(2.25, z)); host.style.transform = 'scale(' + zoom + ')'; stage.classList.toggle('is-zoomed', zoom > 1); }
  $('sgv-full').addEventListener('click', () => { if (document.fullscreenElement) document.exitFullscreen(); else if (dlg.requestFullscreen) dlg.requestFullscreen().catch(() => {}); });
  dlg.addEventListener('keydown', e => { if (e.key === 'ArrowRight') { e.preventDefault(); go(1); } if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); } });
  dlg.addEventListener('close', () => {
    token++; if (flip) { try { flip.destroy(); } catch (e) {} flip = null; }
    if (doc) { try { doc.destroy(); } catch (e) {} doc = null; }
    host.innerHTML = ''; drawn.clear(); setZoom(1);
    document.documentElement.classList.remove('sgv-reader-open');
    if (document.fullscreenElement) document.exitFullscreen();
    if (lastCard) lastCard.focus();
  });
  let t; addEventListener('resize', () => { clearTimeout(t); t = setTimeout(() => { if (dlg.open && leaves.length) build(token); }, 250); });
})();
