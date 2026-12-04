(() => {
 'use strict';
 // Deterrents only. Browsers do not offer a reliable screenshot-blocking API.
 const regions = '.school-photo-privacy,.teacher-year-photo,.staff-photo,.atelier-leader-photo';
 const root = document.documentElement;
 // v149: phones. Mobile browsers fire window "blur" when the address bar or a menu is touched and often
 // never send "focus" again, which left every photograph hidden. On touch devices only a hidden tab hides photos.
 const TOUCH = (window.matchMedia && matchMedia('(pointer:coarse)').matches) || (navigator.maxTouchPoints || 0) > 0;
 const shield = hidden => root.classList.toggle('school-photos-hidden', hidden);
 shield(false);
 document.addEventListener('visibilitychange', () => shield(document.hidden));
 window.addEventListener('blur', () => { if (!TOUCH) shield(true); });
 window.addEventListener('focus', () => shield(document.hidden));
 window.addEventListener('pageshow', () => shield(document.hidden));
 if (TOUCH) document.addEventListener('touchstart', () => { if (!document.hidden) shield(false); }, { passive: true });
 document.addEventListener('contextmenu', e => {if (e.target.closest(regions)) e.preventDefault();});
 document.addEventListener('dragstart', e => {if (e.target.closest(regions)) e.preventDefault();});
})();