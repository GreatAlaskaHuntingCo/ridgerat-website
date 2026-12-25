// Phone menu and the two forms (contact, waitlist). No libraries.
(function () {
  var body = document.body;
  var toggle = document.querySelector('.nav-toggle');

  function setMenu(open) {
    body.classList.toggle('nav-open', open);
    if (toggle) {
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
  }

  if (toggle) {
    toggle.addEventListener('click', function () {
      setMenu(!body.classList.contains('nav-open'));
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setMenu(false);
    });
    document.querySelectorAll('.main-nav a').forEach(function (a) {
      a.addEventListener('click', function () { setMenu(false); });
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 860) setMenu(false);
    });
  }

  // FORMS
  // Each form posts to a small PHP script on our own hosting (contact/send.php
  // or signup.php). The page stamps when it loaded (a spam check), sends
  // without leaving the page and shows the answer under the button.
  var fallback = 'Sorry, that didn\u2019t send. Please email hello@ridgerat.com instead.';
  document.querySelectorAll('form[data-service="mail"]').forEach(function (form) {
    var note = form.querySelector('.form-note');
    var button = form.querySelector('button[type="submit"]');
    var stamp = form.querySelector('input[name="t"]');
    if (stamp) stamp.value = String(Date.now());

    var params = new URLSearchParams(window.location.search);
    if (note && params.has('sent')) note.textContent = 'Thanks! It\u2019s on its way.';
    if (note && params.has('error')) note.textContent = fallback;

    if (!window.fetch || !window.FormData) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (button) button.disabled = true;
      if (note) note.textContent = 'Sending\u2026';
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json' }
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (note) note.textContent = data.message;
          if (data.ok) form.reset();
        })
        .catch(function () {
          if (note) note.textContent = fallback;
        })
        .then(function () {
          if (button) button.disabled = false;
          if (stamp) stamp.value = String(Date.now());
        });
    });
  });
})();
