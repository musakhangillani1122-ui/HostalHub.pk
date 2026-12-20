// assets/js/ui3d.js - the "3D" movement of the interface.
// 1. Cards with data-tilt lean toward the mouse, with a shine that follows it.
// 2. The home page scene (data-scene) turns slightly as the mouse moves, so the floating labels show depth.
// 3. Sections with class hh-reveal fade up when they scroll into view.
// Nothing moves for people who turned off animations, or on touch screens (no mouse to follow).

(function () {
  var calm  = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var mouse = window.matchMedia('(pointer: fine)').matches;

  // 1. Tilt cards
  if (!calm && mouse) {
    document.querySelectorAll('[data-tilt]').forEach(function (card) {
      card.classList.add('hh-tilt');
      card.addEventListener('pointermove', function (e) {
        var box = card.getBoundingClientRect();
        var x = (e.clientX - box.left) / box.width - 0.5;    // -0.5 (left) .. 0.5 (right)
        var y = (e.clientY - box.top) / box.height - 0.5;    // -0.5 (top)  .. 0.5 (bottom)
        card.style.setProperty('--rx', (-y * 7).toFixed(2) + 'deg');
        card.style.setProperty('--ry', (x * 9).toFixed(2) + 'deg');
        card.style.setProperty('--mx', ((x + 0.5) * 100).toFixed(0) + '%');
        card.style.setProperty('--my', ((y + 0.5) * 100).toFixed(0) + '%');
      });
      card.addEventListener('pointerleave', function () {
        card.style.setProperty('--rx', '0deg');
        card.style.setProperty('--ry', '0deg');
      });
    });
  }

  // 2. The 3D scene on the home page
  var scene = document.querySelector('[data-scene]');
  if (scene && !calm && mouse) {
    var inner = scene.querySelector('.hh-scene-inner');
    window.addEventListener('pointermove', function (e) {
      var x = e.clientX / window.innerWidth - 0.5;
      var y = e.clientY / window.innerHeight - 0.5;
      inner.style.setProperty('--sy', (-10 + x * 16).toFixed(2) + 'deg');
      inner.style.setProperty('--sx', (8 - y * 12).toFixed(2) + 'deg');
    });
  }

  // 3. Fade-up on scroll
  var hidden = document.querySelectorAll('.hh-reveal');
  if (calm || !('IntersectionObserver' in window)) {
    hidden.forEach(function (el) { el.classList.add('is-visible'); });
  } else {
    var watcher = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          watcher.unobserve(entry.target);               // animate only once
        }
      });
    }, { threshold: 0.12 });
    hidden.forEach(function (el) { watcher.observe(el); });
  }
})();
