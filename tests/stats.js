// Testet die Statistik und den Ausschluss von den Zu- und Absagen.
// Aufruf: node tests/stats.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-stat-'));
const shots = process.argv[2], base = 'http://localhost:8131/', PW = 'Schraube-Lampe-77';
if (shots) fs.mkdirSync(shots, { recursive: true });
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); mb_internal_encoding('UTF-8'); require '${root}/app/db.php'; ${code}`], { env, encoding: 'utf8' });
const ok = (n) => console.log('ok  ' + n);
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); foreach (['chef' => 'admin', 'leitung' => 'manager', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, '2020-01-01 00:00:00']);`);
const php = spawn('php', ['-S', 'localhost:8131', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => { const p = await (await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1280, height: 860 } })).newPage(); p.setDefaultTimeout(5000); p.on('console', (m) => m.type() === 'error' && /Content Security/.test(m.text()) && assert.fail(m.text())); await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await enroll(p); return p; };
    const [c, l, a] = [await login('chef'), await login('leitung'), await login('azubi')];
    const text = (p) => p.locator('main').innerText(), shot = async (p, n) => { if (shots) await p.screenshot({ path: path.join(shots, 's-' + n + '.png'), fullPage: true }); };
    const row = async (p, name) => (await p.locator(`table tr:has(td:text-is("${name}"))`).innerText()).split(/\s+/).slice(1).join(' ');
    const kpi = async (p, name) => (await p.locator(`.kpis .card:has-text("${name}")`).innerText()).split('\n').slice(1).join('|');

    // Leeres System
    await c.click('nav >> text=Statistik'); assert.match(await text(c), /Noch keine Daten/); assert.equal(await kpi(c, 'Termine'), '0|Vorjahr bis heute: 0');
    // 2024: 14 Arbeiten im März, 3 im Dezember, zehn Hersteller, eigene Schreibweisen
    db(`$n = '2024-03-01 10:00:00'; q("INSERT INTO customers (last_name,created_at,updated_at) VALUES ('A',?,?)", [$n, $n]); q("INSERT INTO customers (last_name,created_at,updated_at) VALUES ('B','2023-12-31 23:59:59',?)", [$n]);
      foreach (['VW','vw','Opel','Ford','Audi','BMW','Seat','Fiat','Kia','Mazda','<b>X</b>','Mini'] as $i => $m) { q('INSERT INTO vehicles (customer_id,make,created_at,updated_at) VALUES (1,?,?,?)', [$m, $n, $n]); q("INSERT INTO history (vehicle_id,date,kind,title,created_at,updated_at) VALUES (?,'2024-03-31','Service','x',?,?)", [$i + 1, $n, $n]); }
      foreach (['2024-03-01','2024-03-02','2024-12-31','2024-12-30','2024-12-29'] as $d) q("INSERT INTO history (vehicle_id,date,kind,title,created_at,updated_at) VALUES (1,?,'Reparatur','x',?,?)", [$d, $n, $n]);
      foreach ([['2024-03-04','Geplant'],['2024-03-05','Erledigt'],['2024-03-09','Erledigt'],['2024-03-11','Abgesagt']] as [$d, $s]) q("INSERT INTO appointments (date,start,until,title,kind,status,customer_id,created_at,updated_at) VALUES (?,'08:00','09:00','x','Service',?,1,?,?)", [$d, $s, $n, $n]);`);
    await a.goto(base + '?p=statistik&jahr=2024'); await shot(a, 'jahr');
    assert.equal(await kpi(a, 'Eingetragene Arbeiten'), '17|Vorjahr: 0'); assert.equal(await kpi(a, 'Bearbeitete Fahrzeuge'), '12|Vorjahr: 0'); assert.equal(await kpi(a, 'Termine'), '3|Vorjahr: 0'); assert.equal(await kpi(a, 'Neue Kunden'), '1|Vorjahr: 1');
    const nums = (t) => a.locator(`.chart:has(h2:text-is("${t}")) li b`).allInnerTexts(), labels = (t) => a.locator(`.chart:has(h2:text-is("${t}")) li > span`).allInnerTexts();
    assert.equal((await nums('Arbeiten je Monat')).join(), '0,0,14,0,0,0,0,0,0,0,0,3'); assert.equal((await nums('Termine je Monat')).join(), '0,0,3,0,0,0,0,0,0,0,0,0');
    assert.equal((await nums('Arbeiten nach Hersteller')).length, 9); assert.equal((await nums('Arbeiten nach Hersteller')).reduce((x, y) => x + +y, 0), 17); assert.equal((await nums('Arbeiten nach Hersteller'))[0], '7', 'VW und vw zusammen'); assert.equal((await labels('Arbeiten nach Hersteller')).at(-1), 'Weitere');
    assert.equal((await labels('Termine nach Wochentag')).join(), 'Montag,Dienstag,Mittwoch,Donnerstag,Freitag,Samstag'); assert.equal((await nums('Termine nach Wochentag')).join(), '1,1,0,0,0,1');
    assert.equal((await nums('Termine nach Status')).join(), '2,1,1');
    const bars = await a.locator('.chart:has(h2:text-is("Arbeiten je Monat")) rect').evaluateAll((r) => r.map((x) => +x.getAttribute('height'))); assert(bars[2] > bars[11] * 3 && bars[0] === 0);
    for (const y of ['x', '1999', '2999', "2024'", '-1']) { await a.goto(base + '?p=statistik&jahr=' + encodeURIComponent(y)); assert.equal(await a.locator('.calbar h2').innerText(), String(new Date().getFullYear())); }
    assert.equal((await fetch(base + '?p=statistik', { redirect: 'manual' })).status, 303);
    ok('Kennzahlen, Monate, Ranglisten, Jahreswahl');

    // Antworten: vor Einführung nicht gezählt, Mitarbeiter sehen nur sich
    const y = new Date().getFullYear();
    db(`$t = date('Y-m-d'); q("UPDATE settings SET value = ? WHERE key = 'attendance_since'", [$t]); foreach ([[$t,1],[$t,1],[$t,3],[date('Y-m-d', strtotime('-1 day')),1]] as $i => [$d, $u]) { q("INSERT INTO appointments (date,start,until,title,kind,customer_id,created_by,created_at,updated_at) VALUES (?,'08:00','09:00',?,'Service',1,?,?,?)", [$d, "T$i", $u, now(), now()]); }
      q("INSERT INTO attendance SELECT id, 3, 1, date || ' ' || start || ' ' || until, now FROM (SELECT *, 'x' AS now FROM appointments WHERE title = 'T0')"); q("INSERT INTO attendance SELECT id, 2, 0, date || ' ' || start || ' ' || until, 'x' FROM appointments WHERE title = 'T0'"); q("INSERT INTO attendance SELECT id, 3, 1, 'verschoben', 'x' FROM appointments WHERE title = 'T1'");`);
    await a.goto(base + '?p=statistik'); assert.equal(await row(a, 'Azubi'), '2 1 0 1'); assert.equal(await a.locator('tbody tr').count(), 1); assert.match(await text(a), /Meine Zu- und Absagen/);
    await l.goto(base + '?p=statistik'); assert.equal(await l.locator('tbody tr').count(), 3); assert.equal(await row(l, 'Leitung'), '3 0 1 2'); assert.equal(await row(l, 'Chef'), '1 0 0 1'); await shot(l, 'antworten');
    ok('Antworten je Person, nur eigene Zahlen für Mitarbeiter');

    // Ausschließen
    const id = db("echo val(\"SELECT id FROM appointments WHERE title = 'T0'\");"), turl = base + '?p=termin&id=' + id, cls = async (p) => { await p.goto(base + '?p=termine'); return (await p.locator(`.slot[href$="id=${id}"]`).getAttribute('class')); };
    assert.equal(await cls(a), 'slot yes'); assert.equal(await cls(c), 'slot mixed');
    await c.goto(base + '?p=verwaltung'); await c.click('summary:has-text("leitung")'); await c.locator('details[open] [name=attends]').selectOption('0'); await shot(c, 'verwaltung'); await c.locator('details[open] button:text-is("Speichern")').click(); await c.waitForSelector('text=Ohne Zu-/Absagen');
    assert.equal(await cls(c), 'slot yes', 'Antwort zählt nicht mehr'); assert.equal(await cls(l), 'slot yes', 'Ausgeschlossene sehen den Gesamtstand');
    await l.goto(turl); assert.equal(await l.locator('.btn.yes').count(), 0); assert(!/Leitung/.test(await l.locator('.answers').innerText()));
    const csrf = await l.locator('[name=csrf]').first().inputValue(); await l.request.post(turl, { form: { csrf, aktion: 'zusage' } }); assert.equal(db('echo val("SELECT answer FROM attendance WHERE user_id = 2");'), '0', 'Direkter Aufruf ändert nichts');
    await l.goto(base + '?p=statistik'); assert.equal(await l.locator('tbody tr').count(), 2);
    const cc = await c.locator('[name=csrf]').first().inputValue(); await c.request.post(base + '?p=verwaltung', { form: { csrf: cc, aktion: 'benutzer', id: '2', name: 'Leitung', role: 'manager', active: '1' } }); assert.equal(db('echo val("SELECT attends FROM users WHERE id = 2");'), '0', 'Fehlende Angabe ändert nichts');
    await c.goto(base + '?p=verwaltung'); await c.click('summary:has-text("leitung")'); await c.locator('details[open] [name=attends]').selectOption('1'); await c.locator('details[open] button:text-is("Speichern")').click(); await c.waitForLoadState(); assert.equal(await cls(c), 'slot mixed', 'Alte Antwort gilt wieder');
    // Alle ausgeschlossen: Bereich verschwindet
    db("q('UPDATE users SET attends = 0');"); await c.goto(turl); assert.equal(await c.locator('.answers').count(), 0); await c.goto(base + '?p=statistik'); assert.equal(await c.locator('table').count(), 0);
    ok('Benutzer von den Zu- und Absagen ausschließen und wieder aufnehmen');
    // Getrennte Zahlen: Löschen von Kunden, Fahrzeugen und alten Terminen ändert nichts, Korrekturen schon
    db("q('UPDATE users SET attends = 1');"); const all = () => db("foreach (['stat_work' => 'id,date,kind,car,make', 'stat_dates' => 'id,date,status', 'stat_customers' => 'id,date', 'stat_answers' => 'appointment_id,user_id,answer'] as $t => $c) echo $t, json_encode(array_map('array_values', rows(\"SELECT $c FROM $t ORDER BY 1,2\")));");
    const page = async () => { await a.goto(base + '?p=statistik&jahr=2024'); return (await text(a)).replace(/Eingetragene/, ''); }, full = all(), seen = await page(); await l.goto(base + '?p=statistik'); const answers = await l.locator('tbody').innerText();
    db(`q("UPDATE appointments SET created_at = '2024-01-01 08:00:00'"); q("DELETE FROM vehicles WHERE id = 2"); q('DELETE FROM customers'); q('DELETE FROM appointments');`); assert.equal(db("echo val('SELECT COUNT(*) FROM history'), val('SELECT COUNT(*) FROM attendance'), val('SELECT COUNT(*) FROM vehicles');"), '000');
    assert.equal(all(), full); assert.equal(await page(), seen); await l.goto(base + '?p=statistik'); assert.equal(await l.locator('tbody').innerText(), answers);
    assert(!/last_name|plate|title/.test(db("echo json_encode(rows(\"SELECT sql FROM sqlite_master WHERE type = 'table' AND name LIKE 'stat_%'\"));")));
    // Über die Oberfläche: anlegen, ändern, löschen
    db(`$o = '2025-01-01 08:00:00'; q("INSERT INTO customers (id,last_name,created_at,updated_at) VALUES (50,'Alt',?,?)", [$o, $o]); q("INSERT INTO vehicles (id,customer_id,make,created_at,updated_at) VALUES (50,50,'Opel',?,?)", [$o, $o]);`);
    const work = () => db("echo json_encode(rows('SELECT date, kind, make FROM stat_work WHERE car = 50 ORDER BY id'));"), add = async () => { await c.goto(base + '?p=formular&typ=eintrag&zu=50'); await c.selectOption('[name=kind]', 'Service'); await c.fill('[name=title]', 'Öl'); await c.fill('[name=date]', '2025-05-05'); await c.click('button:text-is("Speichern")'); await c.waitForURL(/p=fahrzeug/); };
    await add(); await add(); assert.equal(JSON.parse(work()).length, 2);
    const hid = db("echo val('SELECT MAX(id) FROM history');"); await c.goto(base + '?p=formular&typ=eintrag&id=' + hid); await c.fill('[name=date]', '2025-06-06'); await c.click('button:text-is("Speichern")'); await c.waitForURL(/p=fahrzeug/); assert.match(work(), /2025-05-05.*2025-06-06/);
    db("q(\"UPDATE vehicles SET make = 'Kia' WHERE id = 50\");"); assert.equal(work().match(/Kia/g).length, 2);
    await c.goto(base + '?p=loeschen&typ=eintrag&id=' + hid); await c.click('text=Endgültig löschen'); await c.waitForURL(/p=fahrzeug/); assert.equal(JSON.parse(work()).length, 1, 'Einzeln gelöschte Arbeit ist eine Korrektur');
    await c.goto(base + '?p=loeschen&typ=kunde&id=50'); await c.click('text=Endgültig löschen'); await c.waitForURL(/p=kunden/); assert.equal(JSON.parse(work()).length, 1); assert.equal(db("echo val('SELECT COUNT(*) FROM stat_customers WHERE id = 50');"), '1');
    db(`q("INSERT INTO customers (id,last_name,created_at,updated_at) VALUES (51,'Heute',?,?)", [now(), now()]); q('DELETE FROM customers WHERE id = 51'); foreach ([['2099-01-01','2025-01-01'],['2025-02-02','2025-01-01'],['2025-02-02',now()]] as $i => [$d, $at]) { q("INSERT INTO appointments (id,date,start,until,title,kind,created_at,updated_at) VALUES (?,?,'08:00','09:00','x','Service',?,?)", [900 + $i, $d, $at, $at]); q('DELETE FROM appointments WHERE id = ?', [900 + $i]); }`);
    assert.equal(db("echo val('SELECT COUNT(*) FROM stat_customers WHERE id = 51'), '|', val('SELECT group_concat(id) FROM stat_dates WHERE id >= 900');"), '0|901');
    // Nach drei Jahren verschwinden die Antworten je Person, die Zahl der Termine bleibt
    db(`q("INSERT INTO appointments (id,date,start,until,title,kind,customer_id,created_by,created_at,updated_at) VALUES (950,'2021-02-02','08:00','09:00','x','Service',NULL,1,'2021-01-01','2021-01-01')"); q("INSERT INTO attendance VALUES (950,2,1,'2021-02-02 08:00 09:00','x')"); cleanup();`); assert.equal(db("echo val('SELECT COUNT(*) FROM stat_answers WHERE appointment_id = 950'), val('SELECT COUNT(*) FROM stat_dates WHERE id = 950 AND creator IS NULL'), val('SELECT COUNT(*) FROM appointments WHERE id = 950');"), '010');
    ok('Statistik bleibt beim Löschen gleich, Korrekturen wirken, Antworten je Person verfallen');
    assert.equal(y, new Date().getFullYear());
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP |WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
