(function () {
  function initialize() {
    document.querySelectorAll('.atelier-timeline-experience').forEach(function (wrapper) {
      var viewport = wrapper.querySelector('.timeline-scroll');
      var slides = Array.from(wrapper.querySelectorAll('.timeline-item'));
      var prev = wrapper.querySelector('[data-timeline-prev]');
      var next = wrapper.querySelector('[data-timeline-next]');
      var count = wrapper.querySelector('.timeline-position');
      if (!viewport || !slides.length) return;
      var current = 0;
      var prefersLessMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
      function position(item) { return item.offsetLeft - slides[0].offsetLeft; }
      function maxScroll() { return Math.max(0, viewport.scrollWidth - viewport.clientWidth); }
      function nearestVisibleIndex() {
        var left = viewport.scrollLeft;
        var index = 0;
        var difference = Infinity;
        slides.forEach(function (item, i) {
          var d = Math.abs(position(item) - left);
          if (d < difference) { difference = d; index = i; }
        });
        return index;
      }
      function update() {
        if (count) count.textContent = (current + 1) + ' / ' + slides.length;
        if (prev) prev.disabled = viewport.scrollLeft <= 2;
        if (next) next.disabled = viewport.scrollLeft >= maxScroll() - 2;
      }
      function go(direction) {
        current = nearestVisibleIndex();
        var target = Math.max(0, Math.min(slides.length - 1, current + direction));
        var wanted = Math.min(maxScroll(), position(slides[target]));
        // At the far end, still let the final item scroll into view.
        if (direction > 0 && wanted <= viewport.scrollLeft + 2) wanted = Math.min(maxScroll(), viewport.scrollLeft + slides[target].offsetWidth);
        if (direction < 0 && wanted >= viewport.scrollLeft - 2) wanted = Math.max(0, viewport.scrollLeft - slides[target].offsetWidth);
        viewport.scrollTo({left: wanted, behavior: prefersLessMotion.matches ? 'instant' : 'smooth'});
        current = target;
        update();
      }
      if (prev) prev.addEventListener('click', function () {go(-1);});
      if (next) next.addEventListener('click', function () {go(1);});
      var frame = 0;
      viewport.addEventListener('scroll', function () {
        if (frame) cancelAnimationFrame(frame);
        frame = requestAnimationFrame(function () {
          current = nearestVisibleIndex();
          update();
        });
      }, {passive:true});
      window.addEventListener('resize', update, {passive:true});
      update();
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
  else initialize();
})();
