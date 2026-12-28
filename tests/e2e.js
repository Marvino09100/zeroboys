// End-to-End-Test: startet den Server mit leerer Datenbank und spielt den Werkstattalltag durch.
// Aufruf: node tests/e2e.js [Ordner für Bildschirmfotos]   (benötigt PHP und Playwright)
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');

const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-test-'));
const shots = process.argv[2];
const PORT = 8123, base = `http://localhost:${PORT}/`;
const env = { ...process.env, WIS_DATA_DIR: data, PHP_CLI_SERVER_WORKERS: '4' };
const php = spawn('php', ['-S', `localhost:${PORT}`, '-t', path.join(root, 'public')], { env, detached: true, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });
const PW = 'Schraube-Lampe-77';

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const ctx = await browser.newContext({ viewport: { width: 1280, height: 860 }, deviceScaleFactor: 2, locale: 'de-DE' });
    const p = await ctx.newPage();
    p.setDefaultTimeout(5000);
    const problems = [];
    p.on('pageerror', (e) => problems.push(e.message));
    p.on('console', (m) => { if (m.type() === 'error' && !/status of (4\d\d)/.test(m.text())) problems.push(m.text()); });
    const ok = (name) => console.log('ok  ' + name);
    const shot = async (n) => { if (shots) await p.screenshot({ path: path.join(shots, n + '.png'), fullPage: true }); };
    const fill = async (o) => { for (const [k, v] of Object.entries(o)) { const l = p.locator(['steps', 'body'].includes(k) ? '.editor textarea' : `main form:visible [name="${k}"]`).first(); (await l.evaluate((e) => e.tagName)) === 'SELECT' ? await l.selectOption(v) : await l.fill(v); } };
    const save = () => p.click('button:text-is("Speichern"):visible');
    const body = () => p.locator('main').innerText();

    // Einrichtung
    await p.goto(base);
    await fill({ code: 'FALSCH', shop: 'Kfz Muster', name: 'Chef', username: 'chef', password: PW, password2: PW });
    await p.click('button:text("Einrichten")');
    assert.match(await body(), /Einrichtungscode stimmt nicht/);
    await fill({ code: fs.readFileSync(path.join(data, 'einrichtungscode.txt'), 'utf8'), password: PW, password2: PW });
    await p.click('button:text("Einrichten")');
    await enroll(p);
    assert.match(await body(), /Guten Tag, Chef/);
    assert(!fs.existsSync(path.join(data, 'einrichtungscode.txt')));
    ok('Einrichtung nur mit Code vom Server');

    // Kunde
    await p.click('text=+ Neuer Kunde');
    await fill({ first_name: 'Jürgen' });
    await save();
    assert.match(await body(), /Nachname oder Firma/);
    assert.equal(await p.inputValue('[name=first_name]'), 'Jürgen');
    await fill({ last_name: 'Müller', city: 'Köln', zip: '50667', mobile: '0171 / 123 45-67', email: 'jm@example.org', notes: '<script>alert(1)</script>' });
    await save();
    assert.match(await body(), /Jürgen Müller/);
    assert.match(await body(), /<script>alert\(1\)<\/script>/);
    const kunde = p.url();
    ok('Kunde erfassen, Pflichtfelder, HTML wird entschärft');

    // Dublette
    await p.goto(base + '?p=formular&typ=kunde');
    await fill({ first_name: 'juergen', last_name: 'MUELLER' });
    await save();
    assert.match(await body(), /bereits einen Kunden/);
    await p.click('text=Trotzdem neu anlegen');
    assert.match(await body(), /juergen MUELLER/);
    ok('Warnung bei doppelten Kunden');

    // Fahrzeug
    await p.goto(kunde);
    await p.click('text=+ Neues Auto');
    await fill({ make: 'Volkswagen', model: 'Golf VII', plate: 'k-ab 1234', vin: 'wvwzzz1kz8w000001', km: '120.000', hu: '2020-03', engine: '2.0 TDI', fuel: 'Diesel', first_reg: '2016-05-04' });
    await shot('formular');
    await save();
    assert.match(await body(), /K AB 1234/);
    assert.equal(await p.evaluate(async () => { await document.fonts.ready; return [...document.fonts].filter((f) => f.family.includes('FE Kennzeichen')).map((f) => f.status).join(); }), 'loaded', 'FE-Schrift geladen');
    assert.match(await body(), /120\.000 km/);
    const auto = p.url();
    ok('Neues Auto beim Kunden');

    // Historie
    await p.click('text=+ Service / Reparatur eintragen');
    const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Berlin' });
    assert.equal(await p.inputValue('[name=date]'), today);
    await fill({ kind: 'Service', title: 'Ölservice', km: '125000', description: 'Öl 5W-30\nFilter', parts: '1x Ölfilter', next_km: '140000' });
    await save();
    assert.match(await body(), /Ölservice/);
    assert.match(await body(), /Kilometerstand\s+125\.000 km/);
    assert.match(await body(), /Erfasst von Chef/);
    await shot('fahrzeug');
    await p.goto(kunde);
    assert.match(await body(), /Ölservice/);
    await shot('kunde');
    ok('Historie an Fahrzeug und Kunde, Kilometerstand wird nachgeführt');

    // Suche
    for (const [q, hit] of [['mueller', 1], ['Müller', 1], ['volkswagen', 1], ['kab1234', 1], ['K AB-1234', 1], ['01711234567', 1], ['golf köln', 1], ['WVWZZZ1KZ8W', 1], ['100%', 0], ['bmw', 0], ["' OR 1=1 --", 0]]) {
      await p.goto(base + '?' + new URLSearchParams({ p: 'kunden', q }));
      assert.equal(/Jürgen Müller/.test(await body()), !!hit, 'Suche: ' + q);
    }
    await p.goto(base + '?p=kunden');
    await p.locator('[name=q]').pressSequentially('golf');
    await p.waitForFunction(() => document.querySelectorAll('#treffer .row').length === 1);
    await shot('suche');
    ok('Suche nach Name, Hersteller, Kennzeichen, FIN, Telefon');

    // Tipps und Reset
    await p.goto(base + '?p=tipps');
    await p.click('text=+ Neuer Eintrag');
    await fill({ title: 'Radschrauben', category: 'Fahrwerk', make: 'Volkswagen', body: 'Mit 120 Nm anziehen' });
    await save();
    assert.match(await body(), /120 Nm/);
    await p.goto(base + '?p=resets');
    await p.click('text=+ Neuer Eintrag');
    await fill({ make: 'Volkswagen', model: 'Golf VII', year_from: '2019', year_to: '2012', kind: 'Ölservice', steps: '1. Zündung aus\nTaste 0.0 halten\n3. Zündung ein' });
    await save();
    assert.match(await body(), /Endjahr liegt vor/);
    await fill({ year_from: '2012', year_to: '2019' });
    await save();
    assert.equal(await p.locator('.steps li').count(), 3);
    assert.equal(await p.locator('.steps li').first().innerText(), 'Zündung aus');
    await shot('reset');
    await p.goto(auto);
    await p.click('text=Service-Reset (1)');
    assert.match(await body(), /Golf VII/);
    ok('Tipps & Tricks, Service-Reset, Verknüpfung zum Fahrzeug');

    await p.goto(base);
    assert.match(await body(), /HU 03\/2020/);
    await shot('start');
    ok('Fälligkeiten auf der Startseite');

    // Gleichzeitiges Bearbeiten
    const editUrl = auto.replace('p=fahrzeug', 'p=formular&typ=fahrzeug');
    const p2 = await ctx.newPage();
    await p.goto(editUrl); await p2.goto(editUrl);
    await p2.fill('[name=engine]', 'neu'); await p2.click('button:text("Speichern")'); await p2.waitForURL(/p=fahrzeug/);
    await fill({ engine: 'alt' }); await save();
    assert.match(await body(), /inzwischen geändert/);
    await p2.goto(auto);
    assert.match(await p2.locator('main').innerText(), /Motor\s+neu/);
    await p2.close();
    p.once('dialog', (d) => d.accept());
    ok('Gleichzeitiges Bearbeiten überschreibt nichts');

    // Mitarbeiter
    await p.goto(base + '?p=verwaltung');
    await p.click('text=+ Neuer Mitarbeiter');
    await fill({ name: 'Azubi', username: 'azubi', password: 'Startpasswort-12' });
    await p.click('button:text("Anlegen")');
    await shot('verwaltung');
    const c2 = await browser.newContext();
    const a = await c2.newPage();
    a.setDefaultTimeout(5000);
    await a.goto(base);
    await shot2(a, 'anmelden');
    await a.fill('[name=username]', 'azubi'); await a.fill('[name=password]', 'Startpasswort-12'); await a.click('main .primary');
    await a.goto(base + '?p=kunden');
    assert.match(a.url(), /p=passwort/);
    await a.fill('[name=old]', 'Startpasswort-12'); await a.fill('[name=password]', PW); await a.fill('[name=password2]', PW); await a.click('button:text("Speichern")');
    await a.goto(base + '?p=kunden');
    assert.match(a.url(), /p=sicherheit/, 'ohne zweiten Faktor kein Zugriff');
    await enroll(a);
    assert.match(await a.locator('main').innerText(), /Guten Tag, Azubi/);
    const kid = new URL(kunde).searchParams.get('id');
    for (const u of ['?p=verwaltung', `?p=loeschen&typ=kunde&id=${kid}`, `?p=datenauskunft&id=${kid}`]) assert.equal((await a.goto(base + u)).status(), 403, u);
    const csrf = await a.locator('[name=csrf]').first().inputValue();
    const post = (u, form) => c2.request.post(base + u, { form, maxRedirects: 0 });
    assert.equal((await post(`?p=loeschen&typ=kunde&id=${kid}`, { csrf })).status(), 403);
    assert.equal((await post('?p=backup', { csrf })).status(), 403);
    assert.equal((await post('?p=verwaltung', { csrf, aktion: 'neu', username: 'x12', name: 'x', password: PW, role: 'admin' })).status(), 403);
    assert.equal((await post('?p=formular&typ=tipp', { title: 'x', category: 'Motor', body: 'x' })).status(), 403);
    ok('Rechte, Startpasswort, CSRF-Schutz');

    // Ohne Anmeldung
    const anon = await browser.newContext();
    for (const u of ['?p=kunden', `?p=kunde&id=${kid}`, '?p=verwaltung', '?p=backup']) {
      const r = await anon.request.get(base + u, { maxRedirects: 0 });
      assert.equal(r.status(), 303); assert.match(r.headers().location, /p=anmelden/);
    }
    // Gesperrter Benutzer fliegt sofort raus
    await p.goto(base + '?p=verwaltung');
    await p.click('summary:has-text("azubi")');
    await p.locator('details[open] [name=active]').selectOption('0');
    await p.locator('details[open] button:text("Speichern")').click();
    await a.goto(base + '?p=kunden');
    assert.match(a.url(), /p=anmelden/);
    // Fehlversuche
    let last = '';
    for (let i = 0; i < 6; i++) { await a.fill('[name=username]', 'chef'); await a.fill('[name=password]', 'falsch' + i); await a.click('main .primary'); await a.waitForLoadState(); last = await a.locator('main').innerText(); }
    assert.match(last, /Zu viele Fehlversuche/);
    ok('Zugriff nur angemeldet, Sperre wirkt sofort, Schutz gegen Passwort-Raten');

    // Backup, Auskunft, Löschen
    await p.goto(base + '?p=verwaltung');
    const [dl] = await Promise.all([p.waitForEvent('download'), p.click('text=Aktuelles Backup herunterladen')]);
    const file = path.join(data, 'dl.sqlite'); await dl.saveAs(file);
    const php1 = (code) => execFileSync('php', ['-r', code], { env, encoding: 'utf8' });
    assert.equal(php1(`echo (new PDO('sqlite:${file}'))->query('SELECT count(*) FROM customers')->fetchColumn();`), '2');
    assert.match(execFileSync('php', [path.join(root, 'bin/backup.php')], { env, encoding: 'utf8' }), /werkstatt-\d{4}-\d\d-\d\d\.sqlite/);
    const json = await (await ctx.request.get(base + `?p=datenauskunft&id=${kid}`)).json();
    assert.equal(json.Fahrzeuge[0].Historie[0].Kurzbeschreibung, 'Ölservice');
    await p.goto(kunde);
    await p.locator('.head a:text("Löschen")').first().click();
    assert.match(await body(), /1 Fahrzeug\(e\) und 1 Historien/);
    await p.click('text=Endgültig löschen');
    assert.equal((await p.goto(kunde)).status(), 404);
    assert.equal((await p.goto(auto)).status(), 404);
    assert(!fs.readFileSync(path.join(data, 'werkstatt.sqlite')).includes('jm@example.org'), 'Daten müssen wirklich weg sein');
    ok('Backup, Datenauskunft, vollständiges Löschen');

    // Notfall-Passwort und fremde Sitzungen
    const out = execFileSync('php', [path.join(root, 'bin/passwort.php'), 'chef'], { env, encoding: 'utf8' });
    await p.goto(base);
    assert.match(p.url(), /p=anmelden/);
    await fill({ username: 'chef', password: out.trim().split(' ').pop() });
    await p.click('button:text-is("Anmelden")');
    await p.click('text=Mit Passkey bestätigen');
    await p.waitForURL(/p=passwort/);
    assert.match(await body(), /eigenes Passwort/);
    ok('Notfall-Passwort beendet alte Sitzungen');

    assert.deepEqual(problems, []);
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
    ok('Keine Fehler in Browser und Server');

    async function shot2(page, n) { if (shots) await page.screenshot({ path: path.join(shots, n + '.png') }); }
  } catch (e) {
    failed = true;
    console.error('FEHLER', e);
    console.error(fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP|WIS/.test(l)).slice(0, 10).join('\n'));
  } finally {
    await browser.close();
    process.kill(-php.pid);
    fs.rmSync(data, { recursive: true, force: true });
    process.exit(failed ? 1 : 0);
  }
})();
