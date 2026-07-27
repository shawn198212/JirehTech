(() => {
  const box = document.getElementById('smart-question-box');
  const form = document.getElementById('smart-question-form');
  if (!box || !form) return;

  let submitting = false;
  const setVisibility = () => box.classList.toggle('is-hidden', window.scrollY > 60);
  window.addEventListener('scroll', setVisibility, { passive: true });
  setVisibility();

  document.addEventListener('pointerdown', (event) => {
    if (!submitting && window.scrollY <= 60 && !box.contains(event.target)) box.classList.add('is-hidden');
  });

  window.addEventListener('scroll', () => {
    if (window.scrollY <= 10) box.classList.remove('is-hidden');
  }, { passive: true });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const textarea = form.querySelector('textarea');
    const button = form.querySelector('button');
    const status = form.querySelector('.smart-question-status');
    if (!textarea.value.trim() || textarea.value.trim().length < 5) {
      status.className = 'smart-question-status error';
      status.textContent = 'Please add a little more detail.';
      return;
    }

    submitting = true;
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending';
    const data = new FormData(form);
    data.set('page_url', location.href);
    data.set('referrer', document.referrer || 'Direct visit');
    data.set('timezone', Intl.DateTimeFormat().resolvedOptions().timeZone || 'Unknown');

    try {
      const response = await fetch('smart-question.php', { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Send failed');
      status.className = 'smart-question-status success';
      status.textContent = '✓ Sent. We will reply soon.';
      form.reset();
      setTimeout(() => box.classList.add('is-hidden'), 1600);
    } catch (error) {
      status.className = 'smart-question-status error';
      status.textContent = 'Unable to send. Please use WhatsApp below.';
    } finally {
      submitting = false;
      button.disabled = false;
      button.innerHTML = '<i class="fas fa-paper-plane"></i> Send';
    }
  });
})();