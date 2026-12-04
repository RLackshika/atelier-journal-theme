/* Banner dots that move like bubbles (v143).
   A fine dot grid sits behind the banner of every page. When a finger or the mouse touches the banner,
   the nearby dots swell into bubbles, drift away from the touch and float back. A tap sends out a ring.
   It only runs while it is being touched, pauses when the banner is off screen, and is skipped completely
   for visitors who ask for reduced motion (the still CSS dots stay). */
(() => {
  'use strict';
  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const banners = document.querySelectorAll('.page-heading');
  if (reduce || !banners.length || !window.requestAnimationFrame) return;

  const GREEN = '22,95,80';
  const R = 100;           // reach of a touch, in CSS pixels
  const smooth = (a, b, x) => { const t = Math.max(0, Math.min(1, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

  const init = banner => {
    const cv = document.createElement('canvas');
    cv.className = 'sgv-dots-canvas';
    cv.setAttribute('aria-hidden', 'true');
    banner.insertBefore(cv, banner.firstChild);
    const ctx = cv.getContext('2d');
    if (!ctx) { cv.remove(); return false; }

    let W = 0, H = 0, dpr = 1, dots = [], raf = 0, visible = true, ptr = null, waves = [];

    const build = () => {
      const r = banner.getBoundingClientRect();
      W = r.width; H = r.height;
      if (!W || !H) return;
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      cv.width = Math.round(W * dpr);
      cv.height = Math.round(H * dpr);
      let s = Math.max(18, Math.min(24, window.innerWidth * 0.02));
      let cols, rows;
      do { cols = Math.ceil(W / s) + 1; rows = Math.ceil(H / s) + 1; if (cols * rows > 3500) s *= 1.2; } while (cols * rows > 3500);
      const ox = (W - (cols - 1) * s) / 2, oy = (H - (rows - 1) * s) / 2;
      dots = [];
      for (let j = 0; j < rows; j++) for (let i = 0; i < cols; i++) dots.push({ x: ox + i * s, y: oy + j * s, dx: 0, dy: 0, vx: 0, vy: 0, b: 0 });
      draw();
    };

    // Resting strength: dots fade out towards the title (left on desktop, top on phones).
    const baseAlpha = (x, y) => (W <= 640
      ? 0.06 + 0.32 * smooth(0, 1, y / H)
      : 0.06 + 0.32 * smooth(0.15, 0.92, x / W));

    const draw = () => {
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, W, H);
      for (const d of dots) {
        const x = d.x + d.dx, y = d.y + d.dy;
        const a = Math.min(1, baseAlpha(d.x, d.y) + d.b * 0.55);
        const r = 1.3 + d.b * 3.4;
        ctx.beginPath();
        ctx.arc(x, y, r, 0, 6.2832);
        if (d.b > 0.2) {              // a bubble: pale body, clear rim, small highlight
          ctx.fillStyle = 'rgba(' + GREEN + ',' + (a * 0.22).toFixed(3) + ')';
          ctx.fill();
          ctx.lineWidth = 1;
          ctx.strokeStyle = 'rgba(' + GREEN + ',' + Math.min(0.8, a + 0.1).toFixed(3) + ')';
          ctx.stroke();
          ctx.beginPath();
          ctx.arc(x - r * 0.35, y - r * 0.35, Math.max(0.6, r * 0.2), 0, 6.2832);
          ctx.fillStyle = 'rgba(255,255,255,' + (0.8 * d.b).toFixed(3) + ')';
          ctx.fill();
        } else {
          ctx.fillStyle = 'rgba(' + GREEN + ',' + a.toFixed(3) + ')';
          ctx.fill();
        }
      }
    };

    const step = () => {
      let moving = waves.length > 0;
      for (const d of dots) {
        let fx = 0, fy = 0, prox = 0;
        const cx = d.x + d.dx, cy = d.y + d.dy;
        if (ptr) {
          const px = cx - ptr.x, py = cy - ptr.y, dist = Math.hypot(px, py);
          if (dist < R) {
            const k = 1 - dist / R, f = k * k * 3.2;
            prox = k;
            fx += (dist ? px / dist : 0) * f;
            fy += (dist ? py / dist : -1) * f;
          }
        }
        for (const w of waves) {
          const px = cx - w.x, py = cy - w.y, dist = Math.hypot(px, py), gap = Math.abs(dist - w.r);
          if (gap < 32) {
            const k = 1 - gap / 32;
            prox = Math.max(prox, k);
            fx += (dist ? px / dist : 0) * k * 2.6;
            fy += (dist ? py / dist : -1) * k * 2.6;
          }
        }
        fx -= d.dx * 0.06; fy -= d.dy * 0.06;               // float back to its place
        d.vx = (d.vx + fx) * 0.84; d.vy = (d.vy + fy) * 0.84;
        d.dx += d.vx; d.dy += d.vy;
        d.b += (prox - d.b) * 0.18;                          // swell and shrink smoothly
        if (!moving && (Math.abs(d.dx) > 0.05 || Math.abs(d.dy) > 0.05 || Math.abs(d.vx) > 0.05 || Math.abs(d.vy) > 0.05 || d.b > 0.01)) moving = true;
      }
      for (const w of waves) w.r += 8;
      waves = waves.filter(w => w.r < 170);
      return moving;
    };

    const tick = () => {
      raf = 0;
      const moving = step();
      draw();
      if (visible && (moving || ptr)) raf = requestAnimationFrame(tick);
    };
    const start = () => { if (!raf && visible) raf = requestAnimationFrame(tick); };

    const local = e => { const r = banner.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };
    banner.addEventListener('pointermove', e => { ptr = local(e); start(); }, { passive: true });
    banner.addEventListener('pointerdown', e => { ptr = local(e); waves.push({ x: ptr.x, y: ptr.y, r: 0 }); start(); }, { passive: true });
    ['pointerleave', 'pointerup', 'pointercancel'].forEach(t => banner.addEventListener(t, () => { ptr = null; start(); }, { passive: true }));

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(entries => { visible = entries[0].isIntersecting; if (visible) start(); }).observe(banner);
    }
    let pending = 0;
    const rebuild = () => { if (pending) return; pending = requestAnimationFrame(() => { pending = 0; build(); }); };
    if ('ResizeObserver' in window) new ResizeObserver(rebuild).observe(banner); else window.addEventListener('resize', rebuild);
    build();
    return true;
  };

  let any = false;
  banners.forEach(b => { if (init(b)) any = true; });
  if (any) document.documentElement.classList.add('sgv-dots-on');
})();