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

    var prev = root.querySelector('.pm-topbar__nav--prev');
    var next = root.querySelector('.pm-topbar__nav--next');
    var interval = parseInt(root.getAttribute('data-interval'), 10) || 0;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var index = 0;
    var timer = null;
    var paused = false;
    var manual = false;

    function go(i) {
      slides[index].classList.remove('is-active');
      slides[index].setAttribute('aria-hidden', 'true');
      index = (i + slides.length) % slides.length;
      slides[index].classList.add('is-active');
      slides[index].removeAttribute('aria-hidden');
      var bg = slides[index].getAttribute('data-bg');
      if (bg) root.style.backgroundColor = bg;
    }

    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    function start() {
      stop();
      if (interval > 0 && !reduce && !paused && !manual && !document.hidden) {
        timer = setInterval(function () { go(index + 1); }, interval * 1000);
      }
    }

    // navigation par le visiteur : on ne relance plus le défilement automatique
    function userGo(step) {
      manual = true;
      stop();
      go(index + step);
    }

    if (prev) prev.addEventListener('click', function () { userGo(-1); });
    if (next) next.addEventListener('click', function () { userGo(1); });

    root.addEventListener('mouseenter', function () { paused = true; stop(); });
    root.addEventListener('mouseleave', function () { paused = false; start(); });
    root.addEventListener('focusin', function () { paused = true; stop(); });
    root.addEventListener('focusout', function (e) {
      if (!root.contains(e.relatedTarget)) { paused = false; start(); }
    });
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { stop(); } else { start(); }
    });

    var x0 = null;
    root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      x0 = null;
      if (Math.abs(dx) > 40) userGo(dx < 0 ? 1 : -1);
    }, { passive: true });

    start();
  }

  function boot() {
    var root = document.getElementById('pm-topbar');
    if (root) init(root);
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); }
  else { boot(); }
})();
