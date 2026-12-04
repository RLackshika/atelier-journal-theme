/* v50: switch language reliably in every bilingual section; Mission/Vision stay stacked. */
(function () {
  'use strict';
  function setLanguage(lang) {
    var chosen = lang === 'ta' ? 'ta' : 'en';
    document.documentElement.setAttribute('data-sgv-lang', chosen);
    if (chosen === 'ta') document.documentElement.setAttribute('data-sgv-tamil', '');
    else document.documentElement.removeAttribute('data-sgv-tamil');

    document.querySelectorAll('.sgv-bi').forEach(function (group) {
      group.querySelectorAll('.sgv-bi-pane[lang]').forEach(function (pane) {
        var active = pane.getAttribute('lang') === chosen;
        pane.hidden = !active;
        pane.setAttribute('aria-hidden', active ? 'false' : 'true');
        pane.style.setProperty('display', active ? 'block' : 'none', 'important');
      });
      group.querySelectorAll('.sgv-bi-btn[data-sgv-set]').forEach(function (btn) {
        var active = btn.getAttribute('data-sgv-set') === chosen;
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    });
  }
  // Capturing works even if another theme listener interferes with bubbled click events.
  document.addEventListener('click', function (event) {
    var target = event.target;
    if (target && target.nodeType === 3) target = target.parentElement;
    var btn = target && target.closest ? target.closest('.sgv-bi-btn[data-sgv-set]') : null;
    if (!btn) return;
    setLanguage(btn.getAttribute('data-sgv-set'));
  }, true);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { setLanguage('en'); });
  } else setLanguage('en');
})();
