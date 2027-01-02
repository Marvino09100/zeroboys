// Testet Fernseher-Anzeige: Koppeln, Fernbedienung, Datenschutz, Checkliste, Fotos, Zeitablauf, Sperren.
// Aufruf: node tests/tv.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll, authenticator } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-tv-'));
const shots = process.argv[2], base = 'http://localhost:8130/', PW = 'Schraube-Lampe-77';
const env = { ...process.env, WIS_DATA_DIR: data, PHP_CLI_SERVER_WORKERS: '4' };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); require '${root}/app/db.php'; ${code}`], { env, encoding: 'utf8' });
const photos = () => fs.existsSync(path.join(data, 'tvfotos')) ? fs.readdirSync(path.join(data, 'tvfotos')) : [];
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); $n = now();
foreach (['chef' => 'admin', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, $n]);
set_setting('shop', 'Kfz Muster');
q("INSERT INTO customers (first_name,last_name,company,phone,notes,created_at,updated_at) VALUES ('Geheimer','Kundenname','Firmageheim','0171 999888','Notizgeheim',?,?)", [$n, $n]);
q("INSERT INTO vehicles (customer_id,make,model,plate,vin,km,hu,engine,fuel,notes,created_at,updated_at) VALUES (1,'Volkswagen','Golf VII','HGW M 201','WVWZZZ1KZ8W000001',125000,'2027-03','2.0 TDI','Diesel','Autogeheim',?,?)", [$n, $n]);
foreach (['Ölservice', 'Bremsen vorne', '<b>Achtung</b>'] as $t) q("INSERT INTO history (vehicle_id,date,kind,km,title,description,created_at,updated_at) VALUES (1,'2026-01-01','Service',110000,?,'Beschreibunggeheim',?,?)", [$t, $n, $n]);
q("INSERT INTO appointments (date,start,until,title,kind,customer_id,vehicle_id,notes,created_at,updated_at) VALUES (?,'08:00','10:00','Inspektion','Service',1,1,'Terminnotizgeheim',?,?)", [date('Y-m-d'), $n, $n]);
q("INSERT INTO appointments (date,start,until,title,kind,guest,created_at,updated_at) VALUES (?,'11:00','12:00','Reifen wechseln','Reifen','Gastgeheim 0221',?,?)", [date('Y-m-d'), $n, $n]);
q("INSERT INTO tips (title,category,body,created_at,updated_at) VALUES ('Langer Tipp','Motor',?,?,?)", [implode("\\n", array_map(fn ($i) => "Zeile $i", range(1, 60))), $n, $n]);
q("INSERT INTO resets (make,model,kind,steps,created_at,updated_at) VALUES ('VW','Golf','Ölservice',?,?,?)", ["1. Zündung an\\n\\nTaste halten\\nZündung aus\\nFertig", $n, $n]);`);
const php = spawn('php', ['-S', 'localhost:8130', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')], detached: true });
const ok = (n) => console.log('ok  ' + n);

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  const errors = [];
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const page = async (o) => { const p = await (await browser.newContext({ locale: 'de-DE', ...o })).newPage(); p.setDefaultTimeout(8000); p.on('pageerror', (e) => errors.push(e.message)); return p; };
    const tv = await page({ viewport: { width: 1920, height: 1080 } });
    const seen = []; // alles, was je beim Fernseher ankommt
    tv.on('response', async (r) => { if (r.url().includes('p=tv')) seen.push(await r.text().catch(() => '')); });
    const shot = async (p, n) => { if (shots) await p.screenshot({ path: path.join(shots, `t-${n}.png`) }); };
    const show = (t) => tv.locator(`#bild:has-text("${t}")`).waitFor();

    // Koppeln: Der QR-Code führt über die Anmeldung zurück zur Freigabe
    await tv.goto(base + '?p=tv'); await show('Fernseher koppeln'); await shot(tv, 'koppeln');
    const code = (await tv.locator('.tv-code').innerText()).trim();
    assert.match(code, /^[2-9A-Z]{4}-[2-9A-Z]{4}$/);
    await tv.reload(); assert.equal((await tv.locator('.tv-code').innerText()).trim(), code, 'Neuladen behält den Code');
    const [ck] = await tv.context().cookies(); assert(ck.httpOnly && ck.sameSite === 'Strict' && ck.value.length === 64);
    assert(!db("echo json_encode([rows('SELECT * FROM pairings')]);").includes(ck.value), 'Geheimnis nur als Hash');
    const m = await page({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, deviceScaleFactor: 2 });
    await m.goto(base + '?p=koppeln&c=' + code.replace('-', '')); await m.waitForSelector('[name=username]');
    await m.fill('[name=username]', 'azubi'); await m.fill('[name=password]', PW); await m.click('button:text-is("Anmelden")');
    await authenticator(m); await m.click('button:text("Passkey einrichten")'); await m.click('text=Ich habe die Codes gesichert');
    await m.waitForSelector('text=Geben Sie nur frei'); assert.equal((await m.locator('.paircode').innerText()).trim(), code); await shot(m, 'freigeben');
    assert.equal(db("echo val('SELECT COUNT(*) FROM screens');"), '0', 'Aufruf allein koppelt nicht');
    await m.click('text=Freigeben'); await m.waitForURL(/p=fernseher&id=1/);
    await show('Heute'); await show('Reifen wechseln');
    db(`foreach (range(1, 9) as $i) q("INSERT INTO appointments (date,start,until,title,kind,guest,status,created_at,updated_at) VALUES (?,'07:00','07:30','Test','Service','G',?,'x','x')", [date('Y-m-d'), $i < 3 ? 'Erledigt' : 'Geplant']);`);
    await show('und 2 weitere'); assert.equal(await tv.locator('.tv-plan li').count(), 7); assert.equal(await tv.locator('#lage').innerText(), '');
    assert(await tv.evaluate(() => { const b = document.querySelector('#bild').getBoundingClientRect(); return document.querySelector('.tv-idle section').getBoundingClientRect().bottom <= b.bottom && document.querySelector('.tv-qr').getBoundingClientRect().bottom <= b.bottom; }), 'Tagesplan passt auf den Bildschirm');
    await shot(tv, 'ruhebild'); db(`q("DELETE FROM appointments WHERE title = 'Test'");`);
    await m.goto(base + '?p=koppeln&c=' + code); assert.match(await m.locator('main').innerText(), /gilt nicht oder ist abgelaufen/);
    ok('Koppeln mit Anmeldung, Code gilt nur einmal, Ruhebild');

    // Arbeitsansicht und Checkliste
    await m.goto(base + '?p=termin&id=1'); await m.click('text=+ Punkte hinzufügen'); await m.click('text=Vorlage „Service“ laden');
    await m.fill('#punkte', 'Öl ablassen\n\nFilter ersetzen\n  Radschrauben   prüfen '); await m.click('button:text-is("Hinzufügen")');
    await m.waitForSelector('.tick'); assert.equal(await m.locator('.tick').count(), 3);
    await m.click('text=Auf Fernseher zeigen'); await m.waitForURL(/fernseher&id=1/);
    await show('Golf VII'); await show('Checkliste 0 / 3'); assert.equal(await tv.locator('.plate').innerText(), 'HGW M 201');
    const nav = m.url(); let loads = 0; m.on('framenavigated', () => { loads++; });
    await m.click('.tick:has-text("Filter")'); await show('Checkliste 1 / 3'); assert.equal(await tv.locator('.tv-checks .done').innerText(), 'Filter ersetzen');
    await m.waitForSelector('.done:has-text("Azubi")'); await shot(m, 'fernbedienung'); await shot(tv, 'arbeit');
    await m.click('.tick:has-text("Filter")'); await show('Checkliste 0 / 3'); await m.click('.tick:has-text("Öl")'); await show('Checkliste 1 / 3');
    assert.equal(loads, 0, 'Fernbedienung lädt nicht neu'); assert.equal(m.url(), nav);
    assert.match(await tv.locator('#bild').innerText(), /<b>Achtung<\/b>/, 'Text wird nicht als HTML gedeutet');
    await m.goto(base + '?p=formular&typ=eintrag&zu=1&termin=1'); assert.equal(await m.inputValue('[name=description]'), 'Öl ablassen');
    ok('Arbeitsansicht, Checkliste vom Handy abhaken, Übernahme in die Historie');

    // Schritt für Schritt
    await m.goto(base + '?p=reset&id=1'); await m.click('text=Auf Fernseher zeigen'); await show('Zündung an');
    const now = (t) => tv.locator(`.tv-steps .now:text-is("${t}")`).waitFor();
    await now('Zündung an'); await m.click('text=Weiter ›'); await now('Taste halten'); await shot(tv, 'schritte');
    await m.click('text=Weiter ›'); await now('Zündung aus'); await m.click('text=Weiter ›'); await now('Fertig'); await m.waitForSelector('text=Schritt 4 von 4');
    assert(await m.locator('button:text("Weiter ›")').isDisabled()); await m.click('text=‹ Zurück'); await now('Zündung aus');
    const size = () => tv.locator('.tv-steps').evaluate((e) => parseFloat(getComputedStyle(e).fontSize)); const s0 = await size();
    await m.click('text=Größer'); await tv.waitForFunction((s) => parseFloat(getComputedStyle(document.querySelector('.tv-steps')).fontSize) > s * 1.1, s0);
    // Gegliederte Anleitung: Unterpunkte bleiben beim Schritt
    const oldSteps = db("echo val('SELECT steps FROM resets WHERE id = 1');"), put = (t) => db(`q('UPDATE resets SET steps = json_extract(?, \\'$\\') WHERE id = 1', ['${JSON.stringify(t)}']);`);
    put('Schalttafeleinsatz 17\n-> Anpassung\n## Werte\nFilter: WIV\n-> Zeit ab Inspektion -> 0\n! Zündung an lassen\nFilter: FIX'); await m.goto(base + '?p=reset&id=1'); await m.click('text=Auf Fernseher zeigen'); await show('Filter: FIX'); await m.waitForSelector('text=Schritt 1 von 3'); await m.click('text=Weiter ›'); await tv.waitForSelector('.now:has-text("Zeit ab Inspektion"):has(.care)'); await shot(tv, 'gegliedert'); put(oldSteps);
    // Langer Tipp: Seitenzahl kommt vom Fernseher, letzte Zeile ist erreichbar
    await m.goto(base + '?p=tipp&id=1'); await m.click('text=Auf Fernseher zeigen'); await show('Zeile 60'); await m.waitForSelector('text=/Seite 1 von [2-9]/'); await shot(tv, 'tipp');
    for (let i = 0; i < 12 && !(await m.locator('button:text("Weiter ›")').isDisabled()); i++) { await m.click('text=Weiter ›'); await m.waitForSelector(`text=Seite ${i + 2} von`); }
    await tv.waitForFunction(() => { const b = document.querySelector('#bild'); return b.scrollTop + b.clientHeight >= b.scrollHeight - 4; });
    assert(await m.locator('button:text("Weiter ›")').isDisabled());
    ok('Schritte und Seiten blättern, Schriftgröße');

    // Foto: verkleinert, ohne Aufnahmeort, nur für diesen Fernseher, nach dem Ausblenden weg
    const jpg = Buffer.from(await m.evaluate(() => { const c = document.createElement('canvas'); c.width = 3000; c.height = 2000; const x = c.getContext('2d'); x.fillStyle = '#c33'; x.fillRect(0, 0, 3000, 2000); x.fillStyle = '#fff'; x.fillRect(1000, 600, 1000, 800); return c.toDataURL('image/jpeg').split(',')[1]; }), 'base64');
    const exif = Buffer.concat([jpg.subarray(0, 2), Buffer.from([0xff, 0xe1, 0, 20]), Buffer.from('Exif\0\0GPSGEHEIM123'), jpg.subarray(2)]);
    await m.locator('[type=file]').setInputFiles({ name: 'a.jpg', mimeType: 'image/jpeg', buffer: exif });
    await tv.waitForFunction(() => document.querySelector('.tv-photo')?.naturalWidth > 0); await shot(tv, 'foto');
    assert.equal(await tv.locator('.tv-photo').evaluate((i) => i.naturalWidth), 1920); assert.equal(photos().length, 1);
    assert(!fs.readFileSync(path.join(data, 'tvfotos', photos()[0])).includes('GPSGEHEIM'));
    const src = await tv.locator('.tv-photo').evaluate((i) => i.src);
    assert.equal((await m.request.get(src)).status(), 404, 'Foto nur für den Fernseher');
    await m.locator('[type=file]').setInputFiles({ name: 'b.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('kein Bild') }); await m.waitForSelector('text=lässt sich nicht öffnen');
    const csrf = await m.locator('[name=csrf]').first().inputValue();
    await m.request.post(base + '?p=fernseher&id=1', { multipart: { csrf, aktion: 'foto', foto: { name: 'x.php', mimeType: 'image/jpeg', buffer: Buffer.from('<?php echo 1;') } } });
    assert.equal(photos().length, 1); assert(photos()[0].endsWith('.jpg'));
    await m.reload(); await m.click('text=Ausblenden'); await show('Heute'); assert.equal(photos().length, 0); assert.equal((await tv.request.get(src)).status(), 404);
    ok('Foto verkleinert, ohne Ortsdaten, nach dem Ausblenden gelöscht');

    // Zeitablauf und gelöschte Einträge
    await m.goto(base + '?p=fahrzeug&id=1'); await m.click('text=Auf Fernseher zeigen'); await show('Golf VII'); await show('Checkliste 1 / 3');
    db("q('UPDATE screens SET changed_at = changed_at - 3599');"); await tv.waitForTimeout(400); db("q('UPDATE screens SET changed_at = changed_at - 5');"); await show('Heute');
    await m.goto(base + '?p=tipp&id=1'); await m.click('text=Auf Fernseher zeigen'); await show('Zeile 1'); db("q('DELETE FROM tips');"); await show('Heute');
    ok('Zurück zum Ruhebild nach Ablauf und bei gelöschten Einträgen');

    // Datenschutz und Rechte
    assert(seen.length > 20); for (const w of ['Kundenname', 'Geheimer', 'Firmageheim', '999888', 'Notizgeheim', 'Autogeheim', 'Terminnotizgeheim', 'Gastgeheim', 'Beschreibunggeheim', 'WVWZZZ']) assert(!seen.join().includes(w), 'Auf dem Fernseher: ' + w);
    for (const u of ['?p=kunden', '?p=fahrzeug&id=1', '?p=fernseher&id=1', '?p=start']) assert.match((await tv.request.get(base + u)).url(), /p=anmelden/, 'Fernseher hat keinen Zugang: ' + u);
    assert.equal((await tv.request.post(base + '?p=fernseher&id=1', { form: { aktion: 'aus' } })).status(), 403);
    assert.equal((await m.request.post(base + '?p=verwaltung', { form: { csrf, aktion: 'fernseher', id: 1 } })).status(), 403);
    for (const o of [{}, { form: { csrf } }]) assert.equal((await m.request.fetch(base + '?p=fernseherweg&id=1', { method: o.form ? 'POST' : 'GET', ...o })).status(), 403, 'Löschen nur für Admins');
    await m.request.post(base + '?p=fernseher&id=1', { form: { csrf, aktion: 'zeigen', art: 'kunde', ziel: 1 } }); assert.notEqual(db("echo val('SELECT show_kind FROM screens');"), 'kunde');
    const sessions = fs.readdirSync(path.join(data, 'sessions')).length; await tv.waitForTimeout(3500); assert.equal(fs.readdirSync(path.join(data, 'sessions')).length, sessions, 'Abfragen legen keine Sitzungen an');
    ok('Keine Kundendaten auf dem Fernseher, keine weiteren Rechte');

    // Zweiter Fernseher bleibt unabhängig, Verwaltung sperrt
    let tv2 = await page({ viewport: { width: 1280, height: 720 } }); await tv2.goto(base + '?p=tv');
    await m.goto(base + '?p=fernseher'); await m.fill('[name=c]', (await tv2.locator('.tv-code').innerText()).toLowerCase()); await m.click('text=Weiter');
    await m.fill('[name=name]', 'hebebühne 1'); await m.click('text=Freigeben'); await m.waitForSelector('text=Diesen Namen gibt es schon'); await m.fill('[name=name]', 'Annahme'); await m.click('text=Freigeben'); await m.waitForURL(/id=2/);
    await m.goto(base + '?p=reset&id=1'); await m.click('.cast summary'); await m.click('.cast button:text("Hebebühne 1")'); await show('Zündung an'); await tv2.waitForTimeout(2000); assert.match(await tv2.locator('#bild').innerText(), /Heute/);
    const c = await page({ deviceScaleFactor: 2 }); await c.goto(base); await c.fill('[name=username]', 'chef'); await c.fill('[name=password]', PW); await c.click('button:text-is("Anmelden")'); await enroll(c);
    await c.goto(base + '?p=verwaltung'); await c.click('summary:has-text("Annahme")'); const f = c.locator('details[open]'); await f.locator('[name=plan]').selectOption('0'); await f.locator('[name=idle_min]').selectOption('30'); await f.locator('button:text-is("Speichern")').click();
    await tv2.waitForFunction(() => !document.querySelector('#bild').innerText.includes('Heute')); await shot(tv2, 'ruhebild-ohne-plan');

    // Design: jeder Mitarbeiter, je Bildschirm, nur Werte aus der Liste
    await m.goto(base + '?p=fernseher&id=2'); assert.equal(await m.locator('text=Bildschirm löschen').count(), 0); await m.click('text=Design anpassen'); await shot(m, 'design');
    await m.check('[name=theme][value=hell]'); await m.check('[name=accent][value=orange]'); await m.check('[name=size][value=gross]'); const own = 'Teamsitzung am Freitag um 16 Uhr <b>im</b> Büro, bitte alle Aufträge mitbringen!'; await m.fill('[name=text]', own); await m.click('button:text-is("Speichern")');
    await tv2.waitForFunction((t) => document.body.className === 'theme-hell accent-orange' && document.querySelector('.tv-own')?.textContent === t, own);
    db("q('UPDATE screens SET plan = 1');"); await tv2.locator('#bild:has-text("Heute")').waitFor();
    await m.locator('[type=file]').setInputFiles({ name: 'a.jpg', mimeType: 'image/jpeg', buffer: exif }); await m.waitForSelector('text=Bild entfernen');
    await tv2.waitForFunction(() => document.querySelector('.tv-bg')?.naturalWidth === 1920);
    assert(await tv2.evaluate(() => { const b = document.querySelector('#bild').getBoundingClientRect(); const idle = document.querySelector('.tv-idle'); /* in allen vier Stellungen */ return [0, 1, 2, 3].every((n) => { idle.className = `tv-idle shift-${n}`; return [...document.querySelectorAll('.tv-now, .tv-idle section')].every((e) => { const r = e.getBoundingClientRect(); return r.top >= b.top - 1 && r.bottom <= b.bottom + 1 && r.left >= 0 && r.right <= innerWidth - 20 && r.width > innerWidth * 0.25; }); }); }), 'Ruhebild passt'); await shot(tv2, 'design-hell');
    const bg = await tv2.locator('.tv-bg').evaluate((i) => i.src); assert.equal((await tv.request.get(bg)).status(), 404, 'Bild nur für diesen Fernseher'); assert(!db('echo val("SELECT data FROM screen_images");').includes('GPSGEHEIM'));
    assert.equal(await tv.evaluate(() => document.body.className), 'theme-petrol accent-tuerkis', 'Anderer Fernseher unverändert'); assert.equal(await tv.evaluate(() => getComputedStyle(document.querySelector('#bild')).cursor + getComputedStyle(document.documentElement).cursor), 'nonenone');
    // Kontrast aller Kombinationen: Text und Akzent mindestens 4,5 zu 1
    const weak = await tv.evaluate(() => { const lum = (c) => { const [r, g, b] = c.match(/\d+/g).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; }, out = []; const e = document.createElement('i'); for (const t of ['petrol', 'schwarz', 'blau', 'gruen', 'rot', 'hell']) for (const a of ['tuerkis', 'gelb', 'orange', 'gruen', 'rot', 'grau']) { e.className = `theme-${t} accent-${a}`; document.body.append(e); const col = (v) => { e.style.color = `var(--${v})`; return lum(getComputedStyle(e).color); }; const bg = t === 'petrol' ? lum('rgb(15,32,40)') : col('bg'); for (const v of ['ink', 'muted', 'dim', 'accent']) { const c = col(v), r = (Math.max(c, bg) + 0.05) / (Math.min(c, bg) + 0.05); if (r < 4.5) out.push(`${t}/${a}/${v} ${r.toFixed(1)}`); } } e.remove(); return out; }); assert.deepEqual(weak, []);
    const c2 = await m.locator('[name=csrf]').first().inputValue(); await m.request.post(base + '?p=fernseherdesign&id=2', { form: { csrf: c2, aktion: 'design', theme: 'x" onload="', accent: 'rot', size: 'normal' } }); assert.match(db("echo val('SELECT design FROM screens WHERE id = 2');"), /"theme":"hell"/);
    await m.goto(base + '?p=fernseherdesign&id=2'); await m.click('text=Bild entfernen'); await tv2.waitForFunction(() => !document.querySelector('.tv-bg'));
    await m.uncheck('[name=clock]'); await m.uncheck('[name=qr]'); await m.fill('[name=text]', ''); await m.click('button:text-is("Speichern")'); await tv2.waitForFunction(() => !document.querySelector('.tv-now') && document.querySelector('.tv-idle section'));
    await m.click('text=Standard wiederherstellen'); await tv2.waitForFunction(() => document.body.className === 'theme-petrol accent-tuerkis' && document.querySelector('.tv-clock'));
    ok('Design je Fernseher durch jeden Mitarbeiter, Lesbarkeit, Hintergrundbild');

    // Neu starten und ausschalten: Dienst am Pi mit eigenem Schlüssel, Browser nennt nur die Prüfsumme
    const secret = 'ab'.repeat(32), sum = require('crypto').createHash('sha256').update(secret).digest('hex'), agent = async (k = secret) => (await fetch(base + '?p=tv&befehl=1', { headers: { 'X-Wis-Geraet': k } })).text();
    assert.equal(await agent(), 'unbekannt'); assert.equal(await agent(sum), 'unbekannt'); assert.equal(await agent(''), 'unbekannt');
    await m.goto(base + '?p=fernseher&id=2'); await m.waitForSelector('text=Steuerung noch nicht eingerichtet'); await shot(m, 'neustart-fehlt'); assert.equal(await m.locator('.power').count(), 0);
    const cs = await m.locator('[name=csrf]').first().inputValue(), order = (aktion, x = m) => x.request.post(base + '?p=fernseher&id=2', { form: { csrf: cs, aktion } }); await order('ausschalten'); assert.equal(db("echo val('SELECT command FROM screens WHERE id = 2');"), '', 'Ohne Dienst kein Befehl');
    await tv2.goto(base + `?p=tv&geraet=${sum}`); await tv2.waitForFunction(() => document.querySelector('.tv-clock')); assert.equal(await agent(), 'nichts'); assert.equal(await agent(sum), 'unbekannt', 'Prüfsumme ist kein Schlüssel');
    db("q('UPDATE screens SET created_at = ?', [now()]);"); await m.reload(); await m.click('.power summary:has-text("Neu starten")'); await m.click('text=Jetzt neu starten'); await m.waitForSelector('text=noch eine Minute warten'); assert.equal(await agent(), 'nichts'); db("q('UPDATE screens SET created_at = ?', [date('Y-m-d H:i:s', time() - 90)]);");
    await m.click('.hint a:text("Gerät neu starten")'); await m.click('.power summary:has-text("Ausschalten")'); await m.waitForSelector('text=Jetzt ausschalten'); await m.click('.power summary:has-text("Neu starten")'); await m.locator('.power').scrollIntoViewIfNeeded(); await shot(m, 'neustart'); const phone = m.viewportSize(); await m.setViewportSize({ width: 1280, height: 900 }); await m.locator('.power').scrollIntoViewIfNeeded(); await shot(m, 'neustart-pc'); await m.setViewportSize(phone); await m.click('text=Jetzt neu starten'); await m.waitForSelector('text=Das Gerät startet neu');
    await tv2.locator('#bild:has-text("Wird neu gestartet")').waitFor(); await shot(tv2, 'neustart-tv'); assert.equal(await agent(), 'neustart'); assert.equal(await agent(), 'nichts', 'Jeder Befehl nur einmal');
    db("q('UPDATE screens SET command_at = command_at - 26');"); await tv2.waitForFunction(() => document.querySelector('.tv-clock'));
    await order('ausschalten'); db("q('UPDATE screens SET command_at = command_at - 61');"); assert.equal(await agent(), 'nichts', 'Alte Befehle verfallen');
    await order('ausschalten'); assert.equal(await agent(), 'ausschalten'); db("q('UPDATE screens SET last_seen = last_seen - 100, command_at = command_at - 100');");
    db("q('UPDATE screens SET device_seen = device_seen - 100, last_seen = ? WHERE id = 2', [time()]);"); await m.goto(base + '?p=fernseher&id=2'); await m.waitForSelector('text=Steuerung auf dem Gerät meldet sich gerade nicht'); assert.equal(await m.locator('.power').count(), 0); db("q('UPDATE screens SET device_seen = ?, last_seen = last_seen - 100 WHERE id = 2', [time()]);");
    const p3 = await tv2.context().newPage(); await tv2.close(); db("q('UPDATE screens SET last_seen = last_seen - 100');"); await m.goto(base + '?p=fernseher&id=2'); await m.waitForSelector('text=Das Gerät wurde ausgeschaltet'); await p3.goto(base + '?p=tv'); tv2 = p3; await tv2.waitForFunction(() => document.querySelector('.tv-clock'));
    await fetch(base + '?p=fernseher&id=2', { method: 'POST', body: new URLSearchParams({ aktion: 'neustart' }), redirect: 'manual' }); assert.equal(db("echo val('SELECT command FROM screens WHERE id = 2');"), 'ausschalten', 'Nur angemeldet');
    ok('Neu starten und ausschalten, nur einmal, nur mit Schlüssel, verfällt');

    // Stand der Software: meldet das Gerät selbst, sichtbar in der Fernbedienung
    const report = (sum2, state, version = '1.16.0') => fetch(base + `?p=tv&update=stand&version=${version}&summe=${sum2}&meldung=${state}`, { headers: { 'X-Wis-Geraet': secret } }).then((r) => r.text());
    const soft = async () => { await m.goto(base + '?p=fernseher&id=2'); return m.locator('.software').innerText(); };
    assert.match(await soft(), /aktualisiert sich noch nicht selbst/); await m.locator('.software').scrollIntoViewIfNeeded(); await shot(m, 'software-fehlt');
    const want = (await report('a'.repeat(64), 'ok')).split(' ')[0]; assert.match(await soft(), /Version 1\.16\.0\. Die neue Fassung wird/);
    await report(want, 'probe'); assert.match(await soft(), /wird geprüft/); await report(want, 'ok'); assert.match(await soft(), /Version 1\.16\.0, aktuell/); await m.locator('.software').scrollIntoViewIfNeeded(); await shot(m, 'software');
    await report('a'.repeat(64), 'fehler'); assert.match(await soft(), /hat nicht geklappt/); await m.setViewportSize({ width: 1280, height: 900 }); await m.locator('.software').scrollIntoViewIfNeeded(); await shot(m, 'software-pc'); await m.setViewportSize(phone);
    await m.goto(base + '?p=fernseher'); assert.match(await m.locator('.row:has-text("Annahme")').innerText(), /Aktualisierung fehlgeschlagen/); await shot(m, 'software-liste');
    ok('Stand der Software auf dem Gerät');
    const old = (await tv.context().cookies())[0].value;
    await c.goto(base + '?p=fernseher'); await c.click('.row:has-text("Hebebühne 1")'); await c.click('text=Bildschirm löschen'); await shot(c, 'loeschen'); await c.click('text=Endgültig löschen'); await c.waitForSelector('text=wurde gelöscht'); await show('Fernseher koppeln');
    assert.notEqual((await tv.context().cookies())[0].value, old, 'Gesperrtes Gerät bekommt ein neues Geheimnis');
    assert.equal(db("echo val('SELECT COUNT(*) FROM screens'), val(\"SELECT COUNT(*) FROM audit WHERE entity = 'fernseher'\");"), '17');
    ok('Mehrere Fernseher, Einstellungen, Sperren');

    // Massenhafte Aufrufe ohne Kopplung werden begrenzt
    for (let i = 0; i < 14; i++) await fetch(base + '?p=tv'); assert(+db("echo val('SELECT COUNT(*) FROM pairings');") <= 10);
    // Server weg: Hinweis, nach einer Minute leer
    process.kill(-php.pid); await tv2.locator('#offline:not([hidden])').waitFor({ timeout: 6000 });
    await tv2.evaluate(() => { last -= 60000; }); await tv2.waitForFunction(() => document.querySelector('#bild').innerText.trim() === '');
    ok('Begrenzung neuer Kopplungen, Verhalten ohne Verbindung');
    assert.deepEqual(errors, []);
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS \[/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, errors, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP|WIS/.test(l)).slice(0, 8).join('\n'));
    if (shots) for (const [i, x] of browser.contexts().entries()) await x.pages()[0]?.screenshot({ path: path.join(shots, `t-fehler${i}.png`) }).catch(() => {});
  } finally {
    await browser.close(); try { process.kill(-php.pid); } catch {} fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
