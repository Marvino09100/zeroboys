// Testet die rechtlichen Dokumente, Rechte, Löschprüfung, Protokollfristen und das Update einer Datenbank aus Version 1.1.
// Aufruf: node tests/legal.js [Ordner für Dateien]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-recht-'));
const out = process.argv[2], base = 'http://localhost:8125/', PW = 'Schraube-Lampe-77';
const env = { ...process.env, WIS_DATA_DIR: data };
const php1 = (code) => execFileSync('php', ['-r', `require '${root}/app/db.php'; require '${root}/app/auth.php'; date_default_timezone_set('Europe/Berlin'); ${code}`], { env, encoding: 'utf8' });

// Stand 1.1 nachstellen: Spalten entfernen und Version zurücksetzen, mit Bestandsdaten
php1(`$h = password_hash('${PW}', PASSWORD_DEFAULT);
q("INSERT INTO users (username,name,password_hash,role,created_at) VALUES ('chef','Chef',?,'admin','2020-01-01'),('azubi','Azubi',?,'mitarbeiter','2020-01-01')", [$h, $h]);
foreach ([['Alt','2018-05-01'],['Neu',now()],['AltAktiv','2018-05-01']] as [$n,$d]) q("INSERT INTO customers (last_name,created_at,updated_at) VALUES (?,?,?)", [$n,$d,now()]);
q("INSERT INTO vehicles (customer_id,make,created_at,updated_at) VALUES (3,'BMW','2018-05-01','2018-05-01')");
q("INSERT INTO history (vehicle_id,date,kind,title,created_at,updated_at) VALUES (1,?,'Service','x','2018-05-01','2018-05-01')", [date('Y-m-d')]);
foreach ([['Geändert','-13 months'],['Geändert','-11 months'],['Gelöscht','-13 months'],['Gelöscht','-37 months']] as [$a,$t]) q("INSERT INTO audit (at,action) VALUES (?,?)", [date('Y-m-d H:i:s', strtotime($t)), $a]);
foreach (rows("SELECT name FROM sqlite_master WHERE type = 'trigger'") as $t) db()->exec('DROP TRIGGER ' . $t['name']); db()->exec('DROP TABLE todos; DROP TABLE stat_work; DROP TABLE stat_dates; DROP TABLE stat_customers; DROP TABLE stat_answers; DROP TABLE checklist; DROP TABLE screen_images; DROP TABLE screen_software; DROP TABLE screens; DROP TABLE pairings; DROP TABLE attendance; DROP TABLE appointments; DROP TABLE reminders; DROP TABLE passkeys; DROP TABLE recovery_codes; ALTER TABLE users DROP COLUMN totp_secret; ALTER TABLE users DROP COLUMN totp_last'); foreach (['privacy_date','consent_date','consent_ways'] as $c) db()->exec("ALTER TABLE customers DROP COLUMN $c"); db()->exec('PRAGMA user_version = 1');`);

const php = spawn('php', ['-S', 'localhost:8125', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });
(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => {
      const ctx = await browser.newContext({ locale: 'de-DE', deviceScaleFactor: 2 }); const p = await ctx.newPage(); p.setDefaultTimeout(5000);
      await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('main .primary'); await enroll(p); await p.waitForSelector('text=Guten Tag'); return p;
    };
    const p = await login('chef');
    const body = () => p.locator('main').innerText();
    assert.equal(php1("echo val('PRAGMA user_version'), val('SELECT COUNT(*) FROM customers'), val(\"SELECT COUNT(*) FROM audit WHERE action IN ('Geändert','Gelöscht')\");"), '1532');
    console.log('ok  Update der Datenbank ohne Datenverlust, Protokollfristen');

    assert.equal((await p.goto(base + '?p=datenschutz')).status(), 404);
    await p.goto(base + '?p=dokument&d=kundeninfo');
    assert(await p.locator('mark').count() > 3);
    await p.goto(base + '?p=rechtliches');
    const fill = async (o) => { for (const [k, v] of Object.entries(o)) { const l = p.locator(`main [name="${k}"]`); (await l.evaluate((e) => e.tagName)) === 'SELECT' ? await l.selectOption(v) : await l.fill(v); } };
    await fill({ firma: 'Kfz Muster & Söhne GmbH', vertreten: 'Alex Muster', strasse: 'Werkstraße 1', ort: '50667 Köln', land: 'Nordrhein-Westfalen', telefon: '0221 123456', email: 'info@example.org', personen: '4', hoster: 'Beispiel Hosting GmbH, Serverweg 2, 10115 Berlin', standort: 'Deutschland', avv: '2026-12-01', logtage: '14' });
    await p.click('main button:text-is("Speichern")');
    await p.waitForSelector('text=Alle Dokumente sind aktualisiert');
    const keys = await p.locator('.doc a.grow').evaluateAll((l) => l.map((a) => new URL(a.href).searchParams.get('d')));
    assert.equal(keys.length, 13);
    for (const k of keys) {
      const r = await p.goto(base + '?p=dokument&d=' + k);
      assert.equal(r.status(), 200);
      assert.equal(await p.locator('mark').count(), 0, 'Lücke in ' + k);
      assert(!/\*\*|\[\[/.test(await body()), 'Formatzeichen in ' + k);
      await p.setViewportSize({ width: 360, height: 700 });
      assert(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'zu breit: ' + k);
      if (out && k === 'vvt') await p.screenshot({ path: path.join(out, 'handy-vvt.png') });
      await p.setViewportSize({ width: 1280, height: 800 });
    }
    await p.goto(base + '?p=rechtliches');
    if (out) await p.screenshot({ path: path.join(out, 'liste.png') });
    const [dl] = await Promise.all([p.waitForEvent('download'), p.click('text=Alle herunterladen')]);
    const zip = path.join(out || data, 'unterlagen.zip'); await dl.saveAs(zip);
    assert.equal(execFileSync('unzip', ['-Z1', zip], { encoding: 'utf8' }).trim().split('\n').length, 13);
    const [w] = await Promise.all([p.waitForEvent('download'), p.locator('.doc .btn').nth(1).click()]);
    assert.equal(w.suggestedFilename(), '02-Datenschutzhinweise-fuer-Kunden.docx');
    console.log('ok  13 Dokumente vollständig gefüllt, Word und ZIP');

    await fill({}); await p.click('summary:has-text("Firmenangaben")');
    await fill({ personen: '25', standort: 'Außerhalb der EU / des EWR' }); await p.click('main button:text-is("Speichern")');
    await p.waitForSelector('text=Ab 20 Personen');
    await p.goto(base + '?p=dokument&d=dsfa'); assert.match(await body(), /Datenschutzbeauftragter ist zu benennen/);
    await p.goto(base + '?p=dokument&d=kundeninfo'); assert(await p.locator('mark').count() >= 2);
    console.log('ok  Warnungen bei 20 Personen und Server außerhalb der EU');

    await p.goto(base + '?p=loeschpruefung');
    assert.deepEqual(await p.locator('.row strong').allInnerTexts(), ['Alt']);
    await p.goto(base + '?p=kunde&id=2'); assert.match(await body(), /noch nicht übergeben/);
    await p.goto(base + '?p=formular&typ=kunde&id=2');
    await fill({ privacy_date: '2026-12-20', consent_date: '2026-12-20' }); await p.click('main button:text-is("Speichern")');
    assert.match(await body(), /Datum und Kontaktwege zusammen/);
    await p.check('[name="consent_ways[]"][value="E-Mail"]'); await p.click('main button:text-is("Speichern")'); await p.waitForURL(/[?]p=kunde&/);
    assert.match(await body(), /erhalten am 20\.12\.2026/); assert.match(await body(), /erlaubt per E-Mail/);
    console.log('ok  Löschprüfung, Nachweis der Hinweise, Einwilligung');

    const a = await login('azubi');
    await a.goto(base + '?p=rechtliches');
    assert.equal(await a.locator('.doc').count(), 13);
    assert.equal(await a.locator('main [name=firma], main a:text("Löschprüfung")').count(), 0);
    for (const u of ['?p=dokument&d=vvt', '?p=dokument&d=tom&word=1', '?p=dokument&alle=1']) assert.equal((await a.request.get(base + u)).status(), 200, u);
    const csrf = await a.locator('[name=csrf]').first().inputValue();
    assert.equal((await a.request.post(base + '?p=rechtliches', { form: { csrf, firma: 'x' } })).status(), 403);
    assert.equal((await a.request.get(base + '?p=loeschpruefung')).status(), 403);
    const anon = await browser.newContext();
    assert.match(await (await anon.request.get(base + '?p=datenschutz')).text(), /Kfz Muster &amp; Söhne GmbH/);
    for (const u of ['d=kundeninfo', 'alle=1']) assert.equal((await anon.request.get(base + '?p=dokument&' + u, { maxRedirects: 0 })).status(), 303);
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
    console.log('ok  Rechte, öffentliche Seite, keine Serverfehler');
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP|WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
