/**
 * Подсветка текущего пункта меню и раскрытие родителя в мега-меню.
 */
(function () {
  var path = window.location.pathname.replace(/\/+$/, '/');
  if (!path) path = '/';

  document.querySelectorAll('.header a[href], .footer a[href]').forEach(function (link) {
    var href = link.getAttribute('href') || '';
    if (href.charAt(0) !== '/') return;
    var clean = href.split('#')[0].replace(/\/+$/, '/');
    if (!clean) return;
    if (clean === path && path !== '/') {
      link.classList.add('is-current');
      var sub = link.closest('.menu__submenu');
      if (sub) {
        var parent = sub.parentElement ? sub.parentElement.querySelector('a, .menu__link') : null;
        if (parent) parent.classList.add('is-current');
      }
    }
  });
})();
