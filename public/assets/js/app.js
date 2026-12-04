// Aldalil Academic Portal — small progressive enhancements. The app is fully usable without JavaScript.
(function () {
  'use strict';

  // Mobile menu
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-toggle="nav"]');
    if (t) {
      var nav = document.getElementById('nav');
      if (nav) { nav.classList.toggle('open'); }
    }
    if (e.target.closest('[data-print]')) { window.print(); }
    if (e.target.closest('[data-back]')) { window.history.back(); }
  });

  // Confirm dialogs (text comes from the server so it is already translated)
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) {
      e.preventDefault();
    }
  });

  // Live units total on the course-registration form
  var form = document.getElementById('regform');
  if (form) {
    var out = document.getElementById('units-total');
    var max = parseInt(form.getAttribute('data-max'), 10) || 0;
    var update = function () {
      var sum = 0;
      form.querySelectorAll('.course-check:checked').forEach(function (c) {
        sum += parseInt(c.getAttribute('data-units'), 10) || 0;
      });
      out.textContent = String(sum);
      out.classList.toggle('danger', max > 0 && sum > max);
    };
    form.addEventListener('change', update);
    update();
  }
})();
