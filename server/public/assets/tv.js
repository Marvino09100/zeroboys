'use strict';

// Fragt den Server regelmäßig, was zu zeigen ist. Der Inhalt kommt fertig als HTML und nur, wenn er sich geändert hat.
const box = document.querySelector('#bild'), offline = document.querySelector('#offline');
let key = '', max = '', last = Date.now(), pos = 0;
const device = new URLSearchParams(location.search).get('geraet') || ''; // Prüfsumme des Dienstes am Raspberry Pi

const layout = (state) => {
  document.body.className = state.look;
  const idle = box.querySelector('.tv-idle, .tv-pair');
  document.documentElement.style.setProperty('--f', String(idle ? 1 : 1.2 ** state.zoom * { klein: 0.85, normal: 1, gross: 1.2 }[state.size]));
  const steps = [...box.querySelectorAll('.tv-steps li')];
  if (idle) {
    max = box.scrollTop = 0;
  } else if (steps.length) {
    max = steps.length - 1;
    steps.forEach((li, i) => li.classList.toggle('now', i === state.pos));
    const li = steps[Math.min(state.pos, max)];
    box.scrollTop = state.pos === 0 ? 0 : li.offsetTop - box.offsetTop - (box.clientHeight - li.offsetHeight) / 2;
  } else {
    const page = box.clientHeight * 0.85;
    max = Math.max(0, Math.ceil((box.scrollHeight - box.clientHeight - 4) / page));
    box.scrollTop = state.pos * page;
  }
  pos = Math.min(state.pos, max);
  document.querySelector('#lage').textContent = max > 0 ? `${steps.length ? 'Schritt' : 'Seite'} ${pos + 1} von ${max + 1}` : '';
};

const poll = async () => {
  let wait = 1500;
  try {
    const stop = new AbortController(), timer = setTimeout(() => stop.abort(), 10000);
    const res = await fetch('?' + new URLSearchParams({ p: 'tv', teil: 1, k: key, max, geraet: device }), { signal: stop.signal });
    if (!res.ok) throw new Error(res.status);
    const state = await res.json();
    clearTimeout(timer);
    if (state.version !== document.body.dataset.version) { location.reload(); return; } // Server wurde aktualisiert
    last = Date.now();
    offline.hidden = true;
    if ('html' in state) {
      box.innerHTML = state.html;
      key = state.key;
      wait = 100; // Seitenzahl gleich melden, die Fernbedienung wartet darauf
      box.querySelectorAll('img').forEach((i) => i.addEventListener('load', () => layout(state)));
      document.querySelector('#name').textContent = state.name;
    }
    layout(state);
  } catch {
    offline.hidden = false;
    // Ohne Verbindung wirkt auch eine Sperre nicht. Deshalb nach einer Minute nichts mehr zeigen.
    if (Date.now() - last > 60000) { box.replaceChildren(); key = max = ''; }
  }
  setTimeout(poll, wait);
};
document.fonts.ready.then(poll);
