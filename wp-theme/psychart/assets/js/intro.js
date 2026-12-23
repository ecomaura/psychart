/* PSYCHART.CO background music: loops continuously, with a "Pause Music" switch.
   A page reload always starts it again. A pause is remembered only while moving between pages.
   Browsers usually block sound until the visitor interacts with the page, so if the first
   attempt is blocked we start on the first tap / click / key press. */
(function () {
  'use strict';
  var cfg = window.PSYCHART_INTRO;
  if (!cfg || !cfg.src) return;
  var KEY = 'psychart-music-paused';
  var EVENTS = ['pointerdown', 'touchend', 'keydown', 'click'];
  var btns = Array.prototype.slice.call(document.querySelectorAll('[data-psy-music-toggle]'));
  var paused = false;
  try {
    var nav = performance.getEntriesByType('navigation')[0];
    if (nav && nav.type === 'reload') sessionStorage.removeItem(KEY);
    paused = sessionStorage.getItem(KEY) === '1';
  } catch (e) {}

  var audio = new Audio(cfg.src);
  audio.loop = true;
  audio.preload = paused ? 'none' : 'auto';

  function disarm() { EVENTS.forEach(function (ev) { window.removeEventListener(ev, onGesture, true); }); }
  function arm() { EVENTS.forEach(function (ev) { window.addEventListener(ev, onGesture, { capture: true, passive: true }); }); }
  function play() {
    var p = audio.play();
    if (p && p.then) p.then(disarm).catch(function () { if (!paused) arm(); });
  }
  function onGesture(e) {
    /* The switch handles its own taps. */
    if (e.target && e.target.closest && e.target.closest('[data-psy-music-toggle]')) return;
    if (!paused) play();
  }
  function paint() { btns.forEach(function (b) { b.setAttribute('aria-checked', paused ? 'true' : 'false'); }); }

  btns.forEach(function (b) {
    b.closest('[data-psy-music-row]').hidden = false;
    b.addEventListener('click', function () {
      paused = !paused;
      try { sessionStorage.setItem(KEY, paused ? '1' : '0'); } catch (e) {}
      paint();
      if (paused) { disarm(); audio.pause(); } else { play(); }
    });
  });

  paint();
  if (!paused) play();
})();
