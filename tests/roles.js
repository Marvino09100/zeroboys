// Testet die Rolle Manager und das Datenbank-Update auf drei Rollen (Stand 1.4.0 mit Bestandsdaten).
// Aufruf: node tests/roles.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-rollen-'));
const shots = process.argv[2], base = 'http://localhost:8128/', PW = 'Schraube-Lampe-77';
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code, file = `${root}/app/db.php`) => execFileSync('php', ['-r', `require '${file}'; require '${root}/app/auth.php'; ${code}`], { env, encoding: 'utf8' });
const counts = "foreach (['users','passkeys','recovery_codes','customers','vehicles','history','tips','resets','appointments','reminders','audit'] as $t) echo $t, val(\"SELECT COUNT(*) FROM $t\"), ' ';";
// Stand 1.4.0: dasselbe Schema ohne Schritt 5, mit abhängigen Daten in allen Tabellen
const old = path.join(data, 'db-alt.php'), source = fs.readFileSync(path.join(root, 'app/db.php'), 'utf8');
fs.writeFileSync(old, source.replace(/\n        5 => "[^"]*",\n        6 => "[^"]*",\n        7 => "[^"]*",\n        8 => "[^"]*",\n        9 => "[^"]*",\n[^\n]*\n        10 => "[^"]*",\n[^\n]*\n        11 => "[^"]*",/, ''));
const before = db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); $n = now();
foreach (['chef' => 'admin', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, $n]);
q("INSERT INTO passkeys (user_id,cred_id,public_key,rp_id,name,created_at) VALUES (2,'x','k','alt','Alt',?)", [$n]); q("INSERT INTO recovery_codes (user_id,hash) VALUES (2,'h')");
foreach (['A','B'] as $c) q('INSERT INTO customers (last_name,created_at,created_by,updated_at,updated_by) VALUES (?,?,2,?,2)', [$c, $n, $n]);
q("INSERT INTO vehicles (customer_id,make,model,created_at,created_by,updated_at) VALUES (1,'VW','Golf',?,2,?)", [$n, $n]);
q("INSERT INTO history (vehicle_id,date,kind,title,created_at,created_by,updated_at) VALUES (1,'2026-01-01','Service','Öl',?,2,?)", [$n, $n]);
q("INSERT INTO tips (title,category,body,created_at,updated_at) VALUES ('T','Motor','x',?,?)", [$n, $n]); q("INSERT INTO resets (make,model,kind,steps,created_at,updated_at) VALUES ('VW','Golf','Bremsen','x',?,?)", [$n, $n]);
q("INSERT INTO appointments (date,start,until,title,kind,customer_id,created_at,updated_at) VALUES ('2099-01-01','08:00','09:00','Termin','Service',2,?,?)", [$n, $n]);
q("INSERT INTO reminders (vehicle_id,due,way,at,user_id) VALUES (1,'hu:1','E-Mail',?,2)", [$n]); audit('Test', '', null, 2);
${counts}`, old);
assert(!db("echo val(\"SELECT sql FROM sqlite_master WHERE name = 'users'\");", old).includes('manager'));
// Neuer Prozess: hier läuft das Update
const after = db(`${counts} echo '|', val('PRAGMA user_version'), val('PRAGMA foreign_keys'), val('PRAGMA integrity_check'), count(rows('PRAGMA foreign_key_check')), val("SELECT name FROM users WHERE id = (SELECT created_by FROM history)");`);
const php = spawn('php', ['-S', 'localhost:8128', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });
const ok = (n) => console.log('ok  ' + n);

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    assert.match(before, /passkeys1 recovery_codes1 customers2/);
    assert.equal(after, before + '|111ok0Azubi');
    db("q('DELETE FROM passkeys'); q('DELETE FROM recovery_codes');");
    ok('Datenbank-Update: alle Daten und Verknüpfungen erhalten');
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => { const c = await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1280, height: 860 } }); const p = await c.newPage(); p.setDefaultTimeout(5000); await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await enroll(p); return p; };
    const [p, m] = [await login('chef'), await login('azubi')];
    const status = async (q, u, form) => (await (form ? q.request.post(base + u, { form, maxRedirects: 0 }) : q.request.get(base + u, { maxRedirects: 0 }))).status();
    const manage = ['kunde', 'fahrzeug', 'eintrag', 'tipp', 'reset', 'termin'].map((t) => `?p=loeschen&typ=${t}&id=1`).concat('?p=datenauskunft&id=1', '?p=loeschpruefung');
    for (const u of manage) assert.equal(await status(m, u), 403, 'Mitarbeiter ' + u);

    // Rolle vergeben, wirkt ohne neue Anmeldung
    await p.goto(base + '?p=verwaltung'); await p.click('summary:has-text("azubi")');
    await p.locator('details[open] [name=role]').selectOption('manager');
    if (shots) await p.screenshot({ path: path.join(shots, 'r-verwaltung.png') });
    await p.locator('details[open] button:text-is("Speichern")').click(); await p.waitForSelector('.tag:text-is("Manager")');
    assert.equal(await p.locator('summary:has-text("azubi") ~ form [name=role]').inputValue(), 'manager');
    for (const u of manage) assert.equal(await status(m, u), 200, 'Manager ' + u);
    ok('Manager darf Kunden, Autos, Historie, Tipps, Resets und Termine löschen, Datenauskunft und Löschprüfung');

    // Verwaltung bleibt zu, auch bei direkten Aufrufen
    await m.goto(base); assert.equal(await m.locator('a[href*="p=verwaltung"]').count(), 0);
    const csrf = await m.locator('[name=csrf]').first().inputValue();
    assert.equal(await status(m, '?p=verwaltung'), 403);
    for (const f of [{ aktion: 'benutzer', id: '2', name: 'Azubi', role: 'admin', active: '1' }, { aktion: 'neu', username: 'neu12', name: 'Neu', password: PW, role: 'admin' }, { aktion: 'werkstatt', shop: 'Gekapert' }]) assert.equal(await status(m, '?p=verwaltung', { csrf, ...f }), 403);
    assert.equal(await status(m, '?p=backup', { csrf }), 403); assert.equal(await status(m, '?p=rechtliches', { csrf, firma: 'x' }), 403);
    assert.equal(db("echo val(\"SELECT group_concat(role) FROM users\"), val(\"SELECT COUNT(*) FROM settings WHERE key IN ('shop','legal')\");"), 'admin,manager0');
    await m.goto(base + '?p=rechtliches'); assert.equal(await m.locator('main [name=firma]').count(), 0); assert.equal(await m.locator('text=Löschprüfung').count(), 1);
    ok('Verwaltung, Backup, Firmenangaben und eigene Rolle bleiben gesperrt');

    // Bearbeiten und Löschen über die Oberfläche
    await m.goto(base + '?p=formular&typ=tipp&id=1'); await m.fill('[name=title]', 'Neu'); await m.click('button:text-is("Speichern")'); await m.waitForURL(/[?]p=tipp&/);
    if (shots) await m.screenshot({ path: path.join(shots, 'r-manager.png') });
    for (const u of ['?p=tipp&id=1', '?p=reset&id=1', '?p=termin&id=1', '?p=kunde&id=1']) { await m.goto(base + u); await m.locator('.head a.danger').first().click(); await m.click('text=Endgültig löschen'); await m.waitForURL((x) => !x.search.includes('loeschen')); }
    assert.match(db(counts), /customers1 vehicles0 history0 tips0 resets0 appointments0/);
    assert.equal(db("echo val(\"SELECT COUNT(*) FROM audit WHERE action = 'Gelöscht' AND user_id = 2\"), val(\"SELECT COUNT(*) FROM audit WHERE action = 'Rolle geändert: Manager' AND user_id = 1\");"), '41');
    // Zurückstufen wirkt sofort
    await p.goto(base + '?p=verwaltung'); await p.click('summary:has-text("azubi")'); await p.locator('details[open] [name=role]').selectOption('mitarbeiter'); await p.locator('details[open] button:text-is("Speichern")').click(); await p.waitForLoadState();
    assert.equal(await status(m, '?p=loeschen&typ=kunde&id=2'), 403);
    ok('Löschen mit Protokoll, Zurückstufen wirkt sofort');
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP|WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
