(() => {
  'use strict';
  const root = document.getElementById('uikl-site');
  if (!root) return;
  root.classList.add('enhanced');

  const menu = root.querySelector('.menu-toggle');
  const nav = root.querySelector('#page-nav');

  function setMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
    nav.classList.toggle('open', open);
  }
  menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
  nav.addEventListener('click', (event) => {
    if (event.target.closest('a')) setMenu(false);
  });
  document.addEventListener('click', (event) => {
    if (!event.target.closest('.header') && nav.classList.contains('open')) setMenu(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && nav.classList.contains('open')) {
      setMenu(false);
      menu.focus();
    }
  });
  window.matchMedia('(max-width: 830px)').addEventListener('change', () => setMenu(false));

  const dialog = root.querySelector('#project-dialog');
  const dialogImage = root.querySelector('#dialog-image');
  const dialogTitle = root.querySelector('#dialog-title');
  const dialogDescription = root.querySelector('#dialog-description');

  if (typeof dialog.showModal === 'function') {
    const viewport = dialog.querySelector('.dialog-image');
    const zoom = dialog.querySelector('.zoom');

    function setZoom(enlarged) {
      dialogImage.classList.toggle('is-zoomed', enlarged);
      zoom.classList.toggle('is-active', enlarged);
      zoom.setAttribute('aria-label', enlarged ? 'Уменьшить макет' : 'Увеличить макет');
    }

    zoom.addEventListener('click', () => {
      const position = viewport.scrollTop / viewport.scrollHeight;
      setZoom(!dialogImage.classList.contains('is-zoomed'));
      viewport.scrollTop = position * viewport.scrollHeight;
    });

    root.querySelectorAll('.project').forEach((card) => {
      card.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        dialogTitle.textContent = card.querySelector('h3').textContent;
        dialogDescription.textContent = card.dataset.description;
        dialogImage.alt = card.querySelector('img').alt;
        dialogImage.src = card.href;
        setZoom(false);
        dialog.showModal();
        viewport.scrollTo(0, 0);
      });
    });
    dialog.querySelector('.close').addEventListener('click', () => dialog.close());
    dialog.querySelector('a').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
      if (event.target !== dialog) return;
      const bounds = dialog.getBoundingClientRect();
      if (event.clientX < bounds.left || event.clientX > bounds.right ||
          event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
  }


  const form = root.querySelector('#lead-form');
  const contact = form.elements.contact;
  const brief = form.elements.brief;
  const consent = form.elements.consent;
  const submit = form.querySelector('button[type="submit"]');
  const submitLabel = submit.textContent;
  const errorMessage = root.querySelector('#lead-error');
  const result = root.querySelector('#lead-result');
  const endpoint = form.getAttribute('action');
  let ticket = null;
  let previousValues = '';
  let submitting = false;

  async function post(data) {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 30000);
    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {Accept: 'application/json'},
        body: data,
        signal: controller.signal,
      });
      const json = await response.json();
      if (!response.ok || !json || json.success !== true) {
        if (json && json.data && json.data.code === 'token') ticket = null;
        const detail = json && json.data && json.data.message;
        if (typeof detail === 'string') throw new FormResponseError(detail);
        throw new Error('Unreadable response');
      }
      return json.data;
    } finally {
      window.clearTimeout(timeout);
    }
  }

  class FormResponseError extends Error {}

  function recordLead() {
    const counter = Number(form.dataset.counter);
    if (counter > 0 && typeof window.ym === 'function') {
      try {
        window.ym(counter, 'reachGoal', 'landing_lead');
      } catch {
        // The confirmation remains available if analytics is blocked or unavailable.
      }
    }
  }

  function setSubmitting(pending) {
    submitting = pending;
    submit.disabled = pending;
    submit.textContent = pending ? 'Отправляем…' : submitLabel;
    contact.readOnly = pending;
    brief.readOnly = pending;
    consent.disabled = pending;
    form.setAttribute('aria-busy', String(pending));
  }

  contact.addEventListener('input', () => contact.setCustomValidity(''));
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submitting) return;
    if (!contact.value.trim()) {
      contact.setCustomValidity('Укажите телефон, ник в Telegram или почту.');
      contact.reportValidity();
      return;
    }
    if (form.hasAttribute('data-preview')) {
      errorMessage.textContent = 'Это локальный просмотр. Отправка заявок доступна на сайте.';
      errorMessage.hidden = false;
      return;
    }
    const data = new FormData(form);
    const currentValues = JSON.stringify([contact.value, brief.value, consent.checked]);
    if (currentValues !== previousValues) ticket = null;
    previousValues = currentValues;
    errorMessage.hidden = true;
    setSubmitting(true);
    try {
      if (!ticket) ticket = await post(new URLSearchParams({action: 'uikit_landing_ticket'}));
      data.set('ticket', ticket.ticket);
      data.set('nonce', ticket.nonce);
      await post(data);
    } catch (error) {
      errorMessage.textContent = error instanceof FormResponseError ? error.message :
        'Ответ от сайта не получен. Проверьте соединение и нажмите кнопку ещё раз или напишите нам напрямую.';
      errorMessage.hidden = false;
      return;
    } finally {
      setSubmitting(false);
    }
    form.hidden = true;
    result.hidden = false;
    result.focus({preventScroll: true});
    form.reset();
    ticket = null;
    previousValues = '';
    recordLead();
  });
  root.querySelector('#new-lead').addEventListener('click', () => {
    result.hidden = true;
    form.hidden = false;
    contact.focus({preventScroll: true});
  });
  form.hidden = false;
})();
