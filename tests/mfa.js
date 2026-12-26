// Testet Passkeys, Authenticator-App, Notfallcodes, Pflicht zum zweiten Faktor und Umgehungsversuche.
// Aufruf: node tests/mfa.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { authenticator, enroll, totp } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-mfa-'));
const shots = process.argv[2], base = 'http://localhost:8126/', PW = 'Schraube-Lampe-77';
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code) => execFileSync('php', ['-r', `require '${root}/app/db.php'; require '${root}/app/auth.php'; ${code}`], { env, encoding: 'utf8' });
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); foreach (['chef' => 'admin', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, now()]);`);
const php = spawn('php', ['-S', 'localhost:8126', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });
const ok = (n) => console.log('ok  ' + n);

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const open = async () => { const c = await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1100, height: 900 } }); const p = await c.newPage(); p.setDefaultTimeout(5000); await p.goto(base); return p; };
    const password = async (p, user) => { await p.goto(base + '?p=anmelden'); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await p.waitForLoadState(); };
    const text = (p) => p.locator('main').innerText();
    const shot = async (p, n) => { if (shots) await p.screenshot({ path: path.join(shots, n + '.png'), fullPage: true }); };
    const code = async (p, c) => { await p.locator('[name=code]').first().fill(c); await p.click('button:text-is("Bestätigen")'); await p.waitForLoadState(); };

    // Pflicht: ohne zweiten Faktor ist alles gesperrt, auch direkte Aufrufe
    const a = await open();
    await password(a, 'azubi');
    assert.match(await text(a), /Konto absichern/);
    await shot(a, 'absichern');
    for (const u of ['start', 'kunden', 'kunde&id=1', 'rechtliches', 'dokument&alle=1', 'formular&typ=kunde', 'verwaltung', 'backup']) {
      const r = await a.request.get(base + '?p=' + u, { maxRedirects: 0 });
      assert.equal(r.status(), 303, u); assert.match(r.headers().location, /p=sicherheit/);
    }
    const csrf = await a.locator('[name=csrf]').first().inputValue();
    const blocked = await a.request.post(base + '?p=formular&typ=kunde', { form: { csrf, last_name: 'Umgehung' }, maxRedirects: 0 });
    assert.equal(blocked.status(), 303); assert.equal(db("echo val('SELECT COUNT(*) FROM customers');"), '0');
    ok('Ohne zweiten Faktor kein Zugriff');

    // Authenticator-App
    await a.click('text=App einrichten');
    const secret = await a.locator('.card code').innerText();
    await shot(a, 'app');
    await a.fill('[name=code]', '000000'); await a.click('button:text-is("Einrichten")');
    assert.match(await text(a), /Code stimmt nicht/);
    await a.fill('[name=code]', totp(secret, -1)); await a.click('button:text-is("Einrichten")');
    await a.waitForSelector('text=Ihre Notfallcodes');
    await shot(a, 'codes');
    const codes = await a.locator('.codes li').allInnerTexts();
    assert.equal(codes.length, 8);
    await a.goto(base + '?p=kunden'); assert.match(a.url(), /p=sicherheit/, 'erst Codes sichern');
    await a.click('text=Ich habe die Codes gesichert'); await a.waitForSelector('text=Guten Tag');
    assert(!db("echo json_encode(rows('SELECT totp_secret FROM users')), json_encode(rows('SELECT hash FROM recovery_codes'));").includes(secret.replace(/ /g, '')));
    ok('Authenticator-App einrichten, Geheimnis verschlüsselt');

    // Anmeldung mit App: Passwort allein reicht nicht
    const b = await open();
    await password(b, 'azubi');
    assert.match(b.url(), /p=bestaetigen/);
    await shot(b, 'bestaetigen');
    assert.match((await b.request.get(base + '?p=kunden', { maxRedirects: 0 })).headers().location, /p=anmelden/);
    await code(b, totp(secret, -1)); assert.match(await text(b), /falsch, abgelaufen oder/, 'Code nicht zweimal verwendbar');
    await code(b, totp(secret)); assert.match(await text(b), /Guten Tag, Azubi/);
    const c = await open();
    await password(c, 'azubi');
    await code(c, totp(secret)); assert.match(await text(c), /schon benutzt/);
    // Notfallcode, einmalig, auch klein geschrieben
    const rescue = async (p, v) => { await p.click('summary'); await p.locator('details [name=code]').fill(v); await p.click('text=Notfallcode verwenden'); await p.waitForLoadState(); };
    await rescue(c, codes[0].toLowerCase()); assert.match(await text(c), /noch 7 übrig/);
    const d = await open();
    await password(d, 'azubi'); await rescue(d, codes[0]); assert.match(await text(d), /schon benutzt/);
    for (let i = 0; i < 5; i++) await code(d, '12345' + i);
    assert.match(await text(d), /Zu viele Fehlversuche/);
    ok('App-Code und Notfallcode gelten einmal, Raten wird gesperrt');

    // Passkey
    db("q('DELETE FROM login_attempts');");
    const p = await open();
    await password(p, 'chef');
    const auth = await enroll(p);
    await shot(p, 'start');
    await p.goto(base + '?p=sicherheit');
    await shot(p, 'sicherheit');
    assert.equal(await p.locator('button:text-is("Entfernen")').count(), 0, 'letzter Faktor nicht entfernbar');
    const tok = await p.locator('[name=csrf]').first().inputValue();
    await p.request.post(base + '?p=sicherheit', { form: { csrf: tok, aktion: 'passkey_weg', id: '1' } });
    assert.equal(db("echo val('SELECT COUNT(*) FROM passkeys');"), '1');
    const logout = async () => { await p.goto(base + '?p=start'); await p.locator('.user .link').click(); await p.waitForSelector('text=Mit Passkey anmelden'); };
    await logout();
    await shot(p, 'anmelden');
    await p.click('text=Mit Passkey anmelden'); await p.waitForSelector('text=Guten Tag, Chef');
    await logout();
    await password(p, 'chef'); await p.click('text=Mit Passkey bestätigen'); await p.waitForSelector('text=Guten Tag, Chef');
    ok('Passkey: Anmeldung ohne Passwort und als zweiter Faktor');

    // Fremder Passkey hilft nicht beim Konto einer anderen Person
    await logout();
    await password(p, 'azubi');
    assert.equal(await p.locator('text=Mit Passkey bestätigen').count(), 0);
    const foreign = await p.evaluate(async () => {
      const csrf = document.querySelector('[name=csrf]').value;
      const { publicKey: o } = await passkeyCall(csrf, { schritt: 'frage' });
      o.challenge = toBytes(o.challenge);
      const { rawId, response: r } = await navigator.credentials.get({ publicKey: o });
      return passkeyCall(csrf, { schritt: 'antwort', id: toText(rawId), client: toText(r.clientDataJSON), auth: toText(r.authenticatorData), sig: toText(r.signature) }).then(() => 'angenommen', (e) => e.message);
    });
    assert.match(foreign, /nicht bekannt/);
    // Angriffe auf die Schnittstelle: Antwort abfangen, verändern, wiederholen
    await p.goto(base + '?p=anmelden');
    let sent;
    await p.route('**/*p=passkey', async (r) => { const f = new URLSearchParams(r.request().postData()); if (f.get('schritt') === 'antwort') { sent = Object.fromEntries(f); await r.abort(); } else await r.continue(); });
    const capture = async () => { sent = null; await p.goto(base + '?p=anmelden'); await p.click('text=Mit Passkey anmelden'); for (let i = 0; i < 50 && !sent; i++) await p.waitForTimeout(50); return sent; };
    const send = (f) => p.request.post(base + '?p=passkey', { form: f });
    const flip = (s) => (s[0] === 'A' ? 'B' : 'A') + s.slice(1);
    let f = await capture(); assert.equal((await send({ ...f, auth: flip(f.auth) })).status(), 422, 'andere Domain');
    f = await capture(); const by = Buffer.from(f.auth, 'base64url'); by[32] &= ~4; assert.equal((await send({ ...f, auth: by.toString('base64url') })).status(), 422, 'ohne Benutzerprüfung');
    f = await capture(); by[32] |= 4; by[36] += 5; assert.equal((await send({ ...f, auth: by.toString('base64url') })).status(), 422, 'Signatur passt nicht');
    f = await capture(); const cl = JSON.parse(Buffer.from(f.client, 'base64url')); cl.origin = 'https://evil.example'; assert.equal((await send({ ...f, client: Buffer.from(JSON.stringify(cl)).toString('base64url') })).status(), 422, 'fremde Herkunft');
    f = await capture(); assert.equal((await send(f)).status(), 200, 'echte Antwort gilt');
    const again = await p.request.get(base + '?p=start'); const t2 = (await again.text()).match(/name="csrf" value="(\w+)"/)[1];
    assert.equal((await send({ ...f, csrf: t2 })).status(), 422, 'Wiederholung');
    await p.unroute('**/*p=passkey');
    ok('Manipulierte und wiederholte Passkey-Antworten werden abgelehnt');

    // Zweites Gerät hinzufügen, erstes entfernen, erneute Passwortabfrage nach 10 Minuten
    await p.goto(base + '?p=sicherheit');
    await p.click('text=App einrichten'); const s2 = await p.locator('.card code').innerText();
    await p.fill('[name=code]', totp(s2)); await p.click('button:text-is("Einrichten")'); await p.waitForSelector('text=Authenticator-App eingerichtet');
    await p.locator('.factor button').click(); await p.waitForSelector('text=Entfernt.');
    assert.equal(db("echo val('SELECT COUNT(*) FROM passkeys');"), '0');
    const sid = (await p.context().cookies()).find((k) => k.name === 'wis').value;
    const sf = path.join(data, 'sessions', 'sess_' + sid);
    fs.writeFileSync(sf, fs.readFileSync(sf, 'utf8').replace(/login\|i:(\d+)/, (_, n) => 'login|i:' + (n - 900)));
    await p.goto(base + '?p=sicherheit'); assert.match(await text(p), /bestätigen Sie zuerst Ihr Passwort/);
    assert.equal(await p.locator('text=Neu einrichten').count(), 0);
    const t3 = await p.locator('[name=csrf]').first().inputValue();
    assert.equal((await p.request.post(base + '?p=passkey', { form: { csrf: t3, schritt: 'neu' } })).status(), 422);
    await p.fill('[name=password]', PW); await p.click('button:text-is("Bestätigen")'); await p.waitForSelector('text=Neu einrichten');
    ok('Geräte wechseln, erneute Passwortabfrage');

    // Administrator setzt zurück: alte Sitzungen enden, Einrichtung wird wieder Pflicht
    await p.goto(base + '?p=verwaltung'); await p.click('summary:has-text("azubi")');
    await p.locator('details[open] [name=faktoren]').selectOption('weg'); await p.locator('details[open] button:text-is("Speichern")').click(); await p.waitForSelector('text=Zweiter Faktor fehlt');
    await b.goto(base + '?p=kunden'); assert.match(b.url(), /p=anmelden/);
    await password(b, 'azubi'); assert.match(await text(b), /Konto absichern/);
    const out = execFileSync('php', [path.join(root, 'bin/passwort.php'), 'chef', '--faktoren'], { env, encoding: 'utf8' });
    assert.match(out, /Passkeys, Authenticator-App und Notfallcodes wurden entfernt/);
    ok('Zurücksetzen durch Administrator und auf dem Server');
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP|WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
