/* Jamoon Laundry shared behaviour (v3) */
(function () {
  'use strict';

  // Server time keeps countdowns right even when the phone clock is off.
  var serverNow = parseInt(document.documentElement.getAttribute('data-server-now') || '0', 10);
  var offset = serverNow ? serverNow - Date.now() / 1000 : 0;
  function now() { return Date.now() / 1000 + offset; }

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function format(seconds) {
    seconds = Math.max(0, Math.floor(seconds));
    var h = Math.floor(seconds / 3600);
    var m = Math.floor((seconds % 3600) / 60);
    var s = seconds % 60;
    return (h > 0 ? h + ':' + pad(m) : pad(m)) + ':' + pad(s);
  }

  /*
   * <span data-countdown data-end="UNIX" data-start="UNIX" data-progress="#bar" data-on-zero="reload|event">
   */
  var timers = Array.prototype.slice.call(document.querySelectorAll('[data-countdown]'));
  // A timer that is already at zero when the page loads shows 00:00 and does nothing,
  // so a page that the server has not caught up with yet doesn't reload in a loop.
  timers.forEach(function (el) {
    if (parseFloat(el.getAttribute('data-end')) - now() <= 0) { el.removeAttribute('data-on-zero'); }
  });
  function tick() {
    var t = now();
    timers = timers.filter(function (el) {
      var end = parseFloat(el.getAttribute('data-end'));
      if (!end) { return false; }
      var left = end - t;
      el.textContent = format(left);

      var barSel = el.getAttribute('data-progress');
      var start = parseFloat(el.getAttribute('data-start'));
      if (barSel && start) {
        var bar = document.querySelector(barSel);
        if (bar) {
          var pct = Math.min(100, Math.max(0, ((t - start) / (end - start)) * 100));
          bar.style.width = pct.toFixed(1) + '%';
        }
      }

      if (left <= 0) {
        var action = el.getAttribute('data-on-zero');
        if (action === 'reload') {
          setTimeout(function () { window.location.reload(); }, 2500);
        } else if (action) {
          el.dispatchEvent(new CustomEvent('jm:zero', { bubbles: true, detail: action }));
        }
        return false;
      }
      return true;
    });
  }
  if (timers.length) {
    tick();
    setInterval(tick, 1000);
  }

  // Chip filters: <div data-filter-group="#target"> <button data-filter="Available" aria-pressed>
  document.querySelectorAll('[data-filter-group]').forEach(function (group) {
    var target = document.querySelector(group.getAttribute('data-filter-group'));
    var empty = document.querySelector(group.getAttribute('data-filter-empty') || '#none');
    if (!target) { return; }
    group.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-filter]');
      if (!btn) { return; }
      group.querySelectorAll('[data-filter]').forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
      var value = btn.getAttribute('data-filter');
      var shown = 0;
      Array.prototype.forEach.call(target.children, function (item) {
        var groups = (item.getAttribute('data-group') || '').split(' ');
        var show = value === 'all' || groups.indexOf(value) !== -1;
        item.hidden = !show;
        if (show) { shown++; }
      });
      if (empty) { empty.hidden = shown !== 0; }
    });
  });

  // Dialog openers: <button data-open="#dialogId">, closers: <button data-close>
  document.addEventListener('click', function (event) {
    var opener = event.target.closest('[data-open]');
    if (opener) {
      var dialog = document.querySelector(opener.getAttribute('data-open'));
      if (dialog && dialog.showModal) { dialog.showModal(); }
    }
    var closer = event.target.closest('[data-close]');
    if (closer) {
      var d = closer.closest('dialog');
      if (d) { d.close(); }
    }
  });

  // POST helper used by booking pages; the CSRF header is added by View.php's fetch wrapper.
  window.jmPost = function (url, data) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
      body: new URLSearchParams(data)
    }).then(function (r) { return r.json(); });
  };
})();
