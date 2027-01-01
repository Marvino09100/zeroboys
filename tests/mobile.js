// Prüft alle Seiten in Handy- und Tabletgrößen: kein seitliches Scrollen, ausreichend große Tippflächen, nichts verdeckt.
// Aufruf: node tests/mobile.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium, devices } = require('playwright');
const { spawn } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-mobil-'));
const shots = process.argv[2], base = 'http://localhost:8124/', PW = 'Schraube-Lampe-77';
const php = spawn('php', ['-S', 'localhost:8124', '-t', path.join(root, 'public')], { env: { ...process.env, WIS_DATA_DIR: data, PHP_CLI_SERVER_WORKERS: '4' }, stdio: 'ignore', detached: true });

(async () => {
  const browser = await chromium.launch();
  const problems = [];
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const phone = await browser.newContext({ ...devices['iPhone 13'], defaultBrowserType: undefined, locale: 'de-DE' });
    const p = await phone.newPage();
    p.setDefaultTimeout(5000);
    const fill = async (o) => { for (const [k, v] of Object.entries(o)) { const l = p.locator(['steps', 'body'].includes(k) ? '.editor textarea' : `main [name="${k}"]:visible`).first(); (await l.evaluate((e) => e.tagName)) === 'SELECT' ? await l.selectOption(v) : await l.fill(v); } };
    const add = async (q, o) => { await p.goto(base + '?p=formular&' + q); await fill(o); await p.tap('.save .primary'); await p.waitForURL((u) => !u.search.includes('formular')); return p.url().split('/').pop().replace('index.php', ''); };

    // Einrichtung und Erfassung komplett per Handy
    await p.goto(base);
    await fill({ code: fs.readFileSync(path.join(data, 'einrichtungscode.txt'), 'utf8'), shop: 'Kfz-Meisterbetrieb Hinterwald-Oberkirchen GmbH', name: 'Chef', username: 'chef', password: PW, password2: PW });
    await p.tap('main .btn');
    await p.waitForSelector('text=Konto absichern');
    if (shots) await p.screenshot({ path: path.join(shots, 'm-absichern.png'), fullPage: true });
    await enroll(p);
    await p.waitForSelector('text=Guten Tag');
    assert.equal(await p.evaluate(() => document.activeElement.tagName), 'BODY', 'Tastatur darf nicht von selbst aufgehen');
    const kunde = await add('typ=kunde', { first_name: 'Maximiliane', last_name: 'Schneider-Leutheusser', company: 'Donaudampfschifffahrtsgesellschaft', street: 'Lange Straße 12', zip: '50667', city: 'Köln', mobile: '0171 1234567', email: 'maximiliane.schneider-leutheusser@donaudampfschifffahrt.example', notes: 'Rückruf erst ab 16 Uhr' });
    const kid = new URLSearchParams(kunde).get('id');
    const auto = await add(`typ=fahrzeug&zu=${kid}`, { make: 'Mercedes-Benz', model: 'Sprinter 316 CDI Kasten', plate: 'K-AB 1234E', vin: 'WDB9066331S123456', km: '125000', hu: '2020-03', engine: '2.1 CDI, 120 kW', fuel: 'Diesel' });
    await add(`typ=eintrag&zu=${new URLSearchParams(auto).get('id')}`, { kind: 'Reparatur', title: 'Bremsscheiben und Beläge vorne erneuert', km: '126000', description: 'Scheiben, Beläge und Verschleißanzeiger ersetzt.', parts: '2x Bremsscheibe\n1x Belagsatz', next_km: '140000' });
    const tipp = await add('typ=tipp', { title: 'Bremsflüssigkeit richtig wechseln', category: 'Bremsen', make: 'Mercedes-Benz', body: 'Reihenfolge beachten. ' + 'X'.repeat(80) });
    const reset = await add('typ=reset', { make: 'Mercedes-Benz', model: 'Sprinter', year_from: '2006', year_to: '2018', kind: 'Ölservice', steps: 'Zündung einschalten\nTaste am Lenkrad halten\nZündung ausschalten' });
    await p.goto(base + `?p=formular&typ=kunde&id=${kid}`); await fill({ consent_date: '2026-01-05' });
    for (const w of ['E-Mail', 'Telefon', 'SMS']) await p.tap(`.choice:has-text("${w}")`);
    await p.tap('.save .primary'); await p.waitForURL(/[?]p=kunde&/);
    await p.goto(base + '?p=formular&typ=termin');
    await p.locator('#pick').pressSequentially('sprinter'); await p.tap('.pick >> nth=0');
    await fill({ title: 'Inspektion mit Bremsflüssigkeitswechsel', kind: 'Service', start: '10:00' });
    assert.equal(await p.inputValue('[name=until]'), '11:00', 'Ende wandert mit');
    await p.tap('.save .primary'); await p.waitForURL(/[?]p=termin&/);
    const termin = '?' + p.url().split('?')[1];
    console.log('ok  Einrichtung, Erfassung und Termin per Handy');

    const pages = { start: '?p=start', termine: '?p=termine', tag: '?p=termine&ansicht=tag', monat: '?p=termine&ansicht=monat', termin, neuertermin: '?p=formular&typ=termin', erinnerungen: '?p=erinnerungen', vormerkungen: '?p=vormerkungen', neuevormerkung: '?p=formular&typ=vormerkung', erinnerung: '?p=erinnerung&id=1', kundeedit: `?p=formular&typ=kunde&id=${kid}`, kunden: '?p=kunden', kunde, fahrzeug: auto, formular: `?p=formular&typ=fahrzeug&zu=${kid}`, eintrag: '?p=formular&typ=eintrag&zu=1', resets: '?p=resets', reset, tipps: '?p=tipps', tipp, verwaltung: '?p=verwaltung', statistik: '?p=statistik', loeschen: `?p=loeschen&typ=kunde&id=${kid}`, passwort: '?p=passwort', sicherheit: '?p=sicherheit', rechtliches: '?p=rechtliches', dokument: '?p=dokument&d=vvt' };
    // Zwei Fernseher koppeln, damit Auswahl und Fernbedienung mitgeprüft werden
    for (const name of ['Hebebühne 1', 'Hebebühne hinten links']) {
      const tv = await (await browser.newContext()).newPage(); await tv.goto(base + '?p=tv');
      await p.goto(base + '?p=fernseher'); await p.fill('[name=c]', await tv.locator('.tv-code').innerText()); await p.tap('text=Weiter');
      await p.fill('main [name=name]', name); await p.tap('text=Freigeben'); await p.waitForURL(/fernseher&id/); await tv.context().close();
    }
    const spare = await (await browser.newContext()).newPage(); await spare.goto(base + '?p=tv');
    pages.koppeln = '?p=koppeln&c=' + await spare.locator('.tv-code').innerText(); await spare.context().close();
    await p.goto(base + termin + '&vorlage=1'); await p.tap('text=Hinzufügen >> nth=-1'); await p.waitForSelector('.tick'); await p.tap('.tick >> nth=0'); await p.waitForSelector('.checks .done');
    await p.goto(base + termin); await p.tap('.cast summary'); if (shots) await p.screenshot({ path: path.join(shots, 'm-zeigen.png') }); await p.tap('.cast button >> nth=0'); await p.waitForSelector('#fern .tick');
    Object.assign(pages, { fernseher: '?p=fernseher', fernbedienung: '?p=fernseher&id=1', design: '?p=fernseherdesign&id=1', bildschirmweg: '?p=fernseherweg&id=1' });
    const state = await phone.storageState();
    await Promise.all([['klein', { width: 320, height: 568 }, true], ['handy', { width: 390, height: 844 }, true], ['quer', { width: 844, height: 390 }, true], ['tablet', { width: 768, height: 1024 }, true], ['desktop', { width: 1280, height: 860 }, false]].map(async ([name, size, touch]) => {
      const ctx = await browser.newContext({ viewport: size, hasTouch: touch, isMobile: touch, deviceScaleFactor: 2, storageState: state, locale: 'de-DE' });
      const q = await ctx.newPage();
      q.on('pageerror', (e) => problems.push(e.message));
      for (const [n, u] of Object.entries(pages)) {
        const res = await q.goto(base + u);
        if (res.status() !== 200) problems.push(`${name}/${n}: Status ${res.status()}`);
        if (n === 'verwaltung') await q.locator('main summary').evaluateAll((l) => l.forEach((e) => { e.parentElement.open = true; }));
        const bad = await q.evaluate((touch) => {
          const out = [], W = document.documentElement.clientWidth;
          if (document.documentElement.scrollWidth > W) out.push(`scrollt seitlich (${document.documentElement.scrollWidth} > ${W})`);
          for (const e of document.querySelectorAll('main *, .side *')) {
            const r = e.getBoundingClientRect();
            if (!r.width || !r.height || e.closest('thead') || e.matches('.mini *')) continue; // .mini kürzt lange Titel sichtbar mit …
            if (r.right > W + 1 || r.left < -1) out.push(`ragt heraus: ${e.tagName}.${e.getAttribute('class')} ${(e.textContent || '').trim().slice(0, 30)}`);
            if (touch && e.matches('.btn, .choice, .num, .pick, .plus, .tick, .drop, input:not([type=checkbox]):not([type=radio]), select, textarea, .side nav a, .account summary, .row') && r.height < 43) out.push(`zu klein (${Math.round(r.height)}px): ${e.textContent.trim().slice(0, 30)}`);
            if (touch && e.matches('input, select, textarea') && parseFloat(getComputedStyle(e).fontSize) < 16) out.push('Schrift unter 16px, iPhone zoomt hinein');
            if (e.matches('.side nav a span') && r.width > e.parentElement.getBoundingClientRect().width) out.push('Menütext zu breit: ' + e.textContent);
          }
          // Ganz unten darf das Menü nichts verdecken.
          scrollTo(0, document.body.scrollHeight);
          const nav = document.querySelector('.side nav').getBoundingClientRect();
          const last = [...document.querySelectorAll('main .btn, main .meta')].pop()?.getBoundingClientRect();
          if (touch && last && last.height && last.bottom > nav.top + 1) out.push('vom Menü verdeckt');
          scrollTo(0, 0);
          return [...new Set(out)];
        }, touch);
        bad.forEach((b) => problems.push(`${name}/${n}: ${b}`));
        if (shots) await q.screenshot({ path: path.join(shots, `m-${name}-${n}.png`) });
      }
      await ctx.close();
    }));

    // Kontomenü und Live-Suche per Tippen
    await p.goto(base + '?p=kunden');
    await p.tap('main [name=q]');
    await p.locator('main [name=q]').pressSequentially('kab1234');
    await p.waitForURL(/q=kab1234/);
    assert.equal(await p.locator('#treffer .row').count(), 1);
    await p.tap('.account summary');
    if (shots) await p.screenshot({ path: path.join(shots, 'm-konto.png') });
    await p.tap('h1', { position: { x: 5, y: 5 } });
    assert(!(await p.locator('.account').evaluate((e) => e.open)));
    await p.tap('.account summary');
    await p.tap('.account .link');
    await p.waitForURL(/p=anmelden/);
    assert.deepEqual(problems, []);
    console.log('ok  32 Seiten in 5 Größen, Live-Suche, Kontomenü, Abmelden');
  } catch (e) {
    failed = true;
    console.error('FEHLER', e.message, [...new Set(problems)].slice(0, 40));
  } finally {
    await browser.close();
    process.kill(-php.pid);
    fs.rmSync(data, { recursive: true, force: true });
    process.exit(failed ? 1 : 0);
  }
})();
