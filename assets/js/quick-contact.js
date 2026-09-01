(() => {
  'use strict';

  const modal = document.getElementById('quickContactModal');
  if (!modal) return;

  const card = modal.querySelector('.quick-contact-card');
  const form = modal.querySelector('[data-quick-contact-form]');
  const closeButton = modal.querySelector('[data-close-quick-contact]');
  let lastTrigger = null;

  const firstFocusable = () => modal.querySelector('input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled]), button:not([disabled])');

  const openModal = trigger => {
    lastTrigger = trigger || document.activeElement;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('quick-contact-open');
    window.setTimeout(() => firstFocusable()?.focus(), 40);
  };

  const closeModal = () => {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('quick-contact-open');
    if (lastTrigger && typeof lastTrigger.focus === 'function') lastTrigger.focus();
  };

  // Event delegation makes the popup work for header buttons and any future
  // buttons added through the CMS/plugin system without extra JavaScript.
  document.addEventListener('click', event => {
    const opener = event.target.closest('[data-open-quick-contact]');
    if (opener) {
      event.preventDefault();
      openModal(opener);
      return;
    }
    if (event.target === modal || event.target.closest('[data-close-quick-contact]')) {
      event.preventDefault();
      closeModal();
    }
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && modal.classList.contains('open')) closeModal();
    if (event.key !== 'Tab' || !modal.classList.contains('open') || !card) return;
    const focusable = [...card.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),textarea:not([disabled]),select:not([disabled]),[tabindex]:not([tabindex="-1"])')]
      .filter(el => el.offsetParent !== null);
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  if (!form) return;

  const message = form.querySelector('.quick-contact-message');
  const fieldWrap = control => control?.closest('.quick-field');
  const fieldError = control => fieldWrap(control)?.querySelector('.quick-field-error');

  const clearErrors = () => {
    form.querySelectorAll('.quick-field').forEach(wrap => {
      wrap.classList.remove('invalid');
      const error = wrap.querySelector('.quick-field-error');
      if (error) error.textContent = '';
    });
  };

  const setFieldError = (control, text) => {
    const wrap = fieldWrap(control);
    if (wrap) wrap.classList.add('invalid');
    const error = fieldError(control);
    if (error) error.textContent = text || 'Please complete this field.';
  };

  form.addEventListener('input', event => {
    const control = event.target;
    const wrap = fieldWrap(control);
    if (wrap) wrap.classList.remove('invalid');
    const error = fieldError(control);
    if (error) error.textContent = '';
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    clearErrors();

    if (!form.checkValidity()) {
      const invalid = [...form.querySelectorAll(':invalid')];
      invalid.forEach(control => setFieldError(control, control.validationMessage || 'Please complete this field.'));
      invalid[0]?.focus();
      return;
    }

    const submit = form.querySelector('[type="submit"]');
    const originalLabel = submit?.textContent || 'Send Message';
    if (submit) {
      submit.disabled = true;
      submit.textContent = 'Sending…';
    }
    if (message) {
      message.className = 'quick-contact-message';
      message.textContent = '';
    }

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });

      const raw = await response.text();
      let data = null;
      try { data = JSON.parse(raw); } catch (_) { /* handled below */ }

      if (!response.ok || !data || data.ok !== true) {
        if (data?.errors && typeof data.errors === 'object') {
          Object.entries(data.errors).forEach(([key, text]) => {
            const controls = [...form.elements];
            const control = controls.find(el => el.name === `field[${key}]`);
            if (control) setFieldError(control, String(text));
          });
        }
        throw new Error(data?.message || 'Unable to send your message. Please refresh the page and try again.');
      }

      if (message) {
        message.classList.add('show', 'success');
        message.textContent = data.message || 'Thank you. Your message has been received.';
      }
      form.reset();
    } catch (error) {
      if (message) {
        message.classList.add('show', 'error');
        message.textContent = error?.message || 'Unable to send your message right now.';
      }
    } finally {
      if (submit) {
        submit.disabled = false;
        submit.textContent = originalLabel;
      }
    }
  });
})();
