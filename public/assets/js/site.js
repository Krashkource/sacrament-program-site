/* sacrament-program-site — public site behaviour (no inline scripts; CSP-friendly). */
(function () {
  'use strict';

  // Auto-open the current program once per visit, with a Stay button.
  var box = document.getElementById('countdown');
  if (box) {
    var key = 'spm-opened';
    var seen = false;
    try { seen = sessionStorage.getItem(key) === '1'; } catch (e) { seen = false; }
    // Coming back with the Back button should not bounce the visitor forward again.
    var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
    if (nav && nav.type === 'back_forward') { seen = true; }
    if (!seen) {
      box.hidden = false;
      var left = parseInt(box.getAttribute('data-seconds'), 10) || 10;
      var out = box.querySelector('.count');
      var timer = setInterval(function () {
        left -= 1;
        out.textContent = String(Math.max(left, 0));
        if (left <= 0) {
          clearInterval(timer);
          try { sessionStorage.setItem(key, '1'); } catch (e) { /* private mode */ }
          window.location.href = box.getAttribute('data-href');
        }
      }, 1000);
      var mark = function () { try { sessionStorage.setItem(key, '1'); } catch (e) { /* ignore */ } };
      document.getElementById('stay').addEventListener('click', function () { clearInterval(timer); mark(); box.hidden = true; });
      box.querySelector('a').addEventListener('click', mark);
    }
  }

  // Missionary emails are stored reversed + base64 in the page so simple scrapers can't read them.
  document.querySelectorAll('a.em[data-m]').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      if (a.getAttribute('data-shown')) { return; }
      ev.preventDefault();
      var addr = atob(a.getAttribute('data-m')).split('').reverse().join('');
      a.textContent = addr;
      a.href = 'mailto:' + addr;
      a.setAttribute('data-shown', '1');
    });
  });
})();
