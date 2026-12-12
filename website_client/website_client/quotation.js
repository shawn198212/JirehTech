(() => {
  const $ = (id) => document.getElementById(id);
  const editor = $('item-editor');
  const money = (value) => `RM ${Number(value || 0).toFixed(2)}`;
  const data = $('document-data').dataset;
  const record = JSON.parse(data.record);
  const defaultItems = record.items?.map(row=>[row.description,row.quantity,row.unit_price]) || [['','1','0.00']];

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }
  function addItem(values = ['', '1', '0.00']) {
    const card = document.createElement('div');
    card.className = 'item-card';
    card.innerHTML = `<button type="button" class="item-remove" aria-label="Remove item">×</button>
      <label>Description<textarea class="item-description" rows="2">${escapeHtml(values[0])}</textarea></label>
      <div class="item-row">
        <label>Quantity<input class="item-quantity" value="${escapeHtml(values[1])}"></label>
        <label>Unit price<input class="item-price" type="number" min="0" step="0.01" value="${values[2] === 'Included' ? '' : escapeHtml(values[2])}"></label>
        
      </div>`;
    card.querySelectorAll('input,textarea').forEach(input => input.addEventListener('input', update));
    card.querySelector('.item-remove').addEventListener('click', () => { card.remove(); update(); });
    editor.appendChild(card);
    update();
  }
  function fields() {
    return [...editor.querySelectorAll('.item-card')].map(card => {
      const quantity = card.querySelector('.item-quantity').value.trim();
      const priceRaw = card.querySelector('.item-price').value;
      const quantityNumber = Number(quantity);
      const unitPrice = priceRaw === '' ? null : Number(priceRaw);
      const lineTotal = Number.isFinite(quantityNumber) && unitPrice !== null ? quantityNumber * unitPrice : 0;
      return {
        description: card.querySelector('.item-description').value.trim(),
        quantity,
        unit_price: unitPrice,
        display_amount: lineTotal.toFixed(2),
        line_total: lineTotal
      };
    });
  }
  function formatDate(dateValue) {
    if (!dateValue) return '';
    return new Intl.DateTimeFormat('en-MY', {day:'numeric',month:'long',year:'numeric',timeZone:'UTC'})
      .format(new Date(`${dateValue}T00:00:00Z`));
  }
  function text(id) { return $(id).value.trim(); }
  function update() {
    const date = text('quotation-date');
    $('preview-custom-header').textContent = text('custom-header');
    $('preview-date').textContent = formatDate(date);
    $('preview-due').textContent = text('due-date')?' · Due '+formatDate(text('due-date')):'';
    $('preview-customer').textContent = text('customer-name');
    $('preview-location').textContent = text('customer-location');
    $('preview-attention').textContent = text('attention');
    $('preview-work').textContent = text('work-completed');
    $('preview-notes').textContent = text('important-notes').replaceAll('the quotation number', $('preview-number').textContent);
    const items = fields();
    $('preview-items').innerHTML = items.map((item,index) =>
      `<tr><td>${index+1}.</td><td>${escapeHtml(item.description)}</td><td>${escapeHtml(item.quantity)}</td><td>${escapeHtml(item.display_amount)}</td></tr>`
    ).join('');
    const subtotal = items.reduce((sum,item) => sum + item.line_total, 0);
    const tax = Number($('tax').value || 0);
    const total = subtotal + tax;
    $('preview-payment').textContent = text('payment-notes')
      .replace(/^Amount Due:.*$/m, `Amount Due: ${money(total)}`);
    $('preview-subtotal').textContent = money(subtotal);
    $('preview-tax').textContent = money(tax);
    $('preview-total').textContent = money(total);
  }
  function payload() {
    return {
      type:data.type, custom_header:text("custom-header"), quotation_date:text('quotation-date'), due_date:text('due-date'),
      customer_name:text('customer-name'), customer_location:text('customer-location'),
      attention:text('attention'), items:fields(), tax:Number($('tax').value || 0),
      work_completed:text('work-completed'), payment_notes:text('payment-notes'),
      important_notes:text('important-notes'), status:$('status').value
    };
  }
  async function save() {
    const button = $('save-quotation');
    const message = $('form-message');
    button.disabled = true; message.textContent = 'Saving…';
    try {
      const response = await fetch('owner-save.php', {
        method:'POST', headers:{'X-CSRF-Token':document.querySelector('meta[name=csrf]').content,'Content-Type':'application/json'}, body:JSON.stringify(payload())
      });
      if(!response.ok) throw new Error('Save failed. Check your session or sign in again.'); const result = await response.json();
      if (!result.ok) throw new Error(result.message || 'Save failed.');
      $('preview-number').textContent = result.quotation_no;
      message.textContent = `Saved as ${result.quotation_no}`;
      message.style.color = '#86efac';
    } catch (error) {
      message.textContent = error.message;
      message.style.color = '#fca5a5';
    } finally { button.disabled = false; update(); }
  }
  document.querySelectorAll('.quotation-editor input,.quotation-editor textarea,.quotation-editor select')
    .forEach(input => input.addEventListener('input', update));
  $('add-item').addEventListener('click', () => addItem());
  $('print-quotation').addEventListener('click', () => { update(); window.print(); });
  $('save-quotation').addEventListener('click', save);
  $('new-quotation').addEventListener('click', () => window.location.assign('quotation.php?type='+data.type));
  for(const [key,value] of Object.entries(record)){
    const field=$(key.replaceAll('_','-'));
    if(field && field.matches('input,textarea,select')) field.value=value;
  }
  defaultItems.forEach(addItem);
  document.querySelector('.quotation-editor').addEventListener('input',()=>{$('preview-number').textContent='Draft';update()});
  update();
})();
