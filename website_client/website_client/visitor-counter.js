(() => {
  const renderCount = (count) => {
    document.querySelectorAll('.footer-bottom').forEach((footer) => {
      if (footer.querySelector('.visitor-count-badge')) return;
      const badge = document.createElement('div');
      badge.className = 'visitor-count-badge';
      badge.setAttribute('aria-label', `${count.toLocaleString()} site visitors`);
      badge.innerHTML = `<i class="fas fa-eye" aria-hidden="true"></i><span>Visitors</span><strong>${count.toLocaleString()}</strong>`;
      footer.insertBefore(badge, footer.lastElementChild);
    });
  };

  fetch('visitor-count.php', {
    method: 'GET',
    credentials: 'same-origin',
    cache: 'no-store',
    headers: { Accept: 'application/json' }
  })
    .then((response) => {
      if (!response.ok) throw new Error('Counter request failed');
      return response.json();
    })
    .then((data) => {
      if (Number.isInteger(data.count) && data.count >= 0) renderCount(data.count);
    })
    .catch(() => {
      // Hidden gracefully on static/local servers where PHP is not available.
    });
})();