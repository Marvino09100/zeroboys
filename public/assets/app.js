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
      const bar = el.querySelector('.track');
      bar?.style.setProperty('--p', ids.length ? (n / ids.length) * 100 : 0);
      if (n || bar) el.querySelector(':scope > span').textContent = el.dataset.text.replace('{done}', n).replace('{total}', ids.length);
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
    if (box.checked) burst(box, document.querySelector('div.prog.full') ? 60 : 14);
    if (user) {
      // Bei Verbindungsfehler beim nächsten Seitenaufruf erneut zusammenführen
      try { await send([id], done.has(id)); } catch { try { store?.removeItem(SYNCED); } catch { /* egal */ } }
    }
  });

  // ---- Bewegung
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const root = document.documentElement;
  const calm = () => reduced.matches || root.classList.contains('still');

  function burst(from, count) {
    if (calm()) return;
    const r = from.getBoundingClientRect();
    const colors = ['#ff5fa2', '#ffb35c', '#7fe3c0', '#a98bff', '#fff3ea'];
    for (let i = 0; i < count; i++) {
      const p = document.createElement('i');
      const size = 5 + Math.random() * 7;
      Object.assign(p.style, {
        position: 'fixed', left: `${r.left + r.width / 2}px`, top: `${r.top + r.height / 2}px`, width: `${size}px`, height: `${size}px`,
        background: colors[i % colors.length], borderRadius: i % 2 ? '50%' : '2px', pointerEvents: 'none', zIndex: 30,
      });
      document.body.append(p);
      const a = Math.random() * Math.PI * 2;
      const d = (count > 20 ? 160 : 55) * (0.5 + Math.random());
      p.animate([
        { transform: 'translate(-50%,-50%) scale(1)', opacity: 1 },
        { transform: `translate(${Math.cos(a) * d}px, ${Math.sin(a) * d}px) rotate(${Math.random() * 360}deg)`, opacity: 1, offset: 0.6 },
        { transform: `translate(${Math.cos(a) * d * 1.1}px, ${Math.sin(a) * d + 60}px) scale(.3)`, opacity: 0 },
      ], { duration: count > 20 ? 1400 : 750, easing: 'cubic-bezier(.15,.8,.4,1)' }).onfinish = () => p.remove();
    }
  }

  // Tastenfolge im Takt aufleuchten lassen
  document.querySelectorAll('.play').forEach((btn) => {
    btn.hidden = false;
    const keys = [...btn.closest('.padrow').querySelectorAll('.pad li')];
    let timer = 0;
    btn.addEventListener('click', () => {
      clearInterval(timer);
      let i = 0;
      const step = () => {
        keys.forEach((k, n) => k.classList.toggle('on', n === i && !(i > keys.length)));
        if (i++ >= keys.length) clearInterval(timer);
      };
      step();
      timer = setInterval(step, 420);
    });
  });

  // Startszene: Tiefe mit dem Zeiger. Das Scrollen macht style.css, nur ältere Browser brauchen hier Hilfe
  const hero = document.querySelector('.hero');
  const canHover = window.matchMedia('(hover: hover)').matches;
  if (hero && !reduced.matches) {
    if (canHover) {
      const layers = [...hero.querySelectorAll('[data-x]')].map((el) => [el, Number(el.dataset.x) * 16]);
      let target = 0, x = 0, frame = 0;
      const draw = () => {
        x += (target - x) * 0.08;
        for (const [el, depth] of layers) el.style.transform = `translate3d(${(x * depth).toFixed(2)}px,0,0)`;
        frame = Math.abs(target - x) > 0.004 ? requestAnimationFrame(draw) : 0;
      };
      hero.addEventListener('pointermove', (ev) => {
        if (calm()) return;
        target = (ev.clientX / window.innerWidth) * 2 - 1;
        frame ||= requestAnimationFrame(draw);
      }, { passive: true });
    }
    if (!CSS.supports('animation-timeline: scroll()')) {
      let frame = 0;
      const height = hero.offsetHeight;
      window.addEventListener('scroll', () => {
        if (window.scrollY > height * 1.1) return;
        frame ||= requestAnimationFrame(() => { frame = 0; hero.style.setProperty('--s', Math.min(1, window.scrollY / height).toFixed(3)); });
      }, { passive: true });
    }
  }

  document.querySelectorAll('.poster').forEach((el) => {
    // Nur das angeklickte Motiv wandert auf die nächste Seite, sonst müsste der Browser alle sieben abfotografieren
    el.addEventListener('click', () => {
      document.querySelectorAll('.poster .motif').forEach((m) => { m.style.viewTransitionName = el.contains(m) ? 'motif' : 'none'; });
    });
    if (!canHover) return;
    let box = null;
    el.addEventListener('pointerenter', () => { box = el.getBoundingClientRect(); });
    el.addEventListener('pointermove', (ev) => {
      if (calm() || !box) return;
      const tx = ((ev.clientX - box.left) / box.width) * 2 - 1;
      const ty = ((ev.clientY - box.top) / box.height) * 2 - 1;
      el.style.transform = `perspective(60rem) rotateX(${(ty * -5).toFixed(2)}deg) rotateY(${(tx * 5).toFixed(2)}deg)`;
    }, { passive: true });
    el.addEventListener('pointerleave', () => { el.style.transform = ''; });
  });

  // Was nicht im Bild ist, muss nicht laufen
  const seen = new IntersectionObserver((list) => list.forEach((en) => en.target.classList.toggle('still', !en.isIntersecting)));
  document.querySelectorAll('.scene, .motif').forEach((el) => seen.observe(el));

  const motion = document.getElementById('motion');
  if (motion && !reduced.matches) {
    const show = () => { motion.textContent = root.classList.contains('still') ? motion.dataset.off : motion.dataset.on; };
    try { root.classList.toggle('still', store?.getItem('zb_still') === '1'); } catch { /* egal */ }
    motion.hidden = false;
    motion.addEventListener('click', () => {
      const off = root.classList.toggle('still');
      try { store?.setItem('zb_still', off ? '1' : ''); } catch { /* egal */ }
      show();
    });
    show();
  }

  document.querySelector('.cats [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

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
