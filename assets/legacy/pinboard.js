/* Pinboard: header search panel. Small, dependency-free, keyboard friendly. */
(function () {
  'use strict';
  var top = document.querySelector('.top');
  var btn = document.querySelector('.pb-searchbtn');
  var panel = document.getElementById('pb-search');
  if (!top || !btn || !panel) return;

  var input = panel.querySelector('input[type="search"]');
  var burger = document.querySelector('.burger');
  var nav = document.querySelector('.nav');

  function closeNav() {
    if (!nav || !burger) return;
    nav.classList.remove('open');
    burger.setAttribute('aria-expanded', 'false');
    burger.setAttribute('aria-label', 'Open menu');
  }
  function setOpen(open) {
    top.classList.toggle('pb-search-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      closeNav();
      if (input) window.setTimeout(function () { input.focus(); }, 60);
    }
  }

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    setOpen(!top.classList.contains('pb-search-open'));
  });

  // opening the mobile menu closes search
  if (burger) burger.addEventListener('click', function () { setOpen(false); });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && top.classList.contains('pb-search-open')) {
      setOpen(false);
      btn.focus();
    }
  });
  document.addEventListener('click', function (e) {
    if (top.classList.contains('pb-search-open') && !panel.contains(e.target) && !btn.contains(e.target)) setOpen(false);
  });

  // do not submit an empty search
  var form = panel.tagName === 'FORM' ? panel : panel.querySelector('form');
  if (form && input) {
    form.addEventListener('submit', function (e) {
      if (!input.value.trim()) { e.preventDefault(); input.focus(); }
    });
  }
})();
