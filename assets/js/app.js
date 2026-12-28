/* HadirQu — JS umum */
(function () {
  'use strict';

  // Toggle sidebar pada mobile
  document.addEventListener('click', function (e) {
    if (e.target && e.target.classList && e.target.classList.contains('menu-toggle')) {
      document.querySelector('.app')?.classList.toggle('nav-open');
    }
  });

  // Konfirmasi aksi hapus / penting
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      var msg = el.getAttribute('data-confirm') || 'Yakin melanjutkan?';
      if (!confirm(msg)) ev.preventDefault();
    });
  });

  // Registrasi Service Worker (PWA) bila ada
  // Derivasi root app dari URL manifest agar scope mencakup semua halaman.
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      var manifestLink = document.querySelector('link[rel="manifest"]');
      if (!manifestLink) return;
      var root = manifestLink.href.replace(/assets\/manifest\.webmanifest.*$/, '');
      navigator.serviceWorker.register(root + 'sw.js').catch(function () {});
    });
  }

  // Jam WIB live: .js-clock (lengkap), .js-clock-time (HH:MM:SS), .js-clock-date (tanggal)
  function tickClock() {
    var now = new Date();
    var dOpt = { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', year: 'numeric' };
    var tOpt = { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
    var dStr, tStr;
    try { dStr = now.toLocaleDateString('id-ID', dOpt); tStr = now.toLocaleTimeString('id-ID', tOpt); }
    catch (e) { return; }
    document.querySelectorAll('.js-clock').forEach(function (el) { el.textContent = dStr + ' • ' + tStr; });
    document.querySelectorAll('.js-clock-time').forEach(function (el) { el.textContent = tStr; });
    document.querySelectorAll('.js-clock-date').forEach(function (el) { el.textContent = dStr; });
  }
  if (document.querySelector('.js-clock, .js-clock-time')) {
    tickClock();
    setInterval(tickClock, 1000);
  }

  // Auto-dismiss alert
  setTimeout(function () {
    document.querySelectorAll('.alert').forEach(function (a) {
      a.style.transition = 'opacity .4s';
      a.style.opacity = '0';
      setTimeout(function () { a.remove(); }, 400);
    });
  }, 4000);
})();
