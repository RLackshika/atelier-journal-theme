(() => {
 'use strict';
 document.querySelectorAll('.sgv-media-picker').forEach(box => {
  const input = box.querySelector('input'), preview = box.querySelector('.sgv-media-preview');
  const sync = () => { input.value = [...preview.children].map(el => el.dataset.imageId).join(','); };
  const item = image => {
   const row = document.createElement('div'); row.dataset.imageId = image.id;
   const img = document.createElement('img'); img.src = image.sizes?.thumbnail?.url || image.url; img.alt = image.alt || ''; row.append(img);
   for (const [label, cls, direction] of [['Earlier', 'sgv-media-move', '-1'], ['Later', 'sgv-media-move', '1'], ['Remove', 'sgv-media-delete', '']]) {
    const btn = document.createElement('button'); btn.type = 'button'; btn.textContent = label; btn.className = 'button-link ' + cls; btn.dataset.direction = direction; row.append(btn, document.createTextNode(' '));
   }
   return row;
  };
  box.querySelector('.sgv-media-select').addEventListener('click', () => {
   const multiple = box.dataset.multiple === '1';
   // Rebuild selection from the current input on every open; removed photos stay removed.
   const frame = wp.media({title: multiple ? 'Choose gallery photographs' : 'Choose cover photograph', library: {type: 'image'}, button: {text: 'Use selected photographs'}, multiple});
   frame.on('open', () => {const selection = frame.state().get('selection'); input.value.split(',').filter(Boolean).forEach(id => selection.add(wp.media.attachment(Number(id))));});
   frame.on('select', () => {const selected = frame.state().get('selection').toJSON(); preview.replaceChildren(...(multiple ? selected : selected.slice(0, 1)).map(item)); sync();});
   frame.open();
  });
  box.querySelector('.sgv-media-clear').addEventListener('click', () => {preview.replaceChildren(); sync();});
  preview.addEventListener('click', event => {
   const btn = event.target.closest('button'); if (!btn) return;
   const row = btn.closest('[data-image-id]'); if (!row) return;
   if (btn.classList.contains('sgv-media-delete')) row.remove();
   else if (btn.dataset.direction === '-1' && row.previousElementSibling) row.previousElementSibling.before(row);
   else if (btn.dataset.direction === '1' && row.nextElementSibling) row.nextElementSibling.after(row);
   sync();
  });
 });
})();
