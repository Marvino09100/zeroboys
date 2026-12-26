(() => {
  const KEY = 'zb_done', SYNCED = 'zb_synced';
  const user = document.body.hasAttribute('data-user');
  let store = null;
  try { store = window.localStorage; store.getItem(KEY); } catch { store = null; } // z. B. gesperrt im Privatmodus

  let done = new Set();
  const load = () => {
    try { done = new Set(JSON.parse(store?.getItem(KEY) || '[]').filter(Number.isInteger)); } catch { done = new Set(); }
  };
  const save = () => { try { store?.setItem(KEY, JSON.stringify([...done])); } catch { /* voll oder gesperrt */ } };

  const filter = document.getElementById('filter');
  const openOnly = document.getElementById('open');

  function applyFilter() {
    if (!filter) return;
    const q = filter.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.list .item').forEach((li) => {
      const hide = (q && !li.textContent.toLowerCase().includes(q)) || (openOnly.checked && done.has(+li.dataset.id));
      li.hidden = hide;
      if (!hide) shown++;
    });
    document.getElementById('none').hidden = shown > 0;
  }

  function paint() {
    document.querySelectorAll('[data-tick]').forEach((box) => {
      box.checked = done.has(+box.dataset.tick);
      box.closest('.item').classList.toggle('done', box.checked);
    });
    document.querySelectorAll('.prog').forEach((el) => {
      const ids = el.dataset.ids.split(',').filter(Boolean);
      const n = ids.filter((i) => done.has(+i)).length;
      const bar = el.querySelector('progress');
      if (bar) bar.value = n;
      if (n || bar) el.querySelector('span').textContent = el.dataset.text.replace('{done}', n).replace('{total}', ids.length);
      el.classList.toggle('full', ids.length > 0 && n === ids.length);
    });
  }

  async function send(ids, isDone) {
    const r = await fetch('/api/progress', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ids, done: isDone }), keepalive: true,
    });
    if (!r.ok) throw new Error(r.status);
    return r.json();
  }

  document.addEventListener('change', async (ev) => {
    const box = ev.target.closest('[data-tick]');
    if (!box) return;
    const id = +box.dataset.tick;
    load(); // Änderungen aus anderen Tabs nicht überschreiben
    box.checked ? done.add(id) : done.delete(id);
    save();
    paint();
    if (user) {
      // Bei Verbindungsfehler beim nächsten Seitenaufruf erneut zusammenführen
      try { await send([id], done.has(id)); } catch { try { store?.removeItem(SYNCED); } catch { /* egal */ } }
    }
  });

  document.addEventListener('submit', (ev) => {
    const msg = ev.target.dataset.confirm;
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  load();
  paint();
  if (filter) {
    filter.closest('.filter').hidden = false;
    filter.addEventListener('input', applyFilter);
    openOnly.addEventListener('change', applyFilter);
  }
  window.addEventListener('storage', (ev) => { if (ev.key === KEY) { load(); paint(); } });

  if (user) {
    (async () => {
      try {
        const first = !store?.getItem(SYNCED);
        const res = first && done.size ? await send([...done], true) : await (await fetch('/api/progress')).json();
        if (!Array.isArray(res.ids)) return;
        done = new Set(res.ids);
        save();
        store?.setItem(SYNCED, '1');
        paint();
      } catch { /* offline: lokaler Stand bleibt */ }
    })();
  }
})();
