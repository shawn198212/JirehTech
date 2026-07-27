(() => {
  const measurementId = document.querySelector('meta[name="ga4-measurement-id"]')?.content.trim();
  if (!measurementId || !/^G-[A-Z0-9]+$/i.test(measurementId)) return;

  const tag = document.createElement('script');
  tag.async = true;
  tag.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
  document.head.appendChild(tag);

  window.dataLayer = window.dataLayer || [];
  window.gtag = function () { dataLayer.push(arguments); };
  gtag('js', new Date());
  gtag('config', measurementId, { anonymize_ip: true });

  const send = (name, parameters = {}) => gtag('event', name, parameters);

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link) return;

    const href = link.href || '';
    const rawHref = link.getAttribute('href') || '';
    const label = (link.textContent || link.getAttribute('aria-label') || '').trim().slice(0, 100);

    if (/wa\.me|wasap\.my|whatsapp/i.test(href)) send('whatsapp_click', { link_text: label, link_url: href });
    else if (/^tel:/i.test(rawHref)) send('phone_click', { link_text: label });
    else if (/^mailto:/i.test(rawHref)) send('email_click', { link_text: label });
    else if (link.classList.contains('btn-modern') || link.classList.contains('btn-contact') || link.classList.contains('btn-primary')) send('cta_click', { link_text: label, link_url: href });
    else if (link.hostname && link.hostname !== location.hostname) send('outbound_click', { link_text: label, link_url: href });
  });

  document.addEventListener('submit', (event) => {
    send('generate_lead', { form_id: event.target.id || 'contact_form' });
  });
})();