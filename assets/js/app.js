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
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('./assets/sw.js').catch(function () {});
    });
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
