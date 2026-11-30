/* ----------------------------------------
PHYSIOMINS — Barre d'information défilante (module pmtopbar)
@author Lucas Troteseil <https://lucas-troteseil.fr/> · AFL-3.0
- chevrons précédent / suivant, balayage tactile
- défilement automatique : pause au survol et au focus, arrêté dès que le
  visiteur navigue lui-même, et désactivé si « réduire les animations »
- la couleur de fond suit la diapositive affichée
---------------------------------------- */
(function () {
  'use strict';

  function init(root) {
    var slides = root.querySelectorAll('.pm-topbar__slide');
    if (slides.length < 2) return;

    var delay = (parseInt(root.getAttribute('data-interval'), 10) || 0) * 1000;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var index = 0, timer = null, paused = false, manual = false, x0 = null;

    function show(i) {
      slides[index].classList.remove('is-active');
      slides[index].setAttribute('aria-hidden', 'true');
      index = (i + slides.length) % slides.length;
      slides[index].classList.add('is-active');
      slides[index].removeAttribute('aria-hidden');
      root.style.backgroundColor = slides[index].getAttribute('data-bg') || root.style.backgroundColor;
    }

    // (re)lance le minuteur seulement si rien ne s'y oppose
    function play() {
      clearInterval(timer);
      timer = delay && !reduce && !paused && !manual && !document.hidden
        ? setInterval(function () { show(index + 1); }, delay)
        : null;
    }

    function pause(on) { paused = on; play(); }

    // navigation par le visiteur : le défilement automatique ne reprend plus
    function step(n) { manual = true; play(); show(index + n); }

    root.addEventListener('click', function (e) {
      var nav = e.target.closest('.pm-topbar__nav');
      if (nav) step(nav.classList.contains('pm-topbar__nav--prev') ? -1 : 1);
    });
    root.addEventListener('mouseenter', function () { pause(true); });
    root.addEventListener('mouseleave', function () { pause(false); });
    root.addEventListener('focusin', function () { pause(true); });
    root.addEventListener('focusout', function (e) { if (!root.contains(e.relatedTarget)) pause(false); });
    document.addEventListener('visibilitychange', play);
    root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      var dx = x0 === null ? 0 : e.changedTouches[0].clientX - x0;
      x0 = null;
      if (Math.abs(dx) > 40) step(dx < 0 ? 1 : -1);
    }, { passive: true });

    play();
  }

  function boot() {
    var root = document.getElementById('pm-topbar');
    if (root) init(root);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
