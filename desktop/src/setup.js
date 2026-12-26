'use strict';
const byId = (id) => document.getElementById(id);
const query = new URLSearchParams(location.search);
const show = (text) => { byId('message').textContent = text; byId('message').hidden = !text; };
byId('url').value = query.get('url') || '';
show(query.get('message') || '');
byId('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  byId('go').disabled = true;
  byId('go').textContent = 'Verbinde …';
  const error = await window.wis.connect(byId('url').value);
  show(error || '');
  byId('go').disabled = false;
  byId('go').textContent = 'Verbinden';
});
