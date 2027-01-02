// Testet die Selbstaktualisierung des Raspberry Pi (wis-tv-update aus einrichten.sh) gegen den echten Server.
// Das Gerät ist nachgestellt: eigener Ordner statt /etc und /var, Ersatz für systemctl, sleep und die Einrichtung selbst.
// Aufruf: node tests/pi.js
'use strict';
const { spawn, spawnSync, execFileSync } = require('child_process');
const assert = require('assert');
const crypto = require('crypto');
const fs = require('fs'), os = require('os'), path = require('path');
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'wis-pi-')), root = path.join(tmp, 'server'), data = path.join(tmp, 'data'), pi = path.join(tmp, 'pi');
fs.cpSync(path.join(__dirname, '..', 'server'), root, { recursive: true, filter: (f) => !/server\/data/.test(f) });
fs.mkdirSync(data); fs.mkdirSync(path.join(pi, 'bin'), { recursive: true });
const base = 'http://localhost:8131', env = { ...process.env, WIS_DATA_DIR: data, PHP_CLI_SERVER_WORKERS: '4' };
const db = (code) => execFileSync('php', ['-r', `date_default_timezone_set('Europe/Berlin'); require '${root}/app/db.php'; ${code}`], { env, encoding: 'utf8' });
const sha = (s) => crypto.createHash('sha256').update(s).digest('hex'), key = 'ab'.repeat(32), served = path.join(root, 'app/einrichten.sh');
const original = fs.readFileSync(served, 'utf8');
const f = (n) => path.join(pi, n), write = (n, s, mode) => fs.writeFileSync(f(n), s, { mode }), read = (n) => fs.existsSync(f(n)) ? fs.readFileSync(f(n), 'utf8').trim() : '';

// Aktualisierer aus dem Skript holen und auf den Ordner des Tests umbiegen
const updater = original.match(/wis-tv-update\.neu <<'ENDE'\n([^]*?)\nENDE\n/)[1]
  .replaceAll('/var/lib/wis-tv-update', pi).replaceAll('/etc/wis-tv', f('wis-tv')).replaceAll('/proc/uptime', f('uptime'));
write('update', updater, 0o755);
write('bin/systemctl', `#!/bin/bash\necho "$@" >> ${f('systemctl')}\n`, 0o755);
// Jede Wartezeit zählt die Uhr weiter. „leben“ stellt nach, ob die Anzeige sich beim Server meldet.
write('bin/sleep', `#!/bin/bash\nn=$(cat ${f('uptime')}); echo $((n + $1)) > ${f('uptime')}; echo x >> ${f('pausen')}\n[ "$(wc -l < ${f('pausen')})" -lt 60 ] || kill -9 $PPID\nbash ${f('leben')}\n`, 0o755);
write('wis-tv.schluessel', `X-Wis-Geraet: ${key}\n`);
const seen = (ago) => db(`q('UPDATE screens SET last_seen = ?', [time() - ${ago}]);`);
// Ersatz für das Einrichtungsskript: prüft nur, wie es aufgerufen wird
const script = (version, body = `echo ${version} > ${f('wis-tv.version')}`) => `#!/bin/bash\nVERSION=${version}\n[ "$1" = --automatik ] || exit 9\necho ${version} >> ${f('laeufe')}\n${body}\n# Ende des Skripts\n`;
const run = () => { fs.rmSync(f('pausen'), { force: true }); const r = spawnSync('bash', [f('update')], { env: { ...process.env, PATH: f('bin') + ':' + process.env.PATH, WIS_ADRESSE: base }, encoding: 'utf8', timeout: 60000 }); return r.stdout + r.stderr; };
const reset = (installed = script('1.16.0'), uptime = 5000) => {
  for (const n of ['lage', 'fehler', 'neu.sh', 'laeufe', 'systemctl']) fs.rmSync(f(n), { force: true });
  write('aktuell.sh', installed); write('wis-tv.version', '1.16.0\n'); write('uptime', `${uptime}\n`); write('leben', ''); seen(5); db("q(\"UPDATE screens SET show_kind = ''\");");
};
const serve = (s) => fs.writeFileSync(served, s), state = () => db("$r = row('SELECT version, state FROM screen_software'); echo $r ? implode(' ', $r) : '';");
const reboots = () => read('systemctl').split('\n').filter((l) => l === 'reboot').length;
const php = spawn('php', ['-S', 'localhost:8131', '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', fs.openSync(path.join(tmp, 'php.log'), 'w')], detached: true });
const ok = (n) => console.log('ok  ' + n);

(async () => {
  let failed = false;
  try {
    for (let i = 0; i < 50; i++) { try { await fetch(base); break; } catch { await new Promise((r) => setTimeout(r, 100)); } }
    const ask = async (q, k = key) => (await fetch(`${base}/?p=tv&update=${q}`, { headers: { 'X-Wis-Geraet': k } })).text();
    db(`q("INSERT INTO screens (name, token_hash, created_at, device_hash) VALUES ('Halle', 'x', ?, ?)", [now(), '${sha(key)}']);`);

    // Server: nur gekoppelte Geräte, das ausgelieferte Skript ist das mitgelieferte und hat das Endezeichen
    for (const k of ['', sha(key), 'cd'.repeat(32)]) for (const q of ['stand', 'skript']) assert.equal(await ask(q, k), 'unbekannt');
    assert.equal(await ask('skript'), original); assert.match(await ask('stand'), new RegExp(`^${sha(original)} frei \\d+$`));
    assert(original.endsWith('\n# Ende des Skripts\n')); assert.equal(state(), '', 'Ohne gültige Angaben kein Eintrag');
    await ask(`stand&version=<b>&summe=${'a'.repeat(64)}&meldung=ok`); assert.equal(state(), '');
    ok('Server liefert das Skript nur an gekoppelte Geräte');

    reset(original); run(); assert.equal(read('laeufe'), ''); assert.equal(reboots(), 0); assert.match(state(), /^\d+\.\d+\.\d+ ok$/);
    ok('Gleiche Fassung: nichts zu tun');

    // Neue Fassung: einspielen, neu starten, beobachten, behalten
    const v2 = script('1.17.0'); serve(v2); reset(); run();
    assert.equal(read('laeufe'), '1.17.0'); assert.equal(read('lage'), 'probe'); assert.equal(reboots(), 1);
    write('uptime', '180\n'); run(); assert.equal(read('lage'), 'ok'); assert.equal(read('aktuell.sh'), v2.trim()); assert.equal(reboots(), 1); assert.equal(state(), '1.17.0 ok');
    ok('Neue Fassung wird eingespielt und nach dem Neustart bestätigt');

    // Warten: während jemand etwas zeigt und in den ersten zehn Minuten
    reset(undefined, 180); db("q(\"UPDATE screens SET show_kind = 'tipp', show_id = 1, changed_at = ?\", [time()]);");
    write('leben', `[ "$(wc -l < ${f('pausen')})" -lt 10 ] || WIS_DATA_DIR=${data} php -r 'require "${root}/app/db.php"; q("UPDATE screens SET show_kind = \\"\\"");'`);
    run(); assert.equal(read('pausen').split('\n').length, 10); assert.equal(read('lage'), 'probe');
    reset(undefined, 180); run(); assert(+read('uptime') >= 600); assert.equal(read('lage'), 'probe');
    ok('Wartet, bis der Bildschirm frei ist und das Gerät zehn Minuten läuft');

    // Schwarzer Bildschirm: Seite meldet sich nicht, zurück, am selben Tag nicht noch einmal, höchstens zweimal
    reset(); run(); seen(900); run(); assert.equal(read('laeufe'), '1.17.0\n1.16.0'); assert.equal(read('lage'), 'ok'); assert.equal(read('wis-tv.version'), '1.16.0'); assert.equal(reboots(), 2);
    run(); assert.equal(read('laeufe'), '1.17.0\n1.16.0', 'Am selben Tag kein zweiter Versuch'); assert.equal(state(), '1.16.0 fehler');
    write('fehler', `${sha(v2)} 1 2020-01-01\n`); run(); run(); assert.match(read('fehler'), / 2 /); write('fehler', `${sha(v2)} 2 2020-01-01\n`);
    const before = read('laeufe'); run(); assert.equal(read('laeufe'), before, 'Nach zwei Versuchen Schluss');
    serve(script('1.17.1')); run(); assert.equal(read('lage'), 'probe', 'Eine neuere Fassung bekommt wieder eine Chance'); seen(5); run(); assert.equal(read('fehler'), ''); assert.equal(state(), '1.17.1 ok');
    ok('Meldet sich die Anzeige nicht, kommt die vorherige Fassung zurück');

    // Fehler beim Einspielen
    serve(script('1.18.0', `rm -f ${f('wis-tv.version')}; exit 1`)); reset(); run(); assert.equal(read('laeufe'), '1.18.0\n1.16.0'); assert.equal(read('wis-tv.version'), '1.16.0'); assert.match(read('fehler'), / 1 /);
    serve(script('1.18.0', `rm -f ${f('wis-tv.version')}`)); reset(); run(); assert.equal(read('laeufe'), '1.18.0\n1.16.0', 'Nicht bis zum Ende gelaufen');
    serve(script('1.18.0', 'exit 75')); reset(); run(); assert.equal(read('laeufe'), '1.18.0'); assert.equal(read('lage'), 'ok'); assert.equal(read('fehler'), ''); assert.equal(reboots(), 0);
    for (const bad of [v2.replace('# Ende des Skripts\n', ''), v2.replace('echo 1.17.0 >>', 'if echo 1.17.0 >>')]) { serve(bad); reset(); run(); assert.equal(read('laeufe'), ''); assert.equal(read('lage'), ''); }
    ok('Fehlgeschlagene, unvollständige und verschobene Einrichtung');

    // Stromausfall in jedem Abschnitt: beim nächsten Einschalten geht es richtig weiter
    serve(v2); reset(); write('neu.sh', v2); write('lage', 'neu\n'); fs.rmSync(f('wis-tv.version')); run(); assert.equal(read('laeufe'), '1.17.0'); assert.equal(read('lage'), 'probe');
    reset(); write('neu.sh', script('1.17.0', 'exit 75')); write('lage', 'neu\n'); fs.rmSync(f('wis-tv.version')); run(); assert.equal(read('lage'), 'neu', 'Halb eingespielt und ohne Netz: später weiter');
    reset(script('1.16.0', `echo 1.16.0 > ${f('wis-tv.version')}`)); write('neu.sh', v2); write('fehler', `${sha(v2)} 1 2020-01-01\n`); write('lage', 'zurueck\n'); run(); assert.equal(read('laeufe'), '1.16.0'); assert.equal(read('lage'), 'ok'); assert.match(read('fehler'), / 1 2020/);
    ok('Nach einem Stromausfall geht es richtig weiter');

    // Ohne Server wird nicht geurteilt
    reset(); write('neu.sh', v2); write('lage', 'probe\n'); process.kill(-php.pid); run(); assert.equal(read('laeufe'), ''); assert.equal(read('lage'), 'probe');
    for (const n of ['lage', 'neu.sh']) fs.rmSync(f(n), { force: true }); run(); assert.equal(read('laeufe'), ''); assert.equal(read('pausen').split('\n').length, 5);
    ok('Ohne Verbindung ändert sich nichts');
    assert.equal(fs.readFileSync(path.join(tmp, 'php.log'), 'utf8').match(/(PHP )?(Warning|Notice|Deprecated|Fatal)|WIS \[/g), null);
  } catch (e) {
    failed = true; console.error('FEHLER', e, { lage: read('lage'), laeufe: read('laeufe'), fehler: read('fehler') });
  } finally {
    try { process.kill(-php.pid); } catch {} fs.rmSync(tmp, { recursive: true, force: true }); process.exit(failed ? 1 : 0);
  }
})();
