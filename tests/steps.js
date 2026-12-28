// Testet Editor und Darstellung der Anleitungen (Service-Reset und Tipps).
// Aufruf: node tests/steps.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-text-'));
const shots = process.argv[2], base = 'http://localhost:8133/', PW = 'Schraube-Lampe-77';
if (shots) fs.mkdirSync(shots, { recursive: true });
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); mb_internal_encoding('UTF-8'); require '${root}/app/db.php'; require '${root}/app/helpers.php'; require '${root}/app/steps.php'; ${code}`], { env, encoding: 'utf8' });
const ok = (n) => console.log('ok  ' + n);
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); foreach (['chef' => 'admin', 'leitung' => 'manager', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, '2020-01-01 00:00:00']);`);
const php = spawn('php', ['-S', 'localhost:8133', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => { const p = await (await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1280, height: 860 } })).newPage(); p.setDefaultTimeout(5000); p.on('console', (m) => m.type() === 'error' && /Content Security/.test(m.text()) && assert.fail(m.text())); await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await enroll(p); return p; };

    const p = await login('chef'), shot = async (n) => { if (shots) await p.screenshot({ path: path.join(shots, 'a-' + n + '.png') }); };
    const REAL = `Schalttafeleinsatz 17
-> Anpassung
Filter: WIV
-> Rücksetzen WIV
-> Wegstrecke ab Inspektion -> 0
-> Zeit ab Inspektion -> 0

Filter: FIX
-> Fahrstrecke seit letzter laufleistungsabhängiger Inspektion -> 0
-> Zeit seit letzter zeitabhängiger Inspektion -> 0`;
    const CLEAN = 'Schalttafeleinsatz 17\n- Anpassung\nFilter: WIV\n- Rücksetzen WIV\n- Wegstrecke ab Inspektion → 0\n- Zeit ab Inspektion → 0\nFilter: FIX\n- Fahrstrecke seit letzter laufleistungsabhängiger Inspektion → 0\n- Zeit seit letzter zeitabhängiger Inspektion → 0';
    const lines = () => p.locator('.line').evaluateAll((l) => l.map((x) => x.dataset.type + ':' + x.querySelector('textarea').value)), raw = () => p.locator('[data-steps]').inputValue(), last = () => p.locator('.line textarea').last(), save = async () => { await p.click('button:text-is("Speichern")'); await p.waitForURL((u) => !u.search.includes('formular')); };
    const paste = (l, text) => l.evaluate((t, text) => { t.focus(); t.setRangeText(text, t.selectionStart, t.selectionEnd, 'end'); t.dispatchEvent(new InputEvent('input', { inputType: 'insertFromPaste', bubbles: true })); }, text);

    // Vorhandener Eintrag des Mitarbeiters wird ohne Änderung richtig angezeigt
    db(`q("INSERT INTO resets (make,model,kind,steps,created_at,updated_at) VALUES ('Volkswagen','Golf VII','Inspektion',?,?,?)", ['${REAL}', now(), now()]);`);
    await p.goto(base + '?p=reset&id=1'); await shot('anzeige'); assert.equal(await p.locator('.steps ol > li').count(), 3); assert.deepEqual(await p.locator('.steps li').evaluateAll((l) => l.map((x) => x.querySelectorAll('.sub').length)), [1, 3, 2]); assert.deepEqual(await p.locator('.steps .value').allInnerTexts(), ['0', '0', '0', '0']); assert(!(await p.locator('.steps').innerText()).includes('->'));
    // Öffnen ändert nichts und warnt nicht, Speichern räumt nur die Schreibweise auf
    await p.goto(base + '?p=formular&typ=reset&id=1'); await shot('editor'); assert.equal((await raw()).replace(/\r/g, ''), REAL); assert.equal((await lines()).length, 9); assert.equal((await lines())[4], 'u:Wegstrecke ab Inspektion -> 0');
    await p.locator('[name=tools]').fill('ODIS'); await p.locator('.line textarea').first().press('End'); await p.keyboard.type('!'); await p.keyboard.press('Backspace'); await save(); assert.equal(db("echo val('SELECT steps FROM resets');").replace(/\r/g, ''), CLEAN);
    ok('Vorhandener Eintrag');

    // Tippen wie gewohnt
    const fresh = async (t) => { await p.goto(base + '?p=formular&typ=' + t); await p.locator('.line textarea').first().click(); }, type = (s) => p.keyboard.type(s);
    await fresh('reset'); await type('Zündung an'); await p.keyboard.press('Enter'); await type('Kanal wählen'); await p.keyboard.press('Enter'); await type('-> Zeit -> 0'); await p.keyboard.press('Enter'); await type('Strecke -> 0'); await p.keyboard.press('Enter'); await p.keyboard.press('Enter'); await type('Fertig');
    assert.deepEqual(await lines(), ['s:Zündung an', 's:Kanal wählen', 'u:Zeit -> 0', 'u:Strecke -> 0', 's:Fertig']); assert.equal(await raw(), 'Zündung an\nKanal wählen\n- Zeit → 0\n- Strecke → 0\nFertig');
    assert.deepEqual(await p.locator('.line .nr').allInnerTexts(), ['1.', '2.', '–', '–', '3.']);
    await last().press('Home'); await p.keyboard.press('ArrowRight'); await p.keyboard.press('Enter'); assert.deepEqual((await lines()).slice(-2), ['s:F', 's:ertig'], 'Enter teilt die Zeile'); await p.locator('.line').last().locator('[aria-label="Zeile löschen"]').click(); await last().fill('Fertig');
    // Verschieben nimmt Unterpunkte mit
    await p.locator('.line').nth(1).locator('[aria-label="Nach oben"]').click(); assert.deepEqual(await lines(), ['s:Kanal wählen', 'u:Zeit -> 0', 'u:Strecke -> 0', 's:Zündung an', 's:Fertig']); await p.locator('.line').nth(0).locator('[aria-label="Nach unten"]').click(); assert.deepEqual((await lines())[0], 's:Zündung an'); await p.locator('.line').nth(4).locator('[aria-label="Nach oben"]').click(); assert.deepEqual((await lines()).slice(1, 3), ['s:Fertig', 's:Kanal wählen']); await p.locator('.line').nth(1).locator('[aria-label="Nach unten"]').click();
    // Knöpfe, Art ändern, Rücktaste, Pfeil
    await p.click('text=+ Abschnitt'); await type('Zweiter Teil'); await p.keyboard.press('Enter'); await type('! Zündung nicht ausschalten'); await p.keyboard.press('Enter'); await type('Weg'); await p.locator('.line').last().locator('select').selectOption('u'); await last().press('Home'); await p.keyboard.press('Backspace'); await last().press('End'); await p.locator('.line').last().locator('[aria-label^=Pfeil]').click(); await type('5');
    assert.deepEqual((await lines()).slice(-3), ['h:Zweiter Teil', 'w:Zündung nicht ausschalten', 's:Weg → 5']); await p.keyboard.press('Enter'); await p.keyboard.press('Backspace'); assert.equal((await lines()).at(-1), 's:Weg → 5'); await shot('getippt');
    for (const [k, v] of Object.entries({ make: 'Opel', model: 'Astra H' })) await p.fill(`[name=${k}]`, v); await p.press('#f-model', 'Escape'); await p.selectOption('[name=kind]', 'Inspektion'); await save();
    assert.equal(await p.locator('.steps ol').count(), 2); assert.equal(await p.locator('.steps ol').nth(1).getAttribute('start'), '4'); assert.equal(await p.locator('.steps .care').innerText(), 'Achtung: Zündung nicht ausschalten'); assert.equal(await p.locator('.steps h2').innerText(), 'Zweiter Teil');
    ok('Tippen, Knöpfe, Verschieben, Löschen');

    // Einfügen eines fertigen Textes, auch mitten hinein
    await fresh('reset'); await paste(p.locator('.line textarea').first(), REAL); assert.equal(await raw(), CLEAN); await paste(last(), ' Rest\n2. Neu\n\n## Teil'); assert.deepEqual((await lines()).slice(-3), ['u:Zeit seit letzter zeitabhängiger Inspektion -> 0 Rest', 's:Neu', 'h:Teil']);
    // Pflichtfeld und Warnung vor Verlust
    await fresh('reset'); await p.click('button:text-is("Speichern")'); await p.waitForSelector('.editor.bad'); assert.match(await p.locator('main').innerText(), /Schritte ist erforderlich/);
    // Tipp: normaler Text bleibt Text, Absätze und Zeilenumbrüche bleiben
    await fresh('tipp'); await type('Vorher lesen:'); await p.keyboard.press('Enter'); await type('zweite Zeile'); await p.click('text=+ Schritt'); await type('Lösen'); await p.click('text=+ Text'); await type('Ende <b>x</b>'); assert.equal(await raw(), 'Vorher lesen:\nzweite Zeile\n1. Lösen\nEnde <b>x</b>');
    await p.fill('[name=title]', 'Tipp'); await p.selectOption('[name=category]', 'Motor'); await save(); assert.deepEqual((await p.locator('.prose').innerText()).split(/\n+/).map((x) => x.trim()).filter(Boolean), ['Vorher lesen:', 'zweite Zeile', 'Lösen', 'Ende <b>x</b>']);
    ok('Einfügen, Pflichtfeld, Tipps');

    // Browser und Server lesen dieselben Regeln, Speichern und Öffnen ändert den Inhalt nicht
    const samples = [REAL, '- a\nb\n- c', '1. a\n2) b\n -> c\n\n! d\n## e\n- f\n! g\nh', '-5 Grad\n10.5 bar\n#1 Taste\n!wichtig\n=> x\n→ y\n• z\n* q\n– r', 'a <-> b\nx => y -> z\n->\n-> ', 'Text\nText2\n\nText3\n- p\nText4\n\n\n', ''];
    for (const reset of [true, false]) for (const s of samples) {
      const server = JSON.parse(db(`echo json_encode(steps_parse(json_decode('${JSON.stringify(s)}'), ${reset}));`)); await p.goto(base + '?p=formular&typ=' + (reset ? 'reset' : 'tipp')); await paste(p.locator('.line textarea').first(), 'x'); const js = await p.evaluate(([s, r]) => stepParse(s, r), [s, reset]); assert.deepEqual(js, server, s);
    }
    assert.equal(db("echo steps_html(\"<script>\\n- <b>x</b> -> <i>\", true);"), '<ol start="1"><li>&lt;script&gt;<div class="sub">&lt;b&gt;x&lt;/b&gt; →\u00a0<b class="value">&lt;i&gt;</b></div></li></ol>'); assert.equal(db(`echo steps_count("a\\n- b\\n## c\\n- d\\n! e");`), '2');
    ok('Gleiche Regeln im Browser und auf dem Server');

    // Handy und ohne JavaScript
    const state = await p.context().storageState(), m = await (await browser.newContext({ storageState: state, viewport: { width: 360, height: 740 }, hasTouch: true, isMobile: true, deviceScaleFactor: 2 })).newPage(); await m.goto(base + '?p=formular&typ=reset&id=1'); assert(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); await m.locator('.line textarea').nth(3).tap(); assert.equal(await m.locator('.line select:visible').count(), 1); await m.locator('.line').nth(3).locator('[aria-label="Nach oben"]').tap(); assert.equal(await m.locator('.line textarea').nth(2).inputValue(), 'Rücksetzen WIV'); await m.locator('.line').nth(2).locator('[aria-label="Nach unten"]').tap(); assert(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); if (shots) await m.screenshot({ path: path.join(shots, 'a-handy.png') }); await m.goto(base + '?p=reset&id=1'); if (shots) await m.screenshot({ path: path.join(shots, 'a-handy-anzeige.png'), fullPage: true });
    const n = await (await browser.newContext({ storageState: state, javaScriptEnabled: false })).newPage(); await n.goto(base + '?p=formular&typ=reset&id=1'); await n.fill('[name=steps]', 'Nur Text\n-> geht auch'); await n.click('button:text-is("Speichern")'); assert.equal(await n.locator('.steps .sub').innerText(), 'geht auch');
    ok('Handy, ohne JavaScript');
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP |WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
