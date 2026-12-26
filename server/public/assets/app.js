'use strict';

// Live-Suche: ersetzt nur die Trefferliste.
document.querySelectorAll('form[data-live]').forEach((form) => {
  const target = document.querySelector(form.dataset.live);
  let timer, request;
  const run = async () => {
    request?.abort();
    request = new AbortController();
    const url = '?' + new URLSearchParams(new FormData(form));
    try {
      const res = await fetch(url, { signal: request.signal });
      const html = new DOMParser().parseFromString(await res.text(), 'text/html');
      const fresh = html.querySelector(form.dataset.live);
      if (!fresh) { location.href = url; return; } // z. B. inzwischen abgemeldet
      target.replaceChildren(...fresh.childNodes);
      history.replaceState(null, '', url);
    } catch (e) {
      if (e.name !== 'AbortError') form.submit();
    }
  };
  form.elements.q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 250); });
  form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(timer); run(); });
});

// Vor dem Verlust ungespeicherter Eingaben warnen.
let dirty = false;
document.querySelectorAll('form[data-guard]').forEach((form) => {
  dirty = 'dirty' in form.dataset;
  form.addEventListener('input', () => { dirty = true; });
});
document.querySelectorAll('[data-discard]').forEach((a) => a.addEventListener('click', () => { dirty = false; }));
window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

// Doppeltes Absenden verhindern. Erst nach dem Absenden sperren, sonst fehlt der Wert des Knopfs.
document.addEventListener('submit', (e) => {
  if (e.defaultPrevented || e.target.method !== 'post') return;
  dirty = false;
  if ('download' in e.target.dataset) return;
  if (e.target.dataset.sent) { e.preventDefault(); return; }
  e.target.dataset.sent = '1';
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((f) => delete f.dataset.sent));

document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
document.querySelector('[aria-invalid]')?.focus();

// Suchfeld nur am PC vorwählen. Am Handy würde sonst sofort die Tastatur aufgehen.
if (matchMedia('(pointer: fine)').matches) document.querySelector('[data-focus]')?.focus();

// Kontomenü beim Tippen daneben schließen.
const account = document.querySelector('.account');
document.addEventListener('click', (e) => { if (account?.open && !account.contains(e.target)) account.open = false; });
