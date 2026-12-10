/* PSYCHART.CO intro sound: plays once per visit, never loops.
   Browsers usually block sound until the visitor interacts with the page, so if the first
   attempt is blocked we wait for the first tap / click / key press and play it then.
   The "already played" flag is only set once playback really starts, and lasts for the browser session,
   so moving between pages does not replay it. */
(function () {
  'use strict';
  var cfg = window.PSYCHART_INTRO;
  if (!cfg || !cfg.src) return;
  var KEY = 'psychart-intro-played';

  function played() { try { return sessionStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
  function mark() { try { sessionStorage.setItem(KEY, '1'); } catch (e) {} }
  if (played()) return;

  var audio = new Audio(cfg.src);
  audio.loop = false;
  audio.preload = 'auto';
  var started = false, EVENTS = ['pointerdown', 'touchstart', 'keydown', 'click'];

  function disarm() { EVENTS.forEach(function (ev) { window.removeEventListener(ev, onGesture, true); }); }
  function attempt() {
    if (started) return;
    var p;
    try { p = audio.play(); } catch (e) { return arm(); }
    if (p && p.then) {
      p.then(function () { started = true; mark(); disarm(); }).catch(arm);
    } else { started = true; mark(); disarm(); }
  }
  function onGesture() { attempt(); }
  function arm() { if (started) return; EVENTS.forEach(function (ev) { window.addEventListener(ev, onGesture, { capture: true, passive: true }); }); }

  attempt();
})();
