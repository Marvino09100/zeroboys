// Testet Auswahlliste und Schreibweise von Herstellern und Modellen.
// Aufruf: node tests/cars.js [Ordner für Bildschirmfotos]
'use strict';
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const assert = require('assert');
const { enroll } = require('./lib');
const fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-auto-'));
const shots = process.argv[2], base = 'http://localhost:8132/', PW = 'Schraube-Lampe-77';
if (shots) fs.mkdirSync(shots, { recursive: true });
const env = { ...process.env, WIS_DATA_DIR: data };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); mb_internal_encoding('UTF-8'); require '${root}/app/db.php'; ${code}`], { env, encoding: 'utf8' });
const ok = (n) => console.log('ok  ' + n);
db(`$h = password_hash('${PW}', PASSWORD_DEFAULT); foreach (['chef' => 'admin', 'leitung' => 'manager', 'azubi' => 'mitarbeiter'] as $u => $r) q('INSERT INTO users (username,name,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$u, ucfirst($u), $h, $r, '2020-01-01 00:00:00']);`);
const php = spawn('php', ['-S', 'localhost:8132', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(data, 'php.log'), 'w')] });

(async () => {
  const browser = await chromium.launch();
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const login = async (user) => { const p = await (await browser.newContext({ deviceScaleFactor: 2, viewport: { width: 1280, height: 860 } })).newPage(); p.setDefaultTimeout(5000); p.on('console', (m) => m.type() === 'error' && /Content Security/.test(m.text()) && assert.fail(m.text())); await p.goto(base); await p.fill('[name=username]', user); await p.fill('[name=password]', PW); await p.click('button:text-is("Anmelden")'); await enroll(p); return p; };

    const p = await login('chef'), shot = async (n) => { if (shots) await p.screenshot({ path: path.join(shots, 'c-' + n + '.png') }); };
    // Liste selbst: eindeutig, sortiert, vollständig lesbar
    const cars = JSON.parse(fs.readFileSync(path.join(root, 'public/assets/cars.json'), 'utf8')), names = Object.keys(cars);
    assert(names.length > 300); for (const n of names) { assert.equal(new Set(cars[n].m).size, cars[n].m.length, n); assert([n, ...cars[n].m].every((x) => typeof x === 'string' && x === x.trim() && x && x.length <= 60 && !/[<>\ufffd]/.test(x)), n); }
    for (const n of ['Volkswagen', 'Opel', 'BMW', 'Mercedes-Benz', 'Audi', 'Skoda', 'Dacia', 'Tesla', 'BYD', 'Yamaha', 'Hymer', 'MAN']) assert(cars[n].m.length > 4, n);
    // Schreibweise, unbekannte Angaben bleiben unverändert. Jeder Eintrag der Liste bleibt, wie er ist.
    const norm = (list) => JSON.parse(db(`echo json_encode(array_map(fn ($x) => [car_make($x[0]), car_model($x[0], $x[1])], json_decode('${JSON.stringify(list).replace(/'/g, "\\'")}', true)));`));
    const cases = [['vw', 'golf 7', 'Volkswagen', 'Golf VII'], ['VOLKSWAGEN', 'VW GOLF', 'Volkswagen', 'Golf'], ['mercedes', 'c klasse', 'Mercedes-Benz', 'C-Klasse'], ['Mercedes Benz', 'C-Class', 'Mercedes-Benz', 'C-Klasse'], ['citroen', 'e-c3', 'Citroën', 'ë-C3'], ['Škoda', 'OCTAVIA', 'Skoda', 'Octavia'], ['bmw', '320D', 'BMW', '320d'],
      ['vw', 'golf 1.9 tdi', 'Volkswagen', 'Golf 1.9 tdi'], ['VW', 'Golf 4 Motion', 'Volkswagen', 'Golf 4 Motion'], ['VW', 'Golf 5 Türer', 'Volkswagen', 'Golf 5 Türer'], ['VW', 'Golf, Passat', 'Volkswagen', 'Golf, Passat'], ['Mazda', 'mazda3', 'Mazda', '3'], ['Opel', 'Corsa-e', 'Opel', 'Corsa-e'], ['opel', 'corsa e', 'Opel', 'Corsa E'], ['opel', 'corsa-E', 'Opel', 'Corsa-e'], ['Eigenbau', 'golf', 'Eigenbau', 'golf'], ['VW', 'Sondermodell X', 'Volkswagen', 'Sondermodell X'], ['', 'Golf', '', 'Golf'], ['VW', '', 'Volkswagen', ''], ['Land rover', 'defender 110 td5', 'Land Rover', 'Defender 110 td5'], ['Smart', 'Smart #1', 'Smart', '#1']];
    assert.deepEqual(norm(cases.map((c) => c.slice(0, 2))), cases.map((c) => c.slice(2)));
    const each = names.flatMap((n) => cars[n].m.map((m) => [n, m])); fs.writeFileSync(path.join(data, 'each.json'), JSON.stringify(each)); assert.equal(db(`foreach (json_decode(file_get_contents('${data}/each.json')) as [$n, $m]) if (car_make($n) !== $n || car_model($n, $m) !== $m) echo "$n $m; ";`), '');
    ok('Liste und Schreibweise');

    // Altbestand: Schritt 12 gleicht Fahrzeuge, Tipps und Resets an
    db(`$n = now(); q("INSERT INTO customers (last_name,created_at,updated_at) VALUES ('Test',?,?)", [$n, $n]); foreach ([['vw','golf 7'],['Volkswagen','Golf'],['Eigenbau','X 1']] as [$m, $t]) q("INSERT INTO vehicles (customer_id,make,model,created_at,updated_at) VALUES (1,?,?,?,?)", [$m, $t, $n, $n]); q("INSERT INTO tips (title,category,make,model,body,created_at,updated_at) VALUES ('T','Motor','opel','ASTRA H','x',?,?)", [$n, $n]); q("INSERT INTO resets (make,model,kind,steps,created_at,updated_at) VALUES ('skoda','fabia 2','Bremsen','x',?,?)", [$n, $n]);
      foreach (rows("SELECT name FROM sqlite_master WHERE type = 'trigger'") as $t) db()->exec('DROP TRIGGER ' . $t['name']); foreach (['screen_software', 'todos', 'stat_work', 'stat_dates', 'stat_customers', 'stat_answers'] as $t) db()->exec("DROP TABLE $t"); db()->exec('PRAGMA user_version = 11');`);
    assert.equal(db("foreach (['vehicles','tips','resets'] as $t) echo json_encode(array_map('array_values', rows(\"SELECT make, model, version FROM $t\"))); echo val('PRAGMA user_version'), val('SELECT COUNT(*) FROM stat_customers');"), '[["Volkswagen","Golf VII",2],["Volkswagen","Golf",1],["Eigenbau","X 1",1]][["Opel","Astra H",2]][["Skoda","Fabia II",2]]151');
    ok('Vorhandene Daten angeglichen');

    // Auswahl im Formular
    const said = async (f) => { await p.waitForSelector(`#f-${f}-liste > *`); return p.locator(`#f-${f}-liste`).innerText(); };
    const make = p.locator('#f-make'), model = p.locator('#f-model'), opts = (f) => p.locator(`#f-${f}-liste .option`), first = async (f) => (await said(f), await opts(f).allInnerTexts())[0];
    await p.goto(base + '?p=formular&typ=fahrzeug&zu=1'); await model.click(); assert.match(await said('model'), /zuerst den Hersteller/);
    await make.click(); assert.match(await said('make'), /^Häufig bei Ihnen\s+Volkswagen\s+Eigenbau\s+Alle/); assert((await opts('make').count()) > 300); await shot('hersteller');
    await make.fill('vw'); assert.equal(await first('make'), 'Volkswagen'); await make.fill('benz'); assert.equal(await first('make'), 'Mercedes-Benz'); await make.fill('volks'); await opts('make').first().click(); assert.equal(await make.inputValue(), 'Volkswagen'); assert.equal(await p.locator('#f-make-liste').isVisible(), false);
    await model.click(); assert((await opts('model').count()) > 80); await model.fill('golf 7'); assert.equal(await first('model'), 'Golf VII'); await model.fill('golf v'); await shot('modell'); assert.equal(await first('model'), 'Golf V');
    await model.press('ArrowDown'); await model.press('ArrowDown'); await model.press('Enter'); assert.match(await model.inputValue(), /^Golf V/); assert.equal(p.url().includes('formular'), true, 'Enter wählt aus und sendet nicht ab');
    await model.fill('Passat B8'); await model.press('Escape'); assert.equal(await p.locator('#f-model-liste').isVisible(), false);
    // Herstellerwechsel leert nur unpassende Modelle aus der Liste
    await make.fill('Opel'); await make.press('Tab'); await p.waitForFunction(() => document.querySelector('#f-model').value === ''); await model.fill('Eigener Umbau'); await make.fill('citroen'); await make.press('Tab'); await p.waitForFunction(() => document.querySelector('#f-make').value === 'Citroën'); assert.equal(await model.inputValue(), 'Eigener Umbau');
    // Freie Eingabe und Vereinheitlichung beim Speichern
    await make.fill('Kutsche <b>'); assert.match(await said('make'), /„Kutsche <b>“ steht nicht in der Liste und wird so übernommen/); await make.press('Tab'); await model.click(); assert.match(await said('model'), /keine Modell-Liste/); await model.fill('Zweispänner');
    await p.click('button:text-is("Speichern")'); await p.waitForURL(/p=fahrzeug&/); assert.match(await p.locator('h1').innerText(), /Kutsche <b> Zweispänner/);
    await p.goto(base + '?p=formular&typ=fahrzeug&zu=1'); const csrf = await p.locator('main [name=csrf]').first().inputValue(); await p.request.post(base + '?p=formular&typ=fahrzeug&zu=1', { form: { csrf, version: '0', make: 'renault', model: 'megane' } }); assert.equal(db("echo val('SELECT make || model FROM vehicles ORDER BY id DESC');"), 'RenaultMégane');
    for (const t of ['tipp', 'reset']) { await p.goto(base + '?p=formular&typ=' + t); await make.fill('merced'); await opts('make').first().click(); await model.fill('w'); await model.fill('sprinter'); assert.equal(await first('model'), 'Sprinter'); }
    // Suche findet andere Schreibweisen
    for (const [page, q, hit] of [['kunden', 'vw golf', 'Test'], ['kunden', 'megane', 'Test'], ['resets', 'Škoda', 'Skoda'], ['tipps', 'ASTRA', 'Opel']]) { await p.goto(base + '?p=' + page + '&q=' + encodeURIComponent(q)); assert((await p.locator('#treffer').innerText()).includes(hit), page + ' ' + q); }
    ok('Auswahl, Tastatur, freie Eingabe, Suche');
    // Handy
    const m = await (await browser.newContext({ storageState: await p.context().storageState(), viewport: { width: 360, height: 640 }, hasTouch: true, isMobile: true, deviceScaleFactor: 2 })).newPage(); await m.goto(base + '?p=formular&typ=fahrzeug&zu=1'); await m.tap('#f-make + button'); await m.waitForSelector('#f-make-liste .option'); await m.fill('#f-make', 'aud'); await m.locator('#f-make-liste .option').first().tap(); assert.equal(await m.inputValue('#f-make'), 'Audi'); await m.tap('#f-model'); await m.waitForSelector('#f-model-liste .option'); assert(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); if (shots) await m.screenshot({ path: path.join(shots, 'c-handy.png') });
    // Liste nicht erreichbar: Felder bleiben benutzbar
    await p.route('**/cars.json*', (r) => r.abort()); await p.goto(base + '?p=formular&typ=fahrzeug&zu=1'); await make.fill('Audi'); assert.match(await said('make'), /nicht erreichbar/); await model.fill('A4'); await p.click('button:text-is("Speichern")'); await p.waitForURL(/p=fahrzeug&/);
    ok('Handy, Ausfall der Liste');
    assert.equal(fs.readFileSync(path.join(data, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, fs.readFileSync(path.join(data, 'php.log'), 'utf8').split('\n').filter((l) => /PHP |WIS/.test(l)).slice(0, 8).join('\n'));
  } finally {
    await browser.close(); php.kill(); fs.rmSync(data, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
