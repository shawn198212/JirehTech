(() => {
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (!link) return;
    const href = link.getAttribute('href');
    const name = /^https:\/\/(wa\.me|wasap\.my)\//.test(href) ? 'whatsapp_click'
      : href.startsWith('mailto:') ? 'email_click'
      : href.startsWith('tel:') ? 'phone_click'
      : link.hasAttribute('data-quote-calculator') ? 'quote_calculator_click' : null;
    if (!name) return;
    const info = { page_path: location.pathname, link_label: link.getAttribute('aria-label') || link.textContent.trim().slice(0, 70) };
    if (typeof window.gtag === 'function') window.gtag('event', name, info);
    else (window.dataLayer = window.dataLayer || []).push({ event: name, ...info });
  });
})();