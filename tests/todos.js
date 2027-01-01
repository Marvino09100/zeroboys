// Testet die Vormerkungen ohne festen Termin.
// Aufruf: node tests/todos.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-todo-'));
const shots = process.argv[2], base = 'http://localhost:8134/', PW = 'Schraube-Lampe-77';
if (shots) fs.mkdirSync(shots, { recursive: true });
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); mb_internal_encoding('UTF-8'); require '${root}/app/db.php'; ${code}`], { env, encoding: 'utf8' });
const ok = (n) => console.log('ok  ' + n);
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); foreach (['chef' => 'admin', 'leitung' => 'manager', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, '2020-01-01 00:00:00']);`);
const php = spawn('php', ['-S', 'localhost:8134', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => { const p = await (await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1280, height: 860 } })).newPage(); p.setDefaultTimeout(5000); p.on('console', (m) => m.type() === 'error' && /Content Security/.test(m.text()) && assert.fail(m.text())); await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await enroll(p); return p; };
    const [c, l, a] = [await login('chef'), await login('leitung'), await login('azubi')];
    const text = (p) => p.locator('main').innerText(), shot = async (p, n) => { if (shots) await p.screenshot({ path: path.join(shots, 'v-' + n + '.png'), fullPage: true }); };
    const row = async (p, name) => (await p.locator(`table tr:has(td:text-is("${name}"))`).innerText()).split(/\s+/).slice(1).join(' ');
    const kpi = async (p, name) => (await p.locator(`.kpis .card:has-text("${name}")`).innerText()).split('\n').slice(1).join('|');

    const save = (p) => p.click('button:text-is("Speichern")'), rows = (p) => p.locator('.todos .row strong').allInnerTexts(), day = (n) => db(`echo date('Y-m-d', strtotime('${n} days'));`);
    const todo = (id) => db(`$t = row('SELECT * FROM todos WHERE id = ${id}'); echo $t['done_at'] === null ? 'offen' : 'erledigt', '|', $t['appointment_id'];`);
    db(`$n = now(); q("INSERT INTO customers (last_name,phone,created_at,updated_at) VALUES ('Muster','0151 123',?,?)", [$n, $n]); q("INSERT INTO vehicles (customer_id,make,model,plate,created_at,updated_at) VALUES (1,'Volkswagen','Golf VII','HGW M 201',?,?)", [$n, $n]);`);

    // Ohne Kunde und ohne Frist, direkt von der Startseite
    await a.goto(base); assert.match(await text(a), /Nichts vorgemerkt/); await a.click('text=+ Vormerken'); await save(a); assert.match(await text(a), /Was ist zu tun\? ist erforderlich/); assert.doesNotMatch(await text(a), /Kunden auswählen oder/);
    await a.fill('[name=title]', 'Bremsenreiniger <b>bestellen</b>'); await save(a); await a.waitForURL(/p=vormerkung&id=1/); assert.match(await text(a), /Bremsenreiniger <b>bestellen<\/b>/); assert.equal(await a.locator('.danger').count(), 0, 'Mitarbeiter löschen nicht');
    // Mit Fahrzeug und Frist, Suche wie beim Termin
    await a.goto(base + '?p=formular&typ=vormerkung'); await a.locator('#pick').pressSequentially('muster'); await a.click('.pick >> nth=0'); await a.fill('[name=title]', 'Zahnriemen wechseln'); await a.fill('[name=due]', day('+3')); await a.fill('[name=notes]', 'Kunde meldet sich'); await shot(a, 'formular'); await save(a); await a.waitForURL(/id=2/);
    await a.goto(base + '?p=fahrzeug&id=1'); await a.click('text=+ Vormerken'); assert.match(await a.locator('.picked').innerText(), /Muster.*Golf/); await a.fill('[name=title]', 'Querlenker'); await a.fill('[name=due]', day('-1')); await save(a); await a.waitForURL(/id=3/);
    await a.goto(base); assert.deepEqual(await rows(a), ['Querlenker', 'Zahnriemen wechseln', 'Bremsenreiniger <b>bestellen</b>']); assert.equal(await a.locator('.todos .late').count(), 1); assert.equal(await a.locator('.todos .soon').count(), 1); await shot(a, 'start');
    await a.goto(base + '?p=fahrzeug&id=1'); assert.equal((await rows(a)).length, 2); await shot(a, 'fahrzeug'); await a.goto(base + '?p=kunde&id=1'); assert.equal((await rows(a)).length, 2);
    await a.goto(base + '?p=erinnerungen'); assert.doesNotMatch(await text(a), /Querlenker/, 'Vormerkungen lösen keine Kundenerinnerung aus');
    ok('Vormerken mit und ohne Kunde, Anzeige auf Start, Kunde, Fahrzeug');

    // Termin daraus machen, Fehler im Formular verliert den Bezug nicht
    await a.goto(base + '?p=vormerkung&id=2'); await shot(a, 'vormerkung'); await a.click('text=Termin festlegen'); assert.equal(await a.inputValue('[name=title]'), 'Zahnriemen wechseln'); assert.equal(await a.inputValue('[name=notes]'), 'Kunde meldet sich'); assert.match(await a.locator('.picked').innerText(), /Golf/);
    await a.selectOption('[name=kind]', 'Reparatur'); await a.fill('[name=date]', day('+5')); await a.fill('[name=until]', '07:00'); await save(a); assert.match(await text(a), /nach dem Beginn/); await a.fill('[name=until]', '10:00'); assert.equal(todo(2), 'offen|'); await save(a); await a.waitForURL(/p=termin&id=1/); assert.equal(todo(2), 'erledigt|1');
    await a.goto(base + '?p=vormerkungen'); assert.deepEqual(await rows(a), ['Querlenker', 'Bremsenreiniger <b>bestellen</b>', 'Zahnriemen wechseln']); await shot(a, 'liste');
    // Absage öffnet sie wieder, Zurücknehmen schließt sie, ebenso über das Formular
    const state = async (s) => { await a.goto(base + '?p=termin&id=1'); await a.click(`button[value="${s}"]`); await a.waitForSelector('text=Status geändert'); };
    await state('Abgesagt'); assert.equal(todo(2), 'offen|1'); await a.goto(base + '?p=vormerkung&id=2'); assert.match(await text(a), /\(abgesagt\)/); await state('Geplant'); assert.equal(todo(2), 'erledigt|1'); await state('Erledigt'); assert.equal(todo(2), 'erledigt|1'); await state('Geplant');
    await a.goto(base + '?p=formular&typ=termin&id=1'); await a.selectOption('[name=status]', 'Abgesagt'); await save(a); await a.waitForURL(/p=termin&/); assert.equal(todo(2), 'offen|1'); await state('Geplant');
    // Geplanter Termin gelöscht: Arbeit ist wieder offen
    await l.goto(base + '?p=loeschen&typ=termin&id=1'); await l.click('text=Endgültig löschen'); await l.waitForURL(/termine/); assert.equal(todo(2), 'offen|');
    ok('Termin festlegen, absagen, löschen');

    // Erledigt, wieder öffnen, doppelt geklickt, Bearbeiten mit Konflikt
    await a.goto(base + '?p=vormerkung&id=1'); await l.goto(base + '?p=vormerkung&id=1'); await a.click('button:text-is("Erledigt")'); await a.waitForURL(/vormerkungen/); await l.click('button:text-is("Erledigt")'); await l.waitForURL(/vormerkungen/); assert.equal(todo(1), 'erledigt|'); assert.equal(db("echo val(\"SELECT COUNT(*) FROM audit WHERE action = 'Vormerkung: Erledigt'\");"), '1');
    await a.goto(base + '?p=formular&typ=termin&vormerkung=1'); assert.equal(await a.inputValue('[name=title]'), '', 'Erledigtes wird nicht übernommen');
    await a.goto(base + '?p=vormerkung&id=1'); await a.click('text=Wieder öffnen'); await a.waitForSelector('text=wieder offen'); assert.equal(todo(1), 'offen|');
    await a.goto(base + '?p=formular&typ=vormerkung&id=1'); await l.goto(base + '?p=formular&typ=vormerkung&id=1'); await a.fill('[name=title]', 'Reiniger'); await save(a); await a.waitForURL(/p=vormerkung&/); await l.fill('[name=title]', 'X'); await save(l); assert.match(await text(l), /inzwischen geändert/);
    assert.equal((await a.goto(base + '?p=loeschen&typ=vormerkung&id=1')).status(), 403); assert.equal((await a.goto(base + '?p=vormerkung&id=99')).status(), 404);
    await l.goto(base + '?p=loeschen&typ=vormerkung&id=1'); await l.click('text=Endgültig löschen'); await l.waitForURL(/vormerkungen/); assert.equal(db("echo val('SELECT COUNT(*) FROM todos');"), '2');
    ok('Erledigen, öffnen, bearbeiten, löschen');

    // Viele Einträge, Datenauskunft, Löschfristen, Kunde löschen
    db(`for ($i = 0; $i < 9; $i++) q("INSERT INTO todos (title,guest,created_at,updated_at) VALUES ('Nr $i','Frau Gast 0170',?,?)", [now(), now()]); q("UPDATE todos SET done_at = ? WHERE title = 'Nr 8'", [date('Y-m-d H:i:s', strtotime('-13 months'))]); q("UPDATE todos SET done_at = ? WHERE title = 'Nr 7'", [date('Y-m-d H:i:s', strtotime('-11 months'))]); cleanup();`);
    assert.equal(db("echo val('SELECT COUNT(*) FROM todos');"), '10'); await a.goto(base); assert.equal((await rows(a)).length, 6); await a.click('text=Alle 9 anzeigen'); assert.equal((await rows(a)).length, 10);
    const info = await l.request.get(base + '?p=datenauskunft&id=1'); assert.deepEqual((await info.json()).Vormerkungen.map((t) => t['Was ist zu tun?']), ['Zahnriemen wechseln', 'Querlenker']);
    await l.goto(base + '?p=loeschen&typ=kunde&id=1'); assert.match(await text(l), /0 Termin\(e\) und 2 Vormerkung\(en\)/); await l.click('text=Endgültig löschen'); await l.waitForURL(/kunden/); assert.equal(db("echo val('SELECT COUNT(*) FROM todos WHERE customer_id IS NOT NULL OR vehicle_id IS NOT NULL');"), '0');
    ok('Lange Liste, Datenauskunft, Löschfristen');
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP |WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
