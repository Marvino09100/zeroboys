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

// Passkeys
const toBytes = (s) => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
const toText = (b) => btoa(String.fromCharCode(...new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const passkeyCall = async (csrf, data) => {
  const res = await fetch('?p=passkey', { method: 'POST', body: new URLSearchParams({ csrf, ...data }) });
  const json = await res.json().catch(() => ({ error: 'Bitte laden Sie die Seite neu und versuchen Sie es noch einmal.' }));
  if (json.error) throw new Error(json.error);
  return json;
};
document.querySelectorAll('[data-passkey]').forEach((button) => {
  if (!window.PublicKeyCredential) {
    button.disabled = true;
    document.querySelector('[data-passkey-missing]')?.removeAttribute('hidden');
    return;
  }
  button.hidden = false;
  button.addEventListener('click', async () => {
    const box = document.querySelector('[data-passkey-error]');
    const { csrf, passkey } = button.dataset;
    box.hidden = true;
    button.disabled = true;
    try {
      const { publicKey: o } = await passkeyCall(csrf, { schritt: passkey === 'create' ? 'neu' : 'frage' });
      o.challenge = toBytes(o.challenge);
      let data;
      if (passkey === 'create') {
        o.user.id = toBytes(o.user.id);
        o.excludeCredentials.forEach((c) => { c.id = toBytes(c.id); });
        const { response: r } = await navigator.credentials.create({ publicKey: o });
        data = { schritt: 'speichern', name: document.querySelector('[data-passkey-name]').value, client: toText(r.clientDataJSON), auth: toText(r.getAuthenticatorData()), key: toText(r.getPublicKey()) };
      } else {
        o.allowCredentials.forEach((c) => { c.id = toBytes(c.id); });
        const { rawId, response: r } = await navigator.credentials.get({ publicKey: o });
        data = { schritt: 'antwort', id: toText(rawId), client: toText(r.clientDataJSON), auth: toText(r.authenticatorData), sig: toText(r.signature) };
      }
      location.href = (await passkeyCall(csrf, data)).url;
    } catch (e) {
      box.textContent = e.name === 'InvalidStateError' ? 'Auf diesem Gerät ist bereits ein Passkey eingerichtet.'
        : e.name === 'NotAllowedError' ? 'Der Vorgang wurde abgebrochen oder es gibt hier keinen passenden Passkey.'
          : e instanceof DOMException ? 'Passkeys funktionieren auf diesem Gerät nicht. Nutzen Sie die Authenticator-App.' : e.message;
      box.hidden = false;
      button.disabled = false;
    }
  });
});
