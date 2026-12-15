(() => {
  const form = document.querySelector('#estimate');
  const result = document.querySelector('#result');
  const contact = document.querySelector('#quote-link');
  const money = new Intl.NumberFormat('en-MY', { style: 'currency', currency: 'MYR', maximumFractionDigits: 0 });

  function update() {
    let total = 0;
    const selections = [];
    for (const input of form.querySelectorAll('input[data-rate]')) {
      const quantity = Number(input.value || 0);
      if (!input.validity.valid || !Number.isInteger(quantity) || quantity < 0 || quantity > 999) {
        result.textContent = 'Enter whole numbers from 0 to 999.';
        contact.hidden = true;
        return;
      }
      total += quantity * Number(input.dataset.rate);
      if (quantity) selections.push(input.dataset.label + ': ' + quantity);
    }
    if (!total) {
      result.textContent = 'Add at least one service to see your estimate.';
      contact.hidden = true;
      return;
    }
    const estimate = money.format(total) + ' per month';
    result.textContent = estimate;
    const message = [
      'Hi Jireh-Tech, please send me a formal monthly IT support quotation.',
      ...selections,
      'Website estimate: ' + estimate,
      'Please confirm the scope and pricing.'
    ].join('\n');
    contact.href = 'https://wa.me/60177611050?text=' + encodeURIComponent(message);
    contact.hidden = false;
  }

  form.addEventListener('submit', event => event.preventDefault());
  form.addEventListener('input', update);
  update();
})();