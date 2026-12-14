(function () {
  'use strict';

  var modal = null;
  var message = null;
  var pending = null;
  var bypass = false;

  function open(form) {
    if (!modal) return;

    pending = form;
    var text = form.getAttribute('data-confirm');
    if (message && text) message.textContent = text;

    modal.classList.add('is-open');
    document.body.classList.add('modal-open');

    var ok = modal.querySelector('[data-confirm-ok]');
    if (ok) ok.focus();
  }

  function close() {
    if (!modal) return;

    modal.classList.remove('is-open');
    if (!document.querySelector('.modal-root.is-open')) {
      document.body.classList.remove('modal-open');
    }
    pending = null;
  }

  document.addEventListener('DOMContentLoaded', function () {
    modal = document.getElementById('confirm-modal');
    if (!modal) return;

    message = modal.querySelector('[data-confirm-message]');

    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (bypass || !(form instanceof HTMLFormElement)) return;
      if (!form.hasAttribute('data-confirm')) return;

      event.preventDefault();
      open(form);
    });

    modal.querySelectorAll('[data-confirm-cancel]').forEach(function (button) {
      button.addEventListener('click', close);
    });

    var ok = modal.querySelector('[data-confirm-ok]');
    if (ok) {
      ok.addEventListener('click', function () {
        var form = pending;
        if (!form) return;

        bypass = true;
        close();
        try {
          form.requestSubmit ? form.requestSubmit() : form.submit();
        } finally {
          bypass = false;
        }
      });
    }

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && modal.classList.contains('is-open')) close();
    });
  });
})();
