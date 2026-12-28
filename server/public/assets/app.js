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

// Kalender: Datum springt sofort. Im Termin wandert das Ende mit dem Beginn mit.
document.querySelector('[data-jump]')?.addEventListener('change', (e) => { if (e.target.value) e.target.form.submit(); });
const from = document.querySelector('#f-start'), until = document.querySelector('#f-until');
if (from && until) {
  const min = (v) => v.split(':').reduce((h, m) => h * 60 + +m, 0);
  let length = Math.max(15, min(until.value || '09:00') - min(from.value || '08:00'));
  until.addEventListener('change', () => { if (until.value > from.value) length = min(until.value) - min(from.value); });
  from.addEventListener('change', () => {
    if (!from.value) return;
    const t = Math.min(min(from.value) + length, 1439);
    until.value = `${String(Math.floor(t / 60)).padStart(2, '0')}:${String(t % 60).padStart(2, '0')}`;
  });
}

// Kennzeichen sofort einheitlich schreiben, der Server prüft dieselbe Regel (plate_format in db.php).
document.querySelectorAll('[data-plate]').forEach((i) => i.addEventListener('change', () => {
  const v = i.value.toUpperCase().trim().replace(/\s+/g, ' '), s = '[ .:·–-]', end = `${s}*([1-9]\\d{0,3})${s}*([EH]?)$`;
  const m = v.match(new RegExp(`^([A-ZÄÖÜ]{1,3})${s}+([A-Z]{1,2})${end}`)) || v.match(new RegExp(`^([A-ZÄÖÜ]{3})([A-Z]{2})${end}`));
  i.value = m ? `${m[1]} ${m[2]} ${m[3]}${m[4]}` : v;
}));

// Hersteller und Modell: Suchfeld mit Auswahlliste. Eigene Eingaben bleiben erlaubt. carKey entspricht car_key in cars.php.
const carKey = (s) => s.toLowerCase().replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss').normalize('NFD').replace(/\+/g, 'plus').replace(/[^a-z0-9]/g, '');
const combo = (input, groups, empty) => {
  const box = document.createElement('div'), list = document.createElement('div'), button = document.createElement('button');
  box.className = 'combo'; list.className = 'options'; list.id = `${input.id}-liste`; list.hidden = true; list.setAttribute('role', 'listbox');
  list.setAttribute('aria-label', 'Vorschläge'); button.type = 'button'; button.tabIndex = -1; button.setAttribute('aria-label', 'Liste öffnen');
  input.replaceWith(box); box.append(input, button, list);
  for (const [k, v] of Object.entries({ role: 'combobox', 'aria-autocomplete': 'list', 'aria-controls': list.id, 'aria-expanded': 'false' })) input.setAttribute(k, v);
  let active = null, turn = 0; // turn: eine überholte Öffnung nicht mehr anzeigen
  const mark = (o) => {
    active?.classList.remove('active'); active?.setAttribute('aria-selected', 'false');
    active = o; input.removeAttribute('aria-activedescendant');
    if (o) { o.classList.add('active'); o.setAttribute('aria-selected', 'true'); input.setAttribute('aria-activedescendant', o.id); o.scrollIntoView({ block: 'nearest' }); }
  };
  const close = () => { turn++; mark(null); list.hidden = true; input.setAttribute('aria-expanded', 'false'); };
  const choose = (o) => { input.value = o.textContent; input.dispatchEvent(new Event('input', { bubbles: true })); close(); input.dispatchEvent(new Event('change', { bubbles: true })); };
  const open = async (all) => {
    const mine = ++turn;
    const found = await groups(), words = all ? [] : input.value.split(/\s+/).map(carKey).filter(Boolean);
    if (mine !== turn || document.activeElement !== input) return;
    const nodes = [], note = (t) => { const p = document.createElement('p'); p.textContent = t; nodes.push(p); };
    const option = (text) => {
      const o = document.createElement('div');
      o.className = 'option'; o.id = `${list.id}-${nodes.length}`; o.textContent = text; o.setAttribute('role', 'option'); o.setAttribute('aria-selected', 'false'); nodes.push(o);
    };
    if (words.length) {
      const search = (words, whole = words.join('')) => found.items.map((x) => {
        const keys = [x.name, ...x.also].map(carKey), rank = keys.includes(whole) ? 0 : keys.some((k) => k.startsWith(whole)) ? 1 : 2;
        return { x, rank, ok: words.every((w) => keys.some((k) => k.includes(w))) || keys.some((k) => k.includes(whole)) };
      }).filter((h) => h.ok).sort((a, b) => a.rank - b.rank);
      let hits = search(words);
      const nr = words.length > 1 && /^[1-9]$/.test(words.at(-1)) && ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix'][words.at(-1) - 1];
      if (!hits.length && nr) hits = search([...words.slice(0, -1), nr]); // golf 7 findet Golf VII
      hits.forEach((h) => option(h.x.name));
      if (!hits.length) note(found.items.length ? `„${input.value.trim()}“ steht nicht in der Liste und wird so übernommen.` : empty());
    } else {
      if (found.top.length) { note('Häufig bei Ihnen'); found.top.forEach(option); note('Alle'); }
      found.items.forEach((x) => option(x.name));
      if (!found.items.length) note(empty());
    }
    mark(null); list.replaceChildren(...nodes); list.hidden = false; list.scrollTop = 0; input.setAttribute('aria-expanded', 'true');
    if (all && input.value) mark([...list.querySelectorAll('.option')].find((o) => o.textContent === input.value) || null);
  };
  input.addEventListener('input', () => open(false));
  input.addEventListener('click', () => { if (list.hidden) open(true); });
  input.addEventListener('blur', close);
  button.addEventListener('mousedown', (e) => e.preventDefault());
  button.addEventListener('click', () => { if (list.hidden) { input.focus(); open(true); } else close(); });
  list.addEventListener('mousedown', (e) => e.preventDefault()); // Fokus im Feld behalten
  list.addEventListener('click', (e) => { const o = e.target.closest('.option'); if (o) choose(o); });
  input.addEventListener('keydown', async (e) => {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      if (list.hidden) await open(!input.value);
      const o = [...list.querySelectorAll('.option')], i = o.indexOf(active);
      if (o.length) mark(o[e.key === 'ArrowDown' ? (i + 1) % o.length : (i < 1 ? o.length : i) - 1]);
    } else if (e.key === 'Enter' && !list.hidden) { e.preventDefault(); if (active) choose(active); else close(); } else if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); close(); }
  });
};
const makeInput = document.querySelector('[data-cars]'), modelInput = document.querySelector('#f-model');
if (makeInput && modelInput) {
  let load;
  const cars = () => load ??= fetch(makeInput.dataset.cars).then((r) => r.json()).catch(() => { load = null; return {}; });
  const makeOf = (all, text) => { const k = carKey(text); return Object.keys(all).find((n) => [n, ...all[n].a].some((x) => carKey(x) === k)); };
  const top = JSON.parse(makeInput.dataset.top);
  combo(makeInput, async () => { const all = await cars(); return { items: Object.keys(all).map((name) => ({ name, also: all[name].a })), top }; }, () => 'Die Liste ist gerade nicht erreichbar. Tippen Sie den Hersteller ein.');
  combo(modelInput, async () => { const all = await cars(); return { items: (all[makeOf(all, makeInput.value)]?.m || []).map((name) => ({ name, also: [] })), top: [] }; },
    () => (makeInput.value.trim() ? 'Für diesen Hersteller gibt es keine Modell-Liste. Tippen Sie das Modell ein.' : 'Wählen Sie zuerst den Hersteller.'));
  // Schreibweise angleichen und ein Modell leeren, das nur zum vorher gewählten Hersteller gehört
  let before = makeInput.value;
  makeInput.addEventListener('change', async () => {
    const all = await cars(), name = makeOf(all, makeInput.value), old = makeOf(all, before);
    if (name) makeInput.value = name;
    if (old && old !== name && all[old].m.includes(modelInput.value) && !all[name]?.m.includes(modelInput.value)) modelInput.value = '';
    before = makeInput.value;
  });
}

// Text der Erinnerung kopieren
document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', () => {
  document.querySelector(b.dataset.copy).select();
  b.textContent = document.execCommand('copy') ? 'Kopiert' : 'Bitte von Hand kopieren';
}));

// Kunde und Fahrzeug im Terminformular auswählen
document.querySelectorAll('[data-pick]').forEach((box) => {
  const [customer, vehicle] = box.querySelectorAll('[type=hidden]');
  const input = box.querySelector('#pick'), picked = box.querySelector('.picked'), list = box.querySelector('.picks');
  const guest = document.querySelector('#f-guest').closest('.field');
  let timer, request;
  const choose = (c, v, text) => {
    request?.abort(); clearTimeout(timer);
    customer.value = c; vehicle.value = v;
    picked.firstElementChild.textContent = text;
    picked.hidden = !c; input.hidden = guest.hidden = !!c;
    input.value = ''; list.replaceChildren(); dirty = true;
  };
  guest.hidden = !!customer.value;
  picked.lastElementChild.addEventListener('click', () => { choose('', '', ''); input.focus(); });
  const run = async () => {
    request?.abort();
    request = new AbortController();
    if (input.value.trim().length < 2) { list.replaceChildren(); return; }
    try {
      const res = await fetch('?' + new URLSearchParams({ p: 'kundenwahl', q: input.value }), { signal: request.signal });
      const hits = await res.json();
      list.replaceChildren(...hits.map((x) => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'pick';
        const name = document.createElement('strong'), car = document.createElement('small');
        name.textContent = x.name; car.textContent = x.car;
        b.append(name, car);
        b.addEventListener('click', () => choose(x.c, x.v, x.v ? `${x.name} · ${x.car}` : x.name));
        return b;
      }));
      if (!hits.length) list.textContent = 'Kein Kunde gefunden. Tragen Sie unten Name und Telefon ein.';
    } catch (e) {
      if (e.name !== 'AbortError') list.textContent = 'Suche nicht möglich. Bitte laden Sie die Seite neu.';
    }
  };
  input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 250); });
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); list.querySelector('button')?.click(); } });
});

// Fernbedienung: Knöpfe wirken ohne Neuladen. Nachgeladen wird nur nach einer Aktion, damit die automatische Abmeldung greift.
const remote = document.querySelector('[data-remote]');
if (remote) {
  let timer, tries = 0;
  const swap = async (res) => {
    const fresh = new DOMParser().parseFromString(await (await res).text(), 'text/html');
    const box = fresh.querySelector('[data-remote]');
    if (!box) { location.reload(); return; } // z. B. inzwischen abgemeldet
    const active = document.activeElement?.value;
    remote.replaceChildren(...fresh.querySelectorAll('main > .flash'), ...box.childNodes);
    if (active) remote.querySelector(`button[value="${CSS.escape(active)}"]:not(:disabled)`)?.focus();
  };
  // Die Seitenzahl meldet der Fernseher erst kurz nach dem Anzeigen. Höchstens dreimal nachfragen.
  const refresh = async () => {
    clearTimeout(timer);
    await swap(fetch(location.href)).catch(() => {});
    if (remote.querySelector('[data-wait]') && ++tries < 3) timer = setTimeout(refresh, 2500);
  };
  const send = async (url, body) => {
    clearTimeout(timer);
    tries = 0;
    remote.setAttribute('aria-busy', 'true');
    try { await swap(fetch(url, { method: 'POST', body })); timer = setTimeout(refresh, 2500); } catch {
      const p = document.createElement('p');
      p.className = 'flash bad'; p.textContent = 'Keine Verbindung. Bitte noch einmal versuchen.';
      remote.prepend(p);
    }
    remote.removeAttribute('aria-busy');
  };
  remote.addEventListener('submit', (e) => {
    e.preventDefault();
    if (remote.hasAttribute('aria-busy')) return;
    const body = new FormData(e.target);
    if (e.submitter?.name) body.set(e.submitter.name, e.submitter.value);
    send(e.target.action, body);
  });
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
  timer = setTimeout(refresh, 2500);
  remote.sendForm = send;
}

// Foto im Gerät verkleinern. Dabei fallen auch Ort und Aufnahmedaten weg.
document.querySelectorAll('[data-photo]').forEach((photo) => {
  const file = photo.querySelector('[type=file]'), note = photo.querySelector('.error');
  file.addEventListener('change', async () => {
    if (!file.files[0]) return;
    note.hidden = true;
    let body;
    try {
      const img = await createImageBitmap(file.files[0]);
      const f = Math.min(1, 1920 / Math.max(img.width, img.height)), c = document.createElement('canvas');
      c.width = Math.round(img.width * f); c.height = Math.round(img.height * f);
      const x = c.getContext('2d');
      x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); // durchsichtige Bilder, z. B. Logos
      x.drawImage(img, 0, 0, c.width, c.height);
      body = new FormData(photo);
      body.set('foto', await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.85)), 'foto.jpg');
    } catch { note.textContent = 'Dieses Bild lässt sich nicht öffnen. Bitte ein anderes Foto wählen.'; note.hidden = false; }
    file.value = '';
    if (!body) return;
    if (remote) {
      await remote.sendForm(photo.action, body);
      scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }
    // redirect: 'manual', damit die Rückmeldung erst auf der neu geladenen Seite erscheint
    try { await fetch(photo.action, { method: 'POST', body, redirect: 'manual' }); location.reload(); } catch { note.textContent = 'Keine Verbindung. Bitte noch einmal versuchen.'; note.hidden = false; }
  });
});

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
