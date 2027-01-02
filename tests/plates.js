// Testet die einheitliche Schreibweise der Kennzeichen auf Server und im Browser.
// Aufruf: node tests/plates.js
'use strict';
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const assert = require('assert'), fs = require('fs'), os = require('os'), path = require('path');
const root = path.join(__dirname, '..', 'server');
const php = (code, env = {}) => execFileSync('php', ['-r', `mb_internal_encoding('UTF-8'); require '${root}/app/db.php'; ${code}`], { env: { ...process.env, ...env }, encoding: 'utf8' });
const same = { // Eingabe: erwartet, null = unklar
  'hgw m 201': 'HGW M 201', 'HGW-M 201': 'HGW M 201', 'HGW-M201': 'HGW M 201', 'hgw - m - 201': 'HGW M 201', ' HGW  M  201 ': 'HGW M 201', 'K-AB 1234E': 'K AB 1234E', 'k ab 1234 e': 'K AB 1234E',
  'M:AB 7 H': 'M AB 7H', 'lö-we 12': 'LÖ WE 12', 'HGWAB12': 'HGW AB 12', 'B-AB1234': 'B AB 1234', 'HGWM201': null, 'HGWM 201': null, 'KAB1234': null, 'KA201': null,
  'HGW 201': 'HGW 201', 'Y-123456': 'Y-123456', 'ABC 123': 'ABC 123', 'AB-123-CD': 'AB-123-CD', 'W 12345A': 'W 12345A', 'HGW 06123': 'HGW 06123', 'B-AB 0123': 'B-AB 0123', 'WA 12345': 'WA 12345', '': '',
};
(async () => {
  const input = JSON.stringify(Object.keys(same)).replace(/'/g, "\\'");
  const out = JSON.parse(php(`echo json_encode(array_map(fn ($s) => [plate_format($s), plate_unclear(plate_format($s))], json_decode('${input}')));`));
  Object.entries(same).forEach(([i, want], n) => { assert.equal(out[n][1], want === null, i); if (want !== null) assert.equal(out[n][0], want, i); assert.equal(php(`echo plate_format('${out[n][0]}');`), out[n][0], 'zweimal anwenden ändert nichts'); });
  console.log('ok  Schreibweise auf dem Server');
  const browser = await chromium.launch();
  const data = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-kfz-'));
  try {
    const p = await browser.newPage();
    await p.setContent('<input data-plate>'); await p.addScriptTag({ path: path.join(root, 'public/assets/app.js') });
    for (const [n, i] of Object.keys(same).entries()) { const v = await p.evaluate((x) => { const e = document.querySelector('input'); e.value = x; e.dispatchEvent(new Event('change')); return e.value; }, i); assert.equal(v, out[n][0], 'Browser: ' + i); }
    console.log('ok  Gleiche Schreibweise im Browser');
    // Vorhandene Kennzeichen beim Update vereinheitlichen
    const env = { WIS_DATA_DIR: data };
    php(`q("INSERT INTO customers (last_name,created_at,updated_at) VALUES ('A','x','x')"); foreach (['hgw-m 201','K AB 12','HGWM201','AB-123-CD'] as $k) q("INSERT INTO vehicles (customer_id,make,plate,created_at,updated_at) VALUES (1,'BMW',?,'x','x')", [$k]); foreach (rows("SELECT name FROM sqlite_master WHERE type = 'trigger'") as $t) db()->exec('DROP TRIGGER ' . $t['name']); db()->exec('DROP TABLE todos; DROP TABLE stat_work; DROP TABLE stat_dates; DROP TABLE stat_customers; DROP TABLE stat_answers; DROP TABLE attendance; ALTER TABLE users DROP COLUMN attends; DROP TABLE checklist; DROP TABLE screen_images; DROP TABLE screen_software; DROP TABLE screens; DROP TABLE pairings; PRAGMA user_version = 5');`, env);
    assert.equal(php(`echo json_encode(array_map('array_values', rows('SELECT plate, version FROM vehicles ORDER BY id')));`, env), '[["HGW M 201",2],["K AB 12",1],["HGWM201",1],["AB-123-CD",1]]');
    console.log('ok  Vorhandene Kennzeichen vereinheitlicht');
  } catch (e) { console.error('FEHLER', e); process.exitCode = 1; } finally { await browser.close(); fs.rmSync(data, { recursive: true, force: true }); }
})().catch((e) => { console.error('FEHLER', e); process.exit(1); });
