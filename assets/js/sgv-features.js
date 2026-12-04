(() => {
'use strict';
const d = document, w = window, root = d.documentElement;
const $ = (s, c = d) => c.querySelector(s);
const $$ = (s, c = d) => Array.from(c.querySelectorAll(s));
const reduce = w.matchMedia('(prefers-reduced-motion: reduce)');
const ss = {
  get(k) { try { return w.sessionStorage.getItem(k); } catch (e) { return null; } },
  set(k, v) { try { w.sessionStorage.setItem(k, v); } catch (e) {} }
};
const el = (tag, cls, text) => { const n = d.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; };

/* ---- Scroll: progress bar, sticky header state, back-to-top ---- */
const bar = $('.sgv-progress i'), header = $('#site-header'), topBtn = $('.sgv-top');
let ticking = false;
const onScroll = () => {
  if (ticking) return;
  ticking = true;
  w.requestAnimationFrame(() => {
    ticking = false;
    const y = w.scrollY || root.scrollTop, max = root.scrollHeight - w.innerHeight;
    if (bar) bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, y / max) : 0).toFixed(4) + ')';
    if (header) header.classList.toggle('is-stuck', y > 80);
    if (topBtn) topBtn.classList.toggle('is-visible', y > 600);
  });
};
w.addEventListener('scroll', onScroll, { passive: true });
w.addEventListener('resize', onScroll);
onScroll();
if (topBtn) topBtn.addEventListener('click', () => {
  w.scrollTo({ top: 0, behavior: reduce.matches ? 'auto' : 'smooth' });
  const brand = $('.brand');
  if (brand) brand.focus({ preventScroll: true });
});

/* ---- Mobile menu: scroll lock and backdrop follow the existing toggle ---- */
const menuBtn = $('.menu-toggle');
if (menuBtn && 'MutationObserver' in w) {
  new MutationObserver(() => root.classList.toggle('sgv-nav-open', menuBtn.getAttribute('aria-expanded') === 'true'))
    .observe(menuBtn, { attributes: true, attributeFilter: ['aria-expanded'] });
  // v118: the page is not locked while the menu is open; if the visitor scrolls the page, close the menu.
  let openedAt = 0;
  w.addEventListener('scroll', () => {
    if (menuBtn.getAttribute('aria-expanded') !== 'true') { openedAt = w.scrollY; return; }
    if (Math.abs(w.scrollY - openedAt) > 80) menuBtn.click();
  }, { passive: true });
  menuBtn.addEventListener('click', () => { openedAt = w.scrollY; }, true);
}

/* ---- Skip link: make sure focus really moves (older Safari) ---- */
const skip = $('.skip-link');
if (skip) skip.addEventListener('click', () => {
  const main = $('#content');
  if (main) w.setTimeout(() => main.focus(), 0);
});

/* ---- Navigation indicator and lazy image fade-in ---- */
d.addEventListener('click', e => {
  const a = e.target.closest && e.target.closest('a[href]');
  if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  if (a.target && a.target !== '_self') return;
  if (a.hasAttribute('download') || a.hasAttribute('data-sgv-search') || a.hasAttribute('data-sgv-confirm')) return;
  let u; try { u = new URL(a.href, w.location.href); } catch (err) { return; }
  if (u.origin !== w.location.origin || !/^https?:$/.test(u.protocol)) return;
  if (u.pathname === w.location.pathname && u.search === w.location.search) return;
  root.classList.add('sgv-navigating');
});
w.addEventListener('pageshow', () => root.classList.remove('sgv-navigating'));
$$('img[loading="lazy"]').forEach(img => {
  if (img.complete) return;
  img.classList.add('sgv-img-pending');
  const done = () => img.classList.remove('sgv-img-pending');
  img.addEventListener('load', done, { once: true });
  img.addEventListener('error', done, { once: true });
});

/* ---- Dialog helpers ---- */
const canDialog = typeof w.HTMLDialogElement === 'function' && typeof d.createElement('dialog').showModal === 'function';
const closeOnBackdrop = dlg => dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close('cancel'); });

/* ---- Site search dialog (the link still works as a normal page without script) ---- */
const searchDlg = $('.sgv-search');
if (searchDlg && canDialog) {
  closeOnBackdrop(searchDlg);
  $$('[data-sgv-close]', searchDlg).forEach(b => b.addEventListener('click', () => searchDlg.close()));
  $$('[data-sgv-search]').forEach(a => a.addEventListener('click', e => {
    e.preventDefault();
    searchDlg.showModal();
    const input = $('input[type="search"]', searchDlg);
    if (input) input.focus();
  }));
}
$$('.sgv-search-form').forEach(f => f.addEventListener('submit', () => {
  const b = $('button[type="submit"]', f);
  if (b) b.classList.add('is-loading');
}));

/* ---- Confirmation dialog: ask({title, message, details, ok, cancel}) -> Promise<boolean> ---- */
const confirmDlg = $('.sgv-confirm');
if (confirmDlg && canDialog) closeOnBackdrop(confirmDlg);
const ask = o => new Promise(resolve => {
  if (!confirmDlg || !canDialog) { resolve(w.confirm(o.message || o.title || 'Are you sure?')); return; }
  $('[data-title]', confirmDlg).textContent = o.title || 'Please confirm';
  const body = $('[data-body]', confirmDlg);
  body.textContent = '';
  if (o.message) body.appendChild(el('p', '', o.message));
  if (o.details && o.details.length) {
    const dl = el('dl');
    o.details.forEach(row => { dl.appendChild(el('dt', '', row[0])); dl.appendChild(el('dd', '', row[1])); });
    body.appendChild(dl);
  }
  $('[data-ok]', confirmDlg).textContent = o.ok || 'Confirm';
  $('[data-cancel]', confirmDlg).textContent = o.cancel || 'Cancel';
  confirmDlg.returnValue = '';
  confirmDlg.addEventListener('close', () => resolve(confirmDlg.returnValue === 'ok'), { once: true });
  confirmDlg.showModal();
});
// Reusable trigger: data-sgv-confirm="Message" on a link, button or form (optional data-sgv-confirm-title / -ok).
d.addEventListener('click', e => {
  const t = e.target.closest && e.target.closest('a[data-sgv-confirm], button[data-sgv-confirm]');
  if (!t || t.dataset.sgvConfirmed) return;
  e.preventDefault();
  ask({ title: t.dataset.sgvConfirmTitle || 'Please confirm', message: t.dataset.sgvConfirm, ok: t.dataset.sgvConfirmOk || 'Continue' }).then(yes => {
    if (!yes) return;
    if (t.tagName === 'A') { w.location.href = t.href; return; }
    t.dataset.sgvConfirmed = '1';
    if (t.form && t.type === 'submit') { if (t.form.requestSubmit) t.form.requestSubmit(t); else t.form.submit(); }
    else t.click();
    delete t.dataset.sgvConfirmed;
  });
});

/* ---- Copy buttons ---- */
const live = $('#sgv-live');
const copyText = async text => {
  try { await w.navigator.clipboard.writeText(text); return true; }
  catch (err) {
    const ta = el('textarea');
    ta.value = text; ta.setAttribute('readonly', ''); ta.style.cssText = 'position:fixed;top:0;left:-9999px';
    d.body.appendChild(ta); ta.select();
    let ok = false; try { ok = d.execCommand('copy'); } catch (e2) {}
    ta.remove();
    return ok;
  }
};
const makeCopyButton = (label, getText) => {
  const b = el('button', 'sgv-copy');
  b.type = 'button';
  b.setAttribute('aria-label', label);
  const t = el('span', '', 'Copy');
  b.appendChild(t);
  let timer;
  b.addEventListener('click', async () => {
    const ok = await copyText(getText());
    t.textContent = ok ? 'Copied' : 'Press Ctrl+C';
    b.classList.toggle('is-done', ok);
    if (live) live.textContent = ok ? 'Copied to clipboard' : 'Could not copy automatically';
    w.clearTimeout(timer);
    timer = w.setTimeout(() => { t.textContent = 'Copy'; b.classList.remove('is-done'); if (live) live.textContent = ''; }, 2200);
  });
  return b;
};
$$('.contact-detail').forEach(box => {
  const small = $('small', box), p = $('p', box);
  if (!small || !p) return;
  const kind = small.textContent.trim().toLowerCase();
  if (!/^(phone|email|address)$/.test(kind)) return;
  const link = $('a', p);
  if ((kind === 'phone' || kind === 'email') && !link) return;
  const value = (link ? link.textContent : p.innerText).trim();
  if (!value) return;
  box.classList.add('has-copy');
  box.appendChild(makeCopyButton('Copy ' + kind, () => value));
});
$$('pre').forEach(pre => {
  if (pre.parentElement && pre.parentElement.classList.contains('sgv-code')) return;
  const wrap = el('div', 'sgv-code');
  pre.parentNode.insertBefore(wrap, pre);
  wrap.appendChild(pre);
  wrap.appendChild(makeCopyButton('Copy code', () => pre.innerText));
});
$$('[data-sgv-copy]').forEach(n => n.addEventListener('click', () => copyText(n.getAttribute('data-sgv-copy'))));
const isEventPage = d.body.classList.contains('single-sgv_event') || d.body.classList.contains('single-event');
const article = (d.body.classList.contains('single') && !isEventPage) ? $('article.prose-page') : null;
if (article) {
  const bar2 = el('div', 'sgv-share');
  bar2.appendChild(el('span', '', 'Share this page'));
  bar2.appendChild(makeCopyButton('Copy link to this page', () => w.location.href.split('#')[0]));
  article.appendChild(bar2);
}

/* ---- UTM campaign details: kept for this tab only, sent with a contact enquiry ---- */
const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
try {
  const params = new URLSearchParams(w.location.search), found = [];
  UTM_KEYS.forEach(k => { const v = (params.get(k) || '').trim().slice(0, 100); if (v) found.push(k + '=' + encodeURIComponent(v)); });
  if (found.length) ss.set('sgv_utm', found.join('&'));
} catch (e) {}

/* ---- Contact form: validation, confirmation, success and error states ---- */
const form = $('form[data-sgv-contact]') || (() => { const a = $('form input[name="action"][value="sgv_contact"]'); return a ? a.form : null; })();
if (form) {
  const panel = form.closest('.contact-form-panel') || form.parentNode;
  const submitBtn = $('button[type="submit"]', form);
  const submitLabel = submitBtn ? submitBtn.textContent : 'Send message';
  const rules = [
    ['sgv_name', 'Please enter your name.'],
    ['sgv_email', 'Please enter a valid email address, for example name@example.com.'],
    ['sgv_subject', 'Please enter a subject.'],
    ['sgv_message', 'Please write at least 10 characters.']
  ];
  const stored = ss.get('sgv_utm');
  if (stored) {
    const hidden = el('input'); hidden.type = 'hidden'; hidden.name = 'sgv_utm'; hidden.value = stored;
    form.appendChild(hidden);
  }
  form.noValidate = true;
  const summary = el('div', 'sgv-form-summary');
  summary.setAttribute('role', 'alert'); summary.hidden = true;
  form.insertBefore(summary, form.firstChild);

  const clearErrors = () => {
    $$('.sgv-field-error', form).forEach(n => n.remove());
    $$('[aria-invalid]', form).forEach(i => { i.removeAttribute('aria-invalid'); i.removeAttribute('aria-describedby'); });
    summary.hidden = true; summary.textContent = '';
  };
  const validate = () => {
    clearErrors();
    const bad = [];
    rules.forEach(r => {
      const f = form.elements[r[0]]; if (!f) return;
      const v = f.value.trim(); let ok = v !== '';
      if (ok && r[0] === 'sgv_email') ok = f.validity.valid && /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v);
      if (ok && r[0] === 'sgv_message') ok = v.length >= 10;
      if (!ok) bad.push([f, r[1]]);
    });
    if (!bad.length) return true;
    summary.appendChild(el('strong', '', bad.length === 1 ? 'There is 1 thing to fix before sending:' : 'There are ' + bad.length + ' things to fix before sending:'));
    const ul = el('ul');
    bad.forEach(b => {
      const f = b[0], msg = b[1], id = f.id + '-error';
      const note = el('span', 'sgv-field-error', msg); note.id = id;
      (f.parentNode || form).appendChild(note);
      f.setAttribute('aria-invalid', 'true'); f.setAttribute('aria-describedby', id);
      const li = el('li'), a = el('a', '', msg); a.href = '#' + f.id;
      a.addEventListener('click', ev => { ev.preventDefault(); f.focus(); });
      li.appendChild(a); ul.appendChild(li);
    });
    summary.appendChild(ul); summary.hidden = false;
    bad[0][0].focus();
    return false;
  };
  form.addEventListener('input', e => {
    const f = e.target;
    if (f.getAttribute && f.getAttribute('aria-invalid') === 'true') {
      f.removeAttribute('aria-invalid'); f.removeAttribute('aria-describedby');
      const n = f.parentNode && $('.sgv-field-error', f.parentNode); if (n) n.remove();
    }
  });

  let stateBox = null;
  const removeState = () => { if (stateBox) { stateBox.remove(); stateBox = null; } $$('.form-notice', panel).forEach(n => n.remove()); };
  const phoneLink = $('.contact-detail a[href^="tel:"]'), mailLink = $('.contact-detail a[href^="mailto:"]');
  const reach = () => {
    const bits = [];
    if (phoneLink) bits.push('call ' + phoneLink.textContent.trim());
    if (mailLink) bits.push('email ' + mailLink.textContent.trim());
    return bits.length ? ' You can also ' + bits.join(' or ') + '.' : '';
  };
  const messages = {
    failed: 'Your message could not be sent right now.' ,
    invalid: 'Some details were not accepted. Please check the form and try again. If this page has been open for a long time, reload it first.',
    slow: 'You have sent several messages in a short time. Please wait a little and try again.',
    unconfigured: 'The contact form is not ready yet. Please contact the school directly.',
    network: 'We could not reach the website. Please check your internet connection. Your message is still here, so you can try again.'
  };
  const iconSvg = (path) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + path + '</svg>';

  const showState = (state, ctx) => {
    ctx = ctx || {};
    removeState();
    if (state === 'sent') {
      stateBox = el('div', 'sgv-form-state sgv-form-state--success');
      stateBox.setAttribute('role', 'status'); stateBox.tabIndex = -1;
      stateBox.insertAdjacentHTML('afterbegin', '<span class="sgv-form-state__icon">' + iconSvg('<path d="m5 12.5 4.5 4.5L19 7.5"/>') + '</span>');
      const wrap = el('div');
      wrap.appendChild(el('h3', '', 'Message sent'));
      const first = (ctx.name || '').split(/\s+/)[0];
      wrap.appendChild(el('p', '', (first ? 'Thank you, ' + first + '. ' : 'Thank you. ') + 'Your message has been passed to the school mail service.' + (ctx.email ? ' We will reply to ' + ctx.email + '.' : '')));
      const again = el('button', 'button sgv-btn-line', 'Send another message');
      again.type = 'button';
      again.addEventListener('click', () => { removeState(); form.reset(); clearErrors(); form.hidden = false; const f = form.elements.sgv_name; if (f) f.focus(); });
      wrap.appendChild(again);
      stateBox.appendChild(wrap);
      form.hidden = true;
      form.parentNode.insertBefore(stateBox, form);
      stateBox.focus();
      return;
    }
    form.hidden = false;
    stateBox = el('div', 'sgv-form-state sgv-form-state--error');
    stateBox.setAttribute('role', 'alert'); stateBox.tabIndex = -1;
    stateBox.insertAdjacentHTML('afterbegin', '<span class="sgv-form-state__icon">' + iconSvg('<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5v5.5M12 16.5v.01"/>') + '</span>');
    const wrap = el('div');
    wrap.appendChild(el('h3', '', 'Your message was not sent'));
    wrap.appendChild(el('p', '', (messages[state] || messages.failed) + (state === 'failed' || state === 'network' || state === 'unconfigured' ? reach() : '')));
    stateBox.appendChild(wrap);
    form.parentNode.insertBefore(stateBox, form);
    stateBox.focus();
  };

  const setLoading = on => {
    if (!submitBtn) return;
    submitBtn.disabled = on; submitBtn.classList.toggle('is-loading', on);
    submitBtn.setAttribute('aria-busy', String(on));
    submitBtn.textContent = on ? 'Sending\u2026' : submitLabel;
  };
  const send = async () => {
    setLoading(true);
    const ctx = { name: form.elements.sgv_name ? form.elements.sgv_name.value.trim() : '', email: form.elements.sgv_email ? form.elements.sgv_email.value.trim() : '' };
    try {
      const res = await w.fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
      let state = 'failed';
      try { state = new URL(res.url).searchParams.get('contact') || 'failed'; } catch (e) {}
      showState(state, ctx);
    } catch (err) { showState('network', ctx); }
    setLoading(false);
  };
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validate()) return;
    removeState();
    const yes = await ask({
      title: 'Send your message?',
      message: 'Please check these details. Your message will be sent to the school office.',
      details: [['Name', form.elements.sgv_name.value.trim()], ['Reply to', form.elements.sgv_email.value.trim()], ['Subject', form.elements.sgv_subject.value.trim()]],
      ok: 'Send message', cancel: 'Keep editing'
    });
    if (yes) send();
  });

  // Visitor arrived back from a server-side redirect (script was slow or form was posted without it).
  try {
    const back = new URLSearchParams(w.location.search).get('contact');
    if (back) {
      showState(back, {});
      w.history.replaceState(null, '', w.location.pathname + w.location.hash);
    }
  } catch (e) {}
}

/* ---- Floating contact button ---- */
const fab = $('.sgv-contact__button'), fabPanel = $('#sgv-contact-panel');
if (fab && fabPanel) {
  const setFab = open => { fab.setAttribute('aria-expanded', String(open)); fabPanel.hidden = !open; };
  fab.addEventListener('click', () => setFab(fab.getAttribute('aria-expanded') !== 'true'));
  d.addEventListener('keydown', e => { if (e.key === 'Escape' && !fabPanel.hidden) { setFab(false); fab.focus(); } });
  d.addEventListener('click', e => { if (!fabPanel.hidden && !e.target.closest('.sgv-contact')) setFab(false); });
}

/* ---- FAQ: expand/collapse all and deep links ---- */
const faq = $('.sgv-faq');
if (faq) {
  const items = $$('details', faq), toggle = $('[data-sgv-faq-toggle]', faq);
  if (toggle && items.length > 1) {
    toggle.hidden = false;
    const sync = () => { toggle.textContent = items.every(i => i.open) ? 'Collapse all' : 'Expand all'; };
    toggle.addEventListener('click', () => { const open = !items.every(i => i.open); items.forEach(i => { i.open = open; }); sync(); });
    items.forEach(i => i.addEventListener('toggle', sync));
    sync();
  }
  const openHash = () => { const t = w.location.hash && $(w.location.hash.replace(/[^#\w-]/g, ''), faq); if (t && t.tagName === 'DETAILS') { t.open = true; } };
  openHash(); w.addEventListener('hashchange', openHash);
}

/* ---- Printing: open every answer and fill in the page address ---- */
let reopened = [];
w.addEventListener('beforeprint', () => {
  const u = $('[data-sgv-print-url]');
  if (u) u.textContent = w.location.href.split('#')[0] + '  \u2022  Printed ' + new Date().toLocaleDateString();
  // beforeprint can fire more than once (print preview), so remember every answer we opened.
  const closed = $$('details:not([open])');
  closed.forEach(n => { n.open = true; });
  reopened = reopened.concat(closed);
});
w.addEventListener('afterprint', () => { reopened.forEach(n => { n.open = false; }); reopened = []; });
})();
