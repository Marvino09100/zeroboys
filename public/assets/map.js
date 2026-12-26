// Karte von Leonida: selbst gezeichnet, auf Canvas. Einheiten: Rasterfelder, x 0 bis 9, y 0 bis 13 (siehe seed/places.php).
(() => {
  const box = document.querySelector('[data-map]');
  if (!box) return;
  const data = JSON.parse(document.getElementById('mapdata').textContent);
  const T = data.t || {};
  const pick = box.dataset.map === 'pick';
  const stage = box.querySelector('[data-stage]');
  const canvas = stage.querySelector('canvas');
  const layer = stage.querySelector('.pins');
  const ctx = canvas.getContext('2d', { alpha: false });
  const U = 100, V = 96, W = 9 * U, H = 13 * V;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const calm = () => reduced.matches || document.documentElement.classList.contains('still');

  // ---- Land. Grobe Umrisse, die Küste wird beim Laden mit festem Zufall aufgeraut.
  let seed = 7;
  const rnd = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
  const rough = (pts, times, amount, closed = true) => {
    for (; times > 0; times--) {
      const out = [];
      pts.forEach((a, i) => {
        out.push(a);
        const b = pts[i + 1] || (closed ? pts[0] : null);
        if (!b) return;
        const dx = b[0] - a[0], dy = b[1] - a[1], o = (rnd() - 0.5) * amount;
        out.push([(a[0] + b[0]) / 2 - dy * o, (a[1] + b[1]) / 2 + dx * o]);
      });
      pts = out;
    }
    return pts;
  };
  const trace = (pts, path = new Path2D(), closed = true) => {
    pts.forEach(([x, y], i) => (i ? path.lineTo(x * U, y * V) : path.moveTo(x * U, y * V)));
    if (closed) path.closePath();
    return path;
  };
  const curve = (pts) => {
    const p = new Path2D();
    const c = pts.map(([x, y]) => [x * U, y * V]);
    p.moveTo(...c[0]);
    for (let i = 1; i < c.length - 1; i++) p.quadraticCurveTo(...c[i], (c[i][0] + c[i + 1][0]) / 2, (c[i][1] + c[i + 1][1]) / 2);
    p.lineTo(...c[c.length - 1]);
    return p;
  };
  const blob = (x, y, rx, ry, turn = 0) => {
    const n = 12, pts = [];
    for (let i = 0; i < n; i++) {
      const a = (i / n) * Math.PI * 2, r = 0.85 + rnd() * 0.3;
      const px = Math.cos(a) * rx * r, py = Math.sin(a) * ry * r;
      pts.push([x + px * Math.cos(turn) - py * Math.sin(turn), y + px * Math.sin(turn) + py * Math.cos(turn)]);
    }
    return rough(pts, 2, 0.3);
  };

  const land = trace(rough([[3.95, 1.7], [4.1, 1.35], [4.45, 1.17], [4.8, 1.25], [5, 1.5], [5.02, 1.85], [5.2, 1.98], [5.55, 1.95], [6, 1.95], [6.35, 2.1], [6.58, 2.35],
    [6.68, 2.6], [6.8, 2.85], [6.9, 3.2], [6.95, 3.6], [7, 4], [7.15, 4.25], [7.42, 4.4], [7.42, 4.75], [7.2, 4.98], [7, 5.1], [6.96, 5.5], [7, 5.9], [6.97, 6.2], [7, 6.5],
    [6.95, 6.78], [6.75, 6.95], [6.85, 7.15], [6.92, 7.5], [6.88, 7.85], [6.98, 8.1], [7, 8.4], [6.75, 8.52], [6.55, 8.72], [6.25, 8.85], [6, 8.95], [5.92, 9.2], [5.75, 9.4],
    [5.45, 9.38], [5.25, 9.35], [5.12, 9.6], [5.1, 9.95], [4.9, 10.1], [4.65, 10.05], [4.5, 9.85], [4.45, 9.68], [4.15, 9.72], [3.85, 9.65], [3.55, 9.5], [3.42, 9.2], [3.42, 8.98],
    [3.6, 8.85], [3.45, 8.72], [3.38, 8.5], [3.2, 8.3], [3.12, 8], [3.05, 7.7], [3.1, 7.4], [2.9, 7.15], [2.6, 7.05], [2.4, 6.85], [2.35, 6.5], [2.42, 6.2], [2.3, 5.95], [2.08, 5.7],
    [2.12, 5.45], [2.35, 5.25], [2.42, 5], [2.35, 4.72], [2.4, 4.4], [2.6, 4.2], [2.88, 4.05], [2.98, 3.75], [3.05, 3.45], [3.1, 3.1], [3.2, 2.85], [3.12, 2.6], [3.2, 2.35], [3.4, 2.15],
    [3.65, 2.05], [3.85, 1.95]], 4, 0.42));
  const isles = [[2.6, 3.55, .24, .17], [3.35, 1.3, .13, .07], [3.55, 1.42, .08, .05], [3.2, 1.45, .06, .04], [4.7, .8, .14, .08], [4.95, .95, .09, .05], [4.5, .72, .06, .05], [5.8, 1.5, .27, .12],
    [5.65, 1.02, .1, .05], [5.92, 1.1, .13, .06], [2.2, 3.15, .09, .05], [2.08, 3.32, .06, .06], [2.3, 3.35, .07, .04], [7.5, 3.5, .17, .24], [1.5, 5.12, .12, .03], [1.62, 5.24, .1, .025], [1.35, 5.22, .07, .02],
    [1.3, 5.72, .1, .07], [1.18, 5.88, .06, .05], [1.45, 5.88, .07, .05], [7.86, 6.3, .17, .78], [7.35, 5.15, .13, .09], [7.3, 5.45, .11, .07], [7.52, 5.64, .1, .06], [7.3, 5.85, .13, .08],
    [7.08, 6.08, .05, .03], [7.17, 6.14, .05, .03], [7.37, 6.24, .1, .05], [7.4, 6.5, .13, .07], [7.24, 6.7, .1, .055], [7.02, 6.93, .06, .04], [7.18, 6.92, .05, .035], [7.4, 6.93, .12, .07],
    [7.3, 7.25, .2, .08], [1.75, 7.5, .16, .12], [8.4, 7.3, .15, .19], [2.5, 8.4, .13, .09], [6.8, 8.75, .12, .06, -.4], [7.3, 8.6, .11, .16], [6.5, 9.45, .17, .09, -.4], [5.88, 9.74, .08, .04], [6.02, 9.82, .08, .05],
    [5.85, 9.92, .06, .03], [5.3, 10.72, .42, .17, -.35], [4.75, 11.12, .15, .07, -.2], [4.3, 11.25, .15, .07, -.1], [3.78, 11.32, .13, .06], [3.5, 11.27, .12, .06], [2.98, 11.2, .2, .08],
    [2.52, 11.45, .22, .13, -.3], [1.6, 10.42, .13, .07], [1.42, 10.58, .08, .05], [1.8, 10.6, .09, .05]];
  isles.forEach((i) => trace(blob(...i), land));

  const lakes = new Path2D();
  [[5.6, 2.55, .24, .13, .3], [5.6, 4.5, .3, .27], [2.88, 6.3, .09, .06], [4.5, 7.4, .14, .08], [4.85, 9.83, .13, .08, .4], [4.92, 9.1, .16, .06], [4.05, 8, .1, .04], [4.35, 8.15, .08, .03], [3.8, 8.35, .09, .03]]
    .forEach((l) => trace(blob(...l), lakes));
  const wild = (pts) => curve(rough(pts, 3, 0.5, false));
  const rivers = [[[5.42, 2.5], [5.2, 2.25], [5.02, 1.85]], [[4.6, 5.7], [4, 5.25], [3.2, 5.02], [2.4, 5.1]], [[4.1, 6.2], [3.4, 6.4], [2.38, 6.2]], [[4.4, 7.4], [3.6, 7.7], [3.05, 7.72]],
    [[4.85, 9.12], [4.4, 9.4], [4.45, 9.7]], [[5.55, 4.75], [5.2, 5.6], [4.6, 5.7]], [[4.6, 7.45], [4.3, 8.1], [3.8, 8.4], [3.38, 8.5]], [[4.35, 8.15], [4.7, 8.7], [4.9, 9.1]]].map(wild);
  // Straßen verbinden die Orte, ihr genauer Verlauf ist nicht nachgebildet
  const major = [[[4.5, 1.35], [4.65, 2.2], [4.9, 3.2], [5, 4.35], [5.2, 5.2], [5.9, 5.9], [6.5, 6.3], [6.3, 7.1], [5.95, 7.8], [5.5, 8.8], [5.62, 9.3], [5.5, 10.2], [5.3, 10.7], [4.75, 11.12], [4.3, 11.25], [3.65, 11.3], [2.98, 11.2], [2.55, 11.4]],
    [[2.6, 4.55], [3.3, 5.3], [4.4, 6], [5.4, 6.3], [6.5, 6.3], [7.38, 6.24], [7.82, 6.2]], [[6.35, 2.62], [6.6, 3.5], [6.5, 4.4], [6.55, 5.35], [6.7, 6.1], [6.8, 6.7], [6.5, 7.5], [6.4, 8.4]]].map(curve);
  const minor = [[[3.65, 2.5], [4.6, 2.25], [5.2, 2.8], [6.35, 2.62]], [[3.65, 2.5], [3.5, 3.4], [3.5, 4.2], [2.6, 4.55]], [[2.6, 3.55], [3.1, 3.7], [3.55, 3.9]], [[2.6, 4.55], [3.6, 4.7], [5, 4.4], [5.2, 4], [6.5, 4.4], [7.25, 4.6]],
    [[2.65, 6.8], [2.9, 6], [3.3, 5.3]], [[2.65, 6.8], [3.6, 7.2], [4.8, 6.7], [5.8, 6.7], [6.5, 6.6]], [[3.4, 7.2], [3.5, 8.1], [3.8, 8.7], [3.8, 9.4], [4.6, 9.3], [5, 8.85], [5.5, 8.8]], [[7.82, 5.65], [7.9, 6.3], [7.85, 6.95]],
    [[6.97, 5.8], [7.3, 5.85], [7.8, 5.8]], [[6.85, 6.7], [7.24, 6.7], [7.4, 6.93], [7.85, 6.85]], [[6.85, 7.2], [7.3, 7.25]], [[6.85, 8.3], [6.8, 8.75]], [[5.6, 7.4], [6.4, 7.4]], [[6.9, 5.2], [7.3, 5.15], [7.3, 5.45], [7.52, 5.64], [7.8, 5.7]]].map(curve);

  const city = trace(rough([[5.35, 6.1], [6.1, 5.6], [7.05, 5.6], [7.05, 7], [6.98, 8.55], [6.2, 8.8], [5.6, 8.4], [5.2, 7.9], [5.2, 7]], 2, 0.25));
  [[2.65, 4.52, .3, .28], [5.02, 4.42, .28, .17], [6.5, 5.3, .32, .2], [6.5, 4.5, .26, .18], [6.35, 2.62, .24, .15], [5.5, 8.85, .25, .14], [3.32, 5.3, .22, .13], [2.65, 6.75, .22, .15], [3.8, 9.4, .18, .1], [4.5, 1.38, .16, .1], [3.65, 2.5, .14, .1]]
    .forEach((t) => trace(blob(...t), city));
  const streets = new Path2D();
  for (let i = 200; i < 800; i += 9) { streets.moveTo(i, 100); streets.lineTo(i + 40, 960); }
  for (let i = 100; i < 960; i += 8) { streets.moveTo(200, i + 14); streets.lineTo(800, i - 14); }
  // Bäume im Norden, Schilf in den Grassrivers
  const trees = new Path2D(), reeds = new Path2D();
  for (let i = 0; i < 520; i++) {
    const x = 310 + rnd() * 370, y = 125 + rnd() * 250, r = 1.6 + rnd() * 1.8;
    trees.moveTo(x, y - r * 2); trees.lineTo(x + r, y + r); trees.lineTo(x - r, y + r); trees.closePath();
  }
  for (let i = 0; i < 420; i++) {
    const x = 310 + rnd() * 200, y = 600 + rnd() * 370, w = 3 + rnd() * 5;
    reeds.moveTo(x, y); reeds.lineTo(x + w, y); reeds.moveTo(x + w / 2, y); reeds.lineTo(x + w / 2, y - 3);
  }

  const glow = (x, y, r, color) => {
    const g = ctx.createRadialGradient(x * U, y * V, 0, x * U, y * V, r * U);
    g.addColorStop(0, color);
    g.addColorStop(1, color.replace(/[\d.]+\)$/, '0)'));
    return g;
  };
  const tints = [glow(4.7, 2.4, 2.3, 'rgba(38,126,120,.8)'), glow(4.2, 8.2, 1.9, 'rgba(24,120,128,.8)'), glow(4.6, 6.3, 1.4, 'rgba(24,120,128,.5)'),
    glow(5, 4.5, 1.5, 'rgba(214,120,120,.42)'), glow(2.6, 4.9, 1.2, 'rgba(228,110,140,.4)'), glow(7, 6.6, 1.9, 'rgba(255,95,162,.42)'), glow(5, 11, 3, 'rgba(255,170,110,.35)')];

  const SHEET = 1.6; // Bildpunkte je Weltpunkt im vorgezeichneten Bild
  /** Alles außer den Namen, in Weltkoordinaten. detail: Bildpunkte je Weltpunkt */
  function drawWorld(c, detail) {
    c.lineJoin = c.lineCap = 'round';
    for (const [w, col] of [[46, 'rgba(58,128,214,.22)'], [26, 'rgba(66,160,220,.28)'], [12, 'rgba(110,214,224,.4)']]) { c.lineWidth = w; c.strokeStyle = col; c.stroke(land); }
    c.fillStyle = '#45338c';
    c.fill(land);
    c.save();
    c.clip(land);
    for (const t of tints) { c.fillStyle = t; c.fillRect(0, 0, W, H); }
    c.fillStyle = 'rgba(16,72,84,.75)';
    c.fill(trees);
    c.strokeStyle = 'rgba(150,235,205,.32)';
    c.lineWidth = 0.7;
    c.stroke(reeds);
    c.fillStyle = 'rgba(255,190,220,.17)';
    c.fill(city);
    c.save();
    c.clip(city);
    c.strokeStyle = 'rgba(255,214,235,.24)';
    c.lineWidth = Math.min(0.8, 0.9 / detail);
    c.stroke(streets);
    c.restore();
    c.strokeStyle = '#3c8fd0';
    c.lineWidth = 3;
    rivers.forEach((r) => c.stroke(r));
    c.restore();
    c.fillStyle = '#2f7fc4';
    c.fill(lakes);
    c.strokeStyle = '#ffd3a0';
    c.lineWidth = Math.max(1.3, 1.6 / detail);
    c.stroke(land);
    for (const [set, w, col] of [[minor, 4, 'rgba(24,14,62,.7)'], [major, 6.500, 'rgba(24,14,62,.8)'], [minor, 1.700, '#d8b7ec'], [major, 3.300, '#ff9bbd']]) {
      c.lineWidth = w / Math.max(1, detail / SHEET) ** 0.6; c.strokeStyle = col;
      set.forEach((r) => c.stroke(r));
    }
  }

  // Vorgezeichnetes Bild für schnelles Schieben; nach dem Loslassen wird scharf nachgezeichnet
  const sheet = document.createElement('canvas');
  sheet.width = W * SHEET; sheet.height = H * SHEET;
  const paintSheet = () => {
    const c = sheet.getContext('2d');
    c.setTransform(SHEET, 0, 0, SHEET, 0, 0);
    drawWorld(c, SHEET);
  };
  paintSheet();

  // ---- Ansicht: Mitte in Weltpunkten, k = Bildpunkte je Weltpunkt
  let w = 0, h = 0, dpr = 1, kMin = 0.5;
  const K_MAX = 9;
  const view = { x: W / 2, y: H / 2, k: 0 };
  let inset = 0; // oben von Menü und Filtern verdeckt
  const toWorld = (px, py) => [view.x + (px - w / 2) / view.k, view.y + (py - h / 2) / view.k];
  const clamp = () => {
    view.k = Math.min(K_MAX, Math.max(kMin, view.k));
    view.x = Math.min(W - 60, Math.max(60, view.x));
    view.y = Math.min(H - 60, Math.max(60, view.y));
  };

  const STYLE = { // Schriftgrad, Farbe, ab welchem Zoom (Bildpunkte je Rasterfeld), bis zu welchem
    city: ['800 19px Anybody', '#fff', 0, 9999], town: ['700 14px Figtree', '#fff3ea', 0, 9999], park: ['700 13px Figtree', '#a9f0d2', 75, 9999],
    sea: ['italic 500 16px Figtree', '#9cc9ff', 0, 9999], county: ['700 12px Figtree', '#c9b5f2', 85, 330], area: ['600 12px Figtree', '#d8c7f7', 120, 9999],
    water: ['italic 500 12px Figtree', '#a8d8ff', 120, 9999], island: ['600 12px Figtree', '#ffe0bd', 150, 9999], district: ['700 12.5px Figtree', '#ffd0e2', 190, 9999], landmark: ['500 12px Figtree', '#efe4ff', 200, 9999],
  };
  const order = Object.keys(STYLE);
  const labels = data.places.map(([name, x, y, kind]) => ({ text: kind === 'county' ? name.toUpperCase() : name, x: x * U, y: y * V, kind, width: 0 }))
    .sort((a, b) => order.indexOf(a.kind) - order.indexOf(b.kind));
  const measure = () => labels.forEach((l) => { ctx.font = STYLE[l.kind][0]; l.width = ctx.measureText(l.text).width; });

  let sharp = null; // zuletzt scharf gezeichneter Ausschnitt
  function drawSharp() {
    sharp ??= document.createElement('canvas');
    if (sharp.width !== canvas.width || sharp.height !== canvas.height) { sharp.width = canvas.width; sharp.height = canvas.height; }
    const c = sharp.getContext('2d');
    c.setTransform(1, 0, 0, 1, 0, 0);
    c.clearRect(0, 0, sharp.width, sharp.height);
    const s = view.k * dpr;
    c.setTransform(s, 0, 0, s, canvas.width / 2 - view.x * s, canvas.height / 2 - view.y * s);
    drawWorld(c, view.k);
    sharp.at = { ...view };
  }

  function draw() {
    const s = view.k * dpr;
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    const g = ctx.createLinearGradient(0, 0, 0, canvas.height);
    g.addColorStop(0, '#17327f');
    g.addColorStop(1, '#1b2a78');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    if (sharp?.at && sharp.at.x === view.x && sharp.at.y === view.y && sharp.at.k === view.k) {
      ctx.drawImage(sharp, 0, 0);
    } else {
      ctx.drawImage(sheet, canvas.width / 2 - view.x * s, canvas.height / 2 - view.y * s, W * s, H * s);
    }
    // Raster wie auf einer Straßenkarte
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    const X = (x) => (x - view.x) * view.k + w / 2, Y = (y) => (y - view.y) * view.k + h / 2;
    ctx.strokeStyle = 'rgba(255,255,255,.07)';
    ctx.lineWidth = 1;
    ctx.beginPath();
    for (let i = 0; i <= 9; i++) { ctx.moveTo(X(i * U), Y(0)); ctx.lineTo(X(i * U), Y(H)); }
    for (let i = 0; i <= 13; i++) { ctx.moveTo(X(0), Y(i * V)); ctx.lineTo(X(W), Y(i * V)); }
    ctx.stroke();
    // Namen: wichtige zuerst, überlappende fallen weg
    const cell = view.k * U, taken = [];
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.lineJoin = 'round';
    for (const l of labels) {
      const [font, color, from, to] = STYLE[l.kind];
      if (cell < from || cell > to) continue;
      const x = X(l.x), y = Y(l.y) + (l.kind === 'town' ? 11 : 0), hw = l.width / 2 + 4;
      if (x < -hw || x > w + hw || y < -12 || y > h + 12) continue;
      if (taken.some((t) => Math.abs(t[0] - x) < t[2] + hw && Math.abs(t[1] - y) < 17)) continue;
      taken.push([x, y, hw]);
      ctx.font = font;
      ctx.lineWidth = 3.5;
      ctx.strokeStyle = 'rgba(21,14,51,.75)';
      ctx.strokeText(l.text, x, y);
      ctx.fillStyle = color;
      ctx.fillText(l.text, x, y);
    }
    placePins();
  }

  let frame = 0, idle = 0;
  const ask = () => {
    clamp();
    frame ||= requestAnimationFrame(() => { frame = 0; draw(); });
    clearTimeout(idle);
    idle = setTimeout(() => { if (!frame) { drawSharp(); draw(); } }, 140);
    nearText();
  };
  function zoomAt(f, px = w / 2, py = h / 2) {
    const [x, y] = toWorld(px, py);
    view.k = Math.min(K_MAX, Math.max(kMin, view.k * f));
    view.x = x - (px - w / 2) / view.k;
    view.y = y - (py - h / 2) / view.k;
    ask();
  }
  let flight = 0;
  function fly(x, y, k = view.k, ms = 750) {
    cancelAnimationFrame(flight);
    const from = { ...view }, t0 = performance.now();
    k = Math.min(K_MAX, Math.max(kMin, k));
    if (calm()) { Object.assign(view, { x, y, k }); ask(); return; }
    const step = (t) => {
      const p = Math.min(1, Math.max(0, (t - t0) / ms)), q = 1 - (1 - p) ** 3;
      view.k = from.k * (k / from.k) ** q;
      view.x = from.x + (x - from.x) * q;
      view.y = from.y + (y - from.y) * q;
      ask();
      if (p < 1) flight = requestAnimationFrame(step);
    };
    flight = requestAnimationFrame(step);
  }
  const fit = () => Math.min(w / (W * 0.9), (h - inset) / (H * 0.92));
  const home = (k = fit()) => ({ x: 4.85 * U, y: 6.25 * V - inset / 2 / k, k });
  function resize() {
    const r = stage.getBoundingClientRect();
    if (!r.width) return;
    const whole = view.k > 0 && Math.abs(view.k - kMin) < 0.01;
    w = r.width; h = r.height;
    dpr = Math.min(2, window.devicePixelRatio || 1);
    canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
    if (!pick) inset = w < 700 ? box.querySelector('.maphead').getBoundingClientRect().bottom - r.top : document.querySelector('.head .bar').offsetHeight + 16;
    kMin = fit() * 0.95;
    if (!view.k || whole) Object.assign(view, home());
    ask();
  }

  // ---- Marker
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };
  const icon = (kind) => {
    const NS = 'http://www.w3.org/2000/svg', s = document.createElementNS(NS, 'svg'), u = document.createElementNS(NS, 'use');
    u.setAttribute('href', `#i-${kind}`);
    s.setAttribute('aria-hidden', 'true');
    s.append(u);
    return s;
  };
  const off = new Set();
  const spots = [];
  const bubbles = [];
  let chosen = null, groupedAt = 0, groups = [];

  function addSpot(s, fresh = false) {
    const b = el('button', `pin k-${s.kind}${s.status === 'offen' || s.status === 'abgelehnt' ? ' wait' : ''}`);
    b.type = 'button';
    b.setAttribute('aria-label', `${s.title}, ${data.names[s.kind]}`);
    const i = el('i');
    i.append(icon(s.kind));
    b.append(i);
    if (fresh) b.classList.add('fresh');
    b.addEventListener('click', () => open(s));
    layer.append(b);
    spots.push({ s, b, wx: s.x * U, wy: s.y * V });
    groupedAt = 0;
  }
  /** Marker, die sich verdecken würden, zu einer Zahl zusammenfassen. */
  function group() {
    groupedAt = view.k;
    groups = [];
    const reach = view.k >= K_MAX * 0.98 ? 0 : 26 / view.k;
    for (const p of spots) {
      if (off.has(p.s.kind)) continue;
      const g = p.s === chosen ? null : groups.find((o) => !o.solo && Math.hypot(o.x - p.wx, o.y - p.wy) < reach);
      if (g) { g.list.push(p); g.x += (p.wx - g.x) / g.list.length; g.y += (p.wy - g.y) / g.list.length; } else groups.push({ x: p.wx, y: p.wy, list: [p], solo: p.s === chosen });
    }
    spots.forEach((p) => { p.b.hidden = true; });
    let n = 0;
    for (const g of groups) {
      if (g.list.length === 1) { g.node = g.list[0].b; g.x = g.list[0].wx; g.y = g.list[0].wy; } else {
        const b = bubbles[n] ||= (() => { const x = el('button', 'pin many'); x.type = 'button'; x.addEventListener('click', () => { const o = x.group; zoomTo(o.list); }); layer.append(x); return x; })();
        n++;
        b.group = g;
        b.textContent = g.list.length;
        b.setAttribute('aria-label', g.list.map((p) => p.s.title).join(', '));
        g.node = b;
      }
      g.node.hidden = false;
    }
    bubbles.slice(n).forEach((b) => { b.hidden = true; });
  }
  function zoomTo(list) {
    const xs = list.map((p) => p.wx), ys = list.map((p) => p.wy);
    const span = Math.max(Math.max(...xs) - Math.min(...xs), Math.max(...ys) - Math.min(...ys), 4);
    fly((Math.max(...xs) + Math.min(...xs)) / 2, (Math.max(...ys) + Math.min(...ys)) / 2, Math.max(view.k * 1.8, Math.min(w, h) / span / 2.2));
  }
  function placePins() {
    if (!groupedAt || Math.abs(groupedAt / view.k - 1) > 0.04) group();
    for (const g of groups) {
      const x = (g.x - view.x) * view.k + w / 2, y = (g.y - view.y) * view.k + h / 2;
      g.node.style.transform = `translate(${x.toFixed(1)}px,${y.toFixed(1)}px)`;
    }
    if (ghost) ghost.style.transform = `translate(${((ghost.at[0] * U - view.x) * view.k + w / 2).toFixed(1)}px,${((ghost.at[1] * V - view.y) * view.k + h / 2).toFixed(1)}px)`;
  }

  // ---- Neue Position: Fadenkreuz in der Mitte, die Karte wird darunter verschoben
  let ghost = null, aiming = false;
  const setGhost = (at) => {
    ghost?.remove();
    ghost = null;
    if (at) {
      ghost = el('span', 'pin ghost');
      ghost.append(el('i'));
      ghost.at = at;
      layer.append(ghost);
    }
    if (w) ask();
  };
  const near = (x, y) => {
    let best = '', d = Infinity;
    for (const [n, px, py, kind] of data.places) {
      const e = Math.hypot(px - x, py - y);
      if (kind !== 'county' && kind !== 'sea' && e < d) { d = e; best = n; }
    }
    return best;
  };
  const nears = box.querySelectorAll('[data-near]');
  let lastNear = '';
  function nearText(force = false) {
    if (!aiming && !force) return;
    const [x, y] = ghost ? ghost.at : [view.x / U, view.y / V];
    const text = pick && !ghost ? 'nicht gesetzt' : (T.map_near || 'Nahe {place}').replace('{place}', near(x, y));
    if (text !== lastNear) { lastNear = text; nears.forEach((n) => { n.textContent = text; }); }
  }

  // ---- Bedienung
  const pointers = new Map();
  let moved = 0, speed = [0, 0], last = 0;
  stage.addEventListener('pointerdown', (ev) => {
    if (ev.target.closest('.zoom') || ev.button) return;
    cancelAnimationFrame(flight);
    pointers.set(ev.pointerId, [ev.clientX, ev.clientY]);
    if (pointers.size === 1) { moved = 0; speed = [0, 0]; last = ev.timeStamp; }
  });
  window.addEventListener('pointermove', (ev) => {
    const p = pointers.get(ev.pointerId);
    if (!p) return;
    const dx = ev.clientX - p[0], dy = ev.clientY - p[1];
    if (pointers.size === 2) {
      const other = [...pointers].find(([id]) => id !== ev.pointerId)[1], r = stage.getBoundingClientRect();
      const before = Math.hypot(p[0] - other[0], p[1] - other[1]), after = Math.hypot(ev.clientX - other[0], ev.clientY - other[1]);
      view.x -= dx / 2 / view.k; view.y -= dy / 2 / view.k;
      if (before > 10) zoomAt(after / before, (ev.clientX + other[0]) / 2 - r.left, (ev.clientY + other[1]) / 2 - r.top);
      moved = 99;
    } else {
      moved += Math.abs(dx) + Math.abs(dy);
      if (moved > 5) {
        stage.classList.add('drag');
        view.x -= dx / view.k; view.y -= dy / view.k;
        const dt = Math.max(1, ev.timeStamp - last);
        speed = [speed[0] * 0.6 + (dx / dt) * 0.4, speed[1] * 0.6 + (dy / dt) * 0.4];
        ask();
      }
    }
    last = ev.timeStamp;
    pointers.set(ev.pointerId, [ev.clientX, ev.clientY]);
  });
  const up = (ev) => {
    if (!pointers.delete(ev.pointerId) || pointers.size) return;
    stage.classList.remove('drag');
    if (moved > 5) {
      if (ev.timeStamp - last < 60 && Math.hypot(...speed) > 0.25 && !calm()) fly(view.x - (speed[0] * 170) / view.k, view.y - (speed[1] * 170) / view.k, view.k, 600);
      return;
    }
    if (ev.type === 'pointercancel' || ev.target.closest?.('.pin')) return;
    const r = stage.getBoundingClientRect(), [x, y] = toWorld(ev.clientX - r.left, ev.clientY - r.top);
    if (pick) setPick([x / U, y / V]);
    else if (aiming) fly(x, y, view.k, 350);
    else close();
  };
  window.addEventListener('pointerup', up);
  window.addEventListener('pointercancel', up);
  // Nach dem Ziehen keinen Marker auslösen
  stage.addEventListener('click', (ev) => { if (moved > 5 && ev.detail) { ev.stopPropagation(); ev.preventDefault(); } }, true);
  stage.addEventListener('wheel', (ev) => {
    if (ev.deltaY > 0 && view.k <= kMin * 1.001) return; // ganz herausgezoomt: Seite scrollt weiter
    ev.preventDefault();
    cancelAnimationFrame(flight);
    const r = stage.getBoundingClientRect();
    zoomAt(Math.exp(-Math.max(-120, Math.min(120, ev.deltaMode ? ev.deltaY * 30 : ev.deltaY)) * 0.0022), ev.clientX - r.left, ev.clientY - r.top);
  }, { passive: false });
  stage.addEventListener('dblclick', (ev) => {
    if (pick || ev.target.closest('button')) return;
    const r = stage.getBoundingClientRect(), [x, y] = toWorld(ev.clientX - r.left, ev.clientY - r.top);
    fly(x, y, view.k * 2, 400);
  });
  stage.addEventListener('keydown', (ev) => {
    const step = 90 / view.k, go = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }[ev.key];
    if (go) { ev.preventDefault(); cancelAnimationFrame(flight); view.x += go[0]; view.y += go[1]; ask(); }
    if (ev.key === '+' || ev.key === '=') zoomAt(1.4);
    if (ev.key === '-') zoomAt(1 / 1.4);
    if (ev.key === 'Enter' && aiming && ev.target === stage) box.querySelector('[data-set]').click();
  });
  // Mit Tab angesteuerte Marker ins Bild holen
  layer.addEventListener('focusin', (ev) => {
    stage.scrollLeft = stage.scrollTop = 0;
    const g = groups.find((o) => o.node === ev.target);
    if (!g || !ev.target.matches(':focus-visible')) return;
    const x = (g.x - view.x) * view.k + w / 2, y = (g.y - view.y) * view.k + h / 2;
    if (x < 30 || y < 60 || x > w - 30 || y > h - 30) fly(g.x, g.y, view.k, 350);
  });
  box.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
    const z = +b.dataset.zoom;
    const to = z ? { x: view.x, y: view.y, k: view.k * (z > 0 ? 1.7 : 1 / 1.7) } : home();
    fly(to.x, to.y, to.k, 350);
  }));

  // ---- Auswahl einer Position im Adminbereich
  let setPick = () => {};
  if (pick) {
    const ix = box.querySelector('[name=x]'), iy = box.querySelector('[name=y]');
    setPick = (at) => {
      ix.value = at ? at[0].toFixed(3) : '';
      iy.value = at ? at[1].toFixed(3) : '';
      setGhost(at);
      nearText(true);
    };
    box.querySelector('[data-clear]').addEventListener('click', () => setPick(null));
    const start = ix.value !== '' ? [+ix.value, +iy.value] : null;
    new ResizeObserver(resize).observe(stage);
    resize();
    setPick(start);
    if (start) { Object.assign(view, { x: start[0] * U, y: start[1] * V, k: 2.2 }); ask(); }
    document.fonts.load('700 14px Figtree').then(() => { measure(); ask(); });
    measure();
    return;
  }

  // ---- Tafeln: Ort ansehen, Position wählen, Formular
  const sheets = Object.fromEntries([...box.querySelectorAll('[data-sheet]')].map((s) => [s.dataset.sheet, s]));
  const form = sheets.form, aim = box.querySelector('.aim'), addBtn = box.querySelector('[data-add]'), toast = box.querySelector('.toast');
  let back = null;
  function show(name) {
    for (const [k, s] of Object.entries(sheets)) s.hidden = k !== name;
    aiming = name === 'aim';
    aim.hidden = !aiming;
    addBtn.hidden = !!name;
    box.classList.toggle('busy', !!name);
    if (name) sheets[name].focus({ preventScroll: true });
  }
  /** Einen Punkt in den freien Teil der Karte rücken: am Handy zwischen Filter und Tafel, sonst links neben die Tafel. */
  function beside(x, y, k) {
    const top = Object.values(sheets).find((s) => !s.hidden).offsetTop;
    const dy = w < 700 ? (inset + top) / 2 + 22 - h / 2 : 0;
    fly(x * U + (w < 700 ? 0 : 90 / k), y * V - dy / k, k);
  }
  function say(text) {
    toast.textContent = text;
    toast.classList.add('on');
    setTimeout(() => toast.classList.remove('on'), 6000);
  }
  function close() {
    if (!chosen && !aiming && form.hidden) return;
    chosen = null;
    groupedAt = 0;
    setGhost(null);
    show(null);
    spots.forEach((p) => p.b.classList.remove('on'));
    if (window.location.hash) window.history.replaceState(null, '', window.location.pathname);
    back?.focus({ preventScroll: true });
    back = null;
    ask();
  }
  const doneIds = () => { try { return new Set(JSON.parse(window.localStorage.getItem('zb_done') || '[]')); } catch { return new Set(); } };
  const markDone = () => { const d = doneIds(); spots.forEach((p) => p.b.classList.toggle('found', d.has(p.s.entry))); };

  function open(s, zoom = false) {
    if (aiming || !form.hidden) return;
    chosen = s;
    groupedAt = 0;
    const p = spots.find((o) => o.s === s);
    spots.forEach((o) => o.b.classList.toggle('on', o === p));
    if (off.delete(s.kind)) box.querySelector(`[data-kind="${s.kind}"]`).setAttribute('aria-pressed', 'true');
    back = p.b;
    const d = sheets.spot;
    const x = el('button', 'x', '×');
    x.type = 'button';
    x.setAttribute('aria-label', T.map_close);
    x.addEventListener('click', close);
    const head = el('p', `kindline k-${s.kind}`), dot = el('i');
    dot.append(icon(s.kind));
    head.append(dot, ` ${data.names[s.kind]}`);
    const h2 = el('h2', '', s.title);
    h2.id = 'spot-title';
    const body = el('p', 'text', s.body);
    if (s.lang) { h2.lang = s.lang; body.lang = s.lang; }
    d.replaceChildren(x, head, h2, el('p', 'near', s.entry ? s.loc : T.map_near.replace('{place}', s.loc)), body);
    if (s.entry) {
      const label = el('label', 'mark'), tick = el('span', 'tick'), input = el('input');
      input.type = 'checkbox';
      input.dataset.tick = s.entry;
      input.checked = doneIds().has(s.entry);
      input.setAttribute('aria-label', T.tick);
      tick.append(input);
      label.append(tick, el('span', '', T.tick));
      const link = el('a', '', T.map_more);
      link.href = s.url;
      const row = el('div', 'row');
      row.append(label, link);
      d.append(row);
    } else {
      d.append(el('p', 'hint', s.status === 'offen' ? T.spot_wait : s.status === 'abgelehnt' ? T.spot_no : T.spot_by));
      if (s.mine) {
        const del = el('button', 'linkish', T.spot_del);
        del.type = 'button';
        del.addEventListener('click', () => remove(s));
        d.append(del);
      }
    }
    show('spot');
    window.history.replaceState(null, '', `#${s.id}`);
    beside(s.x, s.y, zoom ? Math.max(view.k, 2.6) : view.k);
  }

  async function post(body) {
    const r = await fetch('/api/spots', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...body, lang: document.documentElement.lang }) });
    const out = await r.json();
    if (!r.ok) throw Object.assign(new Error(out.error), { known: true });
    return out;
  }
  async function remove(s) {
    if (!window.confirm(T.spot_delq)) return;
    try {
      await post({ delete: +s.id.slice(1) });
      const i = spots.findIndex((p) => p.s === s);
      spots[i].b.remove();
      spots.splice(i, 1);
      back = null;
      close();
    } catch (e) { say(e.known ? e.message : T.spot_net); }
  }

  function startAim() {
    chosen = null;
    groupedAt = 0;
    const at = ghost?.at;
    setGhost(null);
    show('aim');
    if (at) fly(at[0] * U, at[1] * V, view.k, 300);
    else if (view.k < 1.6) fly(view.x, view.y, 1.6);
    lastNear = '';
    nearText();
  }
  addBtn.addEventListener('click', (ev) => { if (data.user) { ev.preventDefault(); back = addBtn; startAim(); } });
  box.querySelector('[data-set]').addEventListener('click', () => {
    cancelAnimationFrame(flight);
    const at = [Math.min(9, Math.max(0, view.x / U)), Math.min(13, Math.max(0, view.y / V))];
    show('form');
    setGhost(at);
    lastNear = '';
    nearText(true);
    beside(at[0], at[1], view.k);
  });
  box.querySelector('[data-move]').addEventListener('click', startAim);
  box.querySelectorAll('[data-cancel]').forEach((b) => b.addEventListener('click', close));
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const err = form.querySelector('.error'), btn = form.querySelector('.btn');
    if (btn.disabled) return;
    err.hidden = true;
    btn.disabled = true;
    try {
      const out = await post({ kind: form.elements.kind.value, title: form.elements.title.value, body: form.elements.body.value, x: ghost.at[0], y: ghost.at[1] });
      form.reset();
      close();
      addSpot(out.spot, true);
      ask();
      say(out.message);
    } catch (e) {
      err.textContent = e.known ? e.message : T.spot_net;
      err.hidden = false;
    }
    btn.disabled = false;
  });
  box.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') close(); });
  document.addEventListener('change', (ev) => { if (ev.target.matches('[data-tick]')) setTimeout(markDone); });

  // Erster Klick zeigt nur diese Art, weitere kommen dazu; sind alle aus, erscheinen wieder alle
  const kinds = [...box.querySelectorAll('[data-kind]')];
  kinds.forEach((b) => b.addEventListener('click', () => {
    const k = b.dataset.kind;
    if (off.size === 0) kinds.forEach((o) => { if (o !== b) off.add(o.dataset.kind); });
    else if (off.has(k)) off.delete(k);
    else off.add(k);
    if (off.size === kinds.length) off.clear();
    kinds.forEach((o) => o.setAttribute('aria-pressed', String(!off.has(o.dataset.kind))));
    if (chosen && off.has(chosen.kind)) close();
    groupedAt = 0;
    ask();
  }));

  const fromHash = () => {
    const p = spots.find((o) => `#${o.s.id}` === window.location.hash);
    if (!p) return;
    close();
    box.scrollIntoView({ behavior: calm() ? 'auto' : 'smooth' });
    open(p.s, true);
  };
  measure();
  data.spots.forEach((s) => addSpot(s));
  markDone();
  new ResizeObserver(resize).observe(stage);
  resize();
  window.addEventListener('hashchange', fromHash);
  document.querySelectorAll('.spotlists a').forEach((a) => a.addEventListener('click', (ev) => {
    ev.preventDefault();
    window.history.replaceState(null, '', a.getAttribute('href'));
    fromHash();
  }));
  fromHash();
  if (data.user && new URLSearchParams(window.location.search).has('add')) {
    window.history.replaceState(null, '', window.location.pathname);
    startAim();
  }
  Promise.all([document.fonts.load('700 14px Figtree'), document.fonts.load('800 19px Anybody')]).then(() => { measure(); ask(); });
})();
