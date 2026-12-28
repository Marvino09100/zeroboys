// Testet Terminkalender, Kundenauswahl, Übernahme in die Historie und Erinnerungen mit Einwilligung.
// Aufruf: node tests/calendar.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-kal-'));
const shots = process.argv[2], base = 'http://localhost:8127/', PW = 'Schraube-Lampe-77';
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); mb_internal_encoding('UTF-8'); foreach (['db','auth','helpers','calendar','entities'] as $f) require '${root}/app/' . $f . '.php'; ${code}`], { env, encoding: 'utf8' });
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); foreach (['chef' => 'admin', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, now()]);
$n = now(); $hu = date('Y-m');
foreach ([['Frau','Anna','Ärmel & Söhne','a+b@example.org','2026-01-02','E-Mail, Telefon'],['Herr','Bernd','Ohne','b@example.org','',''],['','Cem','Unklar','c@example.org','2026-01-02','E-Mail, kein Telefon'],['','Dora','Fern','d@example.org','2026-01-02','SMS'],['','Emil','Spaet','e@example.org','2026-01-02','E-Mail']] as $i => $c) {
  q('INSERT INTO customers (salutation,first_name,last_name,email,consent_date,consent_ways,mobile,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)', [...$c, '0171 555' . $i, $n, $n]);
  q('INSERT INTO vehicles (customer_id,make,model,plate,hu,km,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)', [$i + 1, 'Opel', "Modell$i", "K X $i", $i === 4 ? date('Y-m', strtotime('first day of +3 months')) : $hu, 50000, $n, $n]);
}
q("INSERT INTO history (vehicle_id,date,kind,title,next_date,next_km,created_at,updated_at) VALUES (1,'2025-01-01','Service','Alt',?,50000,?,?)", [date('Y-m-d', strtotime('+10 days')), $n, $n]);
q("INSERT INTO appointments (date,start,until,title,kind,guest,created_at,updated_at) VALUES ('2020-01-01','08:00','09:00','uralt','Service','Fremd',?,?)", [$n, $n]);
foreach (['E-Mail' => 'E-Mail', 'email und sms' => 'E-Mail,SMS', 'Anruf / Mail' => 'E-Mail,Telefon', 'kein Telefon' => '', 'WhatsApp, E-Mail' => '', '' => ''] as $a => $b) if (implode(',', contact_ways($a)) !== $b) exit("contact_ways: $a");`).length && process.exit(console.error('Vorbereitung fehlgeschlagen') || 1);
const php = spawn('php', ['-S', 'localhost:8127', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });
const ok = (n) => console.log('ok  ' + n);

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => { const c = await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1280, height: 860 } }); const p = await c.newPage(); p.setDefaultTimeout(5000); await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await enroll(p); return p; };
    const p = await login('chef');
    const problems = []; p.on('pageerror', (e) => problems.push(e.message));
    const text = () => p.locator('main').innerText();
    const shot = async (n) => { if (shots) await p.screenshot({ path: path.join(shots, 'k-' + n + '.png'), fullPage: true }); };
    const save = async () => { await p.click('button:text-is("Speichern")'); await p.waitForLoadState(); };
    const berlin = (days) => new Date(Date.now() + days * 864e5).toLocaleDateString('sv-SE', { timeZone: 'Europe/Berlin' });
    const today = berlin(0);
    assert.equal(db("echo val('SELECT COUNT(*) FROM appointments');"), '0', 'alte Termine ohne Kunden werden entfernt');

    // Termin mit Kundenauswahl
    await p.click('main .head a:text("+ Neuer Termin")');
    await p.fill('[name=title]', 'Bremsen prüfen'); await p.selectOption('[name=kind]', 'Reparatur');
    await save(); assert.match(await text(), /Kunden auswählen oder hier einen Namen/);
    await p.locator('#pick').pressSequentially('kx1'); await p.waitForSelector('.pick');
    await p.locator('#pick').press('Enter');
    assert.match(await p.locator('.picked').innerText(), /Bernd Ohne · Opel Modell1 K X 1/);
    assert(await p.locator('#f-guest').isHidden());
    await p.fill('[name=start]', '14:00'); await p.fill('[name=until]', '13:00');
    await save(); assert.match(await text(), /Ende muss nach dem Beginn/);
    assert.match(await p.locator('.picked').innerText(), /Bernd Ohne/, 'Auswahl bleibt bei Fehlern');
    await p.fill('[name=until]', '15:30'); await shot('formular'); await save();
    assert.match(await text(), /14:00 bis 15:30/); const termin = p.url();
    await p.goto(base + '?p=formular&typ=termin&fahrzeug=2'); await p.fill('[name=title]', 'Doppelt'); await p.selectOption('[name=kind]', 'Service'); await save();
    assert.match(await text(), /schon einen Termin/); assert.match(await p.locator('.picked').innerText(), /Bernd Ohne/);
    // Gast ohne Kundendatensatz, HTML wird entschärft
    await p.goto(base + '?p=formular&typ=termin'); await p.fill('[name=guest]', '<b>Laufkunde</b> 0221 1'); await p.fill('[name=title]', '<img src=x onerror=alert(1)>'); await p.selectOption('[name=kind]', 'Reifen'); await save();
    const gast = p.url();
    await p.goto(base + '?p=termine'); assert.equal(await p.locator('.slot').count(), 2); assert.equal(await p.locator('.week img, .week b').count(), 0);
    assert.equal(await p.locator('.day').count(), 7); assert.equal(await p.locator('.day.today .slot').count(), 2);
    await shot('woche');
    await p.click('.views >> text=Tag'); assert.equal(await p.locator('.list .row').count(), 2); await shot('tag');
    // Monatsansicht: ganze Wochen, Schaltjahr, Monatsende, mehr als drei Termine
    db(`foreach (range(1, 5) as $i) q("INSERT INTO appointments (date,start,until,title,kind,guest,status,created_at,updated_at) VALUES ('2028-02-29','0' || ? || ':00','09:30','Test ' || ?,'Service','G',?,'x','x')", [$i, $i, $i === 5 ? 'Abgesagt' : 'Geplant']);`);
    await p.goto(base + '?p=termine&ansicht=monat&d=2028-02-29'); assert.match(await text(), /Februar 2028/);
    assert.equal(await p.locator('.mday').count(), 35); assert.equal(await p.locator('.mday.other').count(), 6);
    const leap = p.locator('.mday:has([aria-label="Dienstag, 29.02.2028, 4 Termine"])');
    assert.equal(await leap.locator('.mini').count(), 3); assert.match(await leap.innerText(), /\+ 2 weitere/);
    await leap.locator('.more-days').click(); assert.match(await text(), /Dienstag, 29\.02\.2028/); assert.equal(await p.locator('.list .row').count(), 5);
    for (const [d, dir, want] of [['2027-01-31', 'Weiter', 'Februar 2027'], ['2027-03-31', 'Zurück', 'Februar 2027'], ['2026-12-31', 'Weiter', 'Januar 2027']]) { await p.goto(base + `?p=termine&ansicht=monat&d=${d}`); await p.click(`[aria-label="${dir}"]`); assert.match(await text(), new RegExp(want)); }
    await p.goto(base + '?p=termine&ansicht=monat&d=2027-02-10'); assert.equal(await p.locator('.mday').count(), 28);
    assert.match(await p.locator('text=+ Neuer Termin').getAttribute('href'), /d=2027-02-01/);
    db(`q("DELETE FROM appointments WHERE date = '2028-02-29'");`);
    await p.goto(base + '?p=termine&ansicht=monat'); assert.equal(await p.locator('.mday.today .mini').count(), 2); await shot('monat');
    await p.goto(base + '?p=termine&d=2027-01-03'); assert.match(await text(), /Woche 53: 28\.12\. bis 03\.01\.2027/);
    await p.click('[aria-label="Weiter"]'); assert.match(await text(), /Woche 01: 04\.01\. bis 10\.01\.2027/);
    await p.locator('[data-jump]').fill('2027-05-05'); await p.waitForURL(/d=2027-05-05/);
    for (const d of ['x', '99999-01-01', '2027-02-30', "'"]) assert.equal((await p.goto(base + '?p=termine&d=' + d)).status(), 200);
    ok('Termine anlegen, Auswahl, Dublette, Tages-, Wochen- und Monatsansicht, Jahreswechsel');

    // Gefälschte Zuordnung: Kunde folgt immer dem Fahrzeug
    const csrf = await p.locator('[name=csrf]').first().inputValue();
    const form = { csrf, title: 'Fremd', kind: 'Service', status: 'Geplant', date: berlin(3), start: '8:00', until: '09:00', vehicle_id: '3', customer_id: '1', trotzdem: '1' };
    await p.request.post(base + '?p=formular&typ=termin', { form });
    assert.equal(db("echo val(\"SELECT customer_id || start FROM appointments WHERE title = 'Fremd'\");"), '308:00');
    assert.equal((await p.request.post(base + '?p=formular&typ=termin', { form: { ...form, vehicle_id: '999', customer_id: '999' } })).status(), 422);
    db("q(\"DELETE FROM appointments WHERE title = 'Fremd'\");");

    // Erledigen über die Historie
    await p.goto(termin); await p.click('text=Erledigt und in Historie eintragen');
    assert.equal(await p.inputValue('[name=title]'), 'Bremsen prüfen'); assert.equal(await p.inputValue('[name=kind]'), 'Reparatur');
    await p.selectOption('[name=kind]', 'HU/AU'); await save();
    assert.match(await text(), /nächste HU ein/); assert.match(await text(), /Bremsen prüfen/);
    await p.goto(termin); assert.match(await text(), /Erledigt/);
    await p.goto(gast); await p.click('text=Termin absagen'); assert.match(await text(), /Status geändert: Abgesagt/);
    await p.goto(base); assert.match(await text(), /Termine heute/); assert(!/Laufkunde/.test(await text())); await shot('start');
    ok('Termin erledigen, absagen, Hinweis auf nächste HU');

    // Erinnerungen
    await p.click('text=Kunden erinnern');
    const list = await text(); await shot('erinnerungen');
    assert.match(list, /Jetzt erinnern \(2\)/); assert.match(list, /Ohne gültige Einwilligung \(2\)/); assert(!/Spaet/.test(list));
    await p.click('a:has-text("Anna Ärmel")');
    const href = await p.locator('a:text("E-Mail öffnen")').getAttribute('href');
    const mail = new URL(href); assert.equal(decodeURIComponent(mail.pathname), 'a+b@example.org');
    const mailBody = decodeURIComponent(href.split('&body=')[1]);
    assert.match(mailBody, /Guten Tag Frau Ärmel & Söhne,\r\n/); assert.match(mailBody, /Hauptuntersuchung/); assert.match(mailBody, /50\.000 km/); assert(href.length < 2000, 'Windows begrenzt die Länge');
    assert.match(await text(), /Anrufen/); assert(!/SMS/.test(await text()));
    await p.click('text=Text kopieren'); assert.match(await text(), /Kopiert/);
    await shot('erinnerung');
    await p.click('text=Erinnert per E-Mail');
    assert.match(await text(), /Jetzt erinnern \(1\)/); assert.match(await text(), /erinnert am/);
    await p.goto(base + '?p=erinnerung&id=1'); await p.click('text=+ Termin vereinbaren');
    assert.equal(await p.inputValue('[name=title]'), 'Hauptuntersuchung und Service');
    for (const id of [2, 3]) {
      await p.goto(base + '?p=erinnerung&id=' + id); assert.match(await text(), /Keine gültige Einwilligung/);
      assert.equal(await p.locator('main a[href^="mailto:"], main a[href^="tel:"], main a[href^="sms:"]').count(), 0);
      assert.equal((await p.request.post(base + '?p=erinnerung&id=' + id, { form: { csrf, weg: 'E-Mail' } })).status(), 422);
    }
    assert.equal((await p.request.post(base + '?p=erinnerung&id=1', { form: { csrf, weg: 'SMS' } })).status(), 422);
    // Unklarer Alttext wird im Formular neu angekreuzt
    await p.goto(base + '?p=formular&typ=kunde&id=3'); assert.match(await text(), /kein Telefon“\. Bitte neu ankreuzen/);
    await p.check('[value="E-Mail"]'); await shot('einwilligung'); await save();
    assert.match(await text(), /erlaubt per E-Mail/);
    // Neue Fälligkeit nach erledigter HU: wieder offen, bis dahin nichts
    db("q(\"UPDATE vehicles SET hu = '2099-01' WHERE id = 1\");");
    await p.goto(base + '?p=erinnerungen'); assert.match(await text(), /Bereits erinnert[^]*Anna/);
    db("q(\"UPDATE history SET next_date = '', next_km = NULL WHERE vehicle_id = 1\");");
    await p.goto(base + '?p=erinnerung&id=1'); assert.match(await text(), /nichts fällig/);
    ok('Erinnerungen nur mit Einwilligung, Nachricht, Vermerk');

    // Teilnahme: andere sagen zu oder ab, der Ersteller nicht
    const a = await login('azubi');
    db(`q('INSERT INTO users (username,name,password_hash,role,created_at) SELECT ?,?,password_hash,?,created_at FROM users WHERE id = 1', ['max', 'Max <i>M</i>', 'manager']); q("INSERT INTO appointments (date,start,until,title,kind,guest,created_by,created_at,updated_at) VALUES (?,'10:00','11:00','Besprechung','Sonstiges','',1,?,?)", [date('Y-m-d'), now(), now()]);`);
    const tid = db("echo val('SELECT MAX(id) FROM appointments');"), turl = base + '?p=termin&id=' + tid, cls = async (x, v = '') => { await x.goto(base + '?p=termine' + v); return (await x.locator('main a[href$="p=termin&id=' + tid + '"]').first().getAttribute('class')).split(' ').slice(1).join(' '); };
    await p.goto(turl); assert.equal(await p.locator('.btn.yes').count(), 0); assert.match(await text(), /Noch keine Antwort\s+Azubi, Max <i>M<\/i>/);
    await p.request.post(turl, { form: { csrf, aktion: 'zusage' } }); assert.equal(db("echo val('SELECT COUNT(*) FROM attendance');"), '0', 'Ersteller kann nicht zusagen');
    assert.equal(await cls(a), ''); await a.goto(turl); await a.click('text=Ich nehme teil'); assert.match(await a.locator('main').innerText(), /Sie haben zugesagt/); assert.equal(await a.locator('.btn.yes').getAttribute('aria-pressed'), 'true'); if (shots) await a.screenshot({ path: path.join(shots, 'k-teilnahme.png'), fullPage: true });
    for (const v of ['', '&ansicht=tag', '&ansicht=monat']) { assert.equal(await cls(a, v), 'yes'); assert.equal(await cls(p, v), 'yes'); }
    const m = await login('max'); assert.equal(await cls(m), '', 'Noch nicht geantwortet'); assert.match(await m.locator('.slot:has-text("Besprechung")').innerText(), /✓ 1/); await m.goto(turl); await m.click('text=Ich nehme nicht teil');
    assert.equal(await cls(m), 'no'); assert.equal(await cls(a), 'yes'); assert.equal(await cls(p), 'mixed'); await shot('teilnahme-woche'); await cls(p, '&ansicht=monat'); await shot('teilnahme-monat'); await cls(p, '&ansicht=tag'); await shot('teilnahme-tag');
    await p.setViewportSize({ width: 390, height: 844 }); await cls(p, '&ansicht=monat'); await shot('teilnahme-handy'); await p.setViewportSize({ width: 1280, height: 860 });
    await a.goto(turl); await a.click('text=Antwort zurücknehmen'); assert.equal(await cls(p), 'no'); await a.goto(turl); await a.click('text=Ich nehme teil');
    // Verschoben: alte Antworten gelten nicht mehr
    await p.goto(base + '?p=formular&typ=termin&id=' + tid); await p.fill('[name=until]', '12:00'); await p.fill('[name=guest]', 'Team'); await save(); assert.equal(await cls(p), ''); await a.goto(turl); assert.match(await a.locator('main').innerText(), /verschoben/); await a.click('text=Ich nehme teil'); assert.equal(await cls(p), 'yes');
    db("q('UPDATE users SET active = 0 WHERE id = 2');"); assert.equal(await cls(p), '', 'Gesperrte zählen nicht'); db("q('UPDATE users SET active = 1 WHERE id = 2');");
    const ac = async (aktion) => { await m.goto(turl); await m.request.post(turl, { form: { csrf: await m.locator('[name=csrf]').first().inputValue(), aktion } }); return db("echo val('SELECT group_concat(user_id || answer) FROM attendance');"); };
    db(`q("UPDATE appointments SET status = 'Abgesagt' WHERE id = ${tid}");`); assert.equal(await ac('zusage'), '21,30'); assert.equal(await cls(p), 'off');
    db(`q("UPDATE appointments SET status = 'Geplant', date = '2026-01-05' WHERE id = ${tid}");`); assert.equal(await ac('zusage'), '21,30', 'Vergangene Termine'); await m.goto(turl); assert.equal(await m.locator('.btn.yes').count(), 0);
    db("q('DELETE FROM appointments WHERE id = ${tid}');".replace('${tid}', tid)); assert.equal(db("echo val('SELECT COUNT(*) FROM attendance');"), '0'); await m.close();
    ok('Teilnahme zusagen, absagen, zurücknehmen, Farben, Verschiebung');

    // Rechte, Auskunft, Löschen
    assert.equal((await a.goto(base + '?p=erinnerungen')).status(), 200);
    assert.equal((await a.goto(termin)).status(), 200); assert.equal(await a.locator('text=Löschen').count(), 0);
    assert.equal((await a.goto(base + termin.split('/').pop().replace('p=termin', 'p=loeschen&typ=termin'))).status(), 403);
    assert.equal((await fetch(base + '?p=kundenwahl&q=anna', { redirect: 'manual' })).status, 303);
    const json = await (await p.request.get(base + '?p=datenauskunft&id=2')).json(); assert.equal(json.Termine.length, 1);
    assert.equal((await (await p.request.get(base + '?p=datenauskunft&id=1')).json()).Fahrzeuge[0].Erinnerungen.length, 3);
    await p.goto(gast); await p.click('.head >> text=Löschen'); await p.click('text=Endgültig löschen'); assert.match(p.url(), /p=termine/);
    await p.goto(base + '?p=loeschen&typ=kunde&id=2'); assert.match(await text(), /1 Termin\(e\)/); await p.click('text=Endgültig löschen');
    assert.equal(db("echo val('SELECT COUNT(*) FROM appointments');"), '0');
    ok('Rechte, Datenauskunft, Löschen');
    assert.deepEqual(problems, []);
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP|WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
