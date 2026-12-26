<?php
// Aufruf: php tests/run.php   (nutzt eine Wegwerf-Datenbank, keine Netzverbindung nach außen)
$dir = sys_get_temp_dir() . '/zb-test-' . getmypid();
mkdir($dir);
$port = 20000 + getmypid() % 20000;
file_put_contents("$dir/config.php", '<?php return ' . var_export([
    'base_url' => 'https://test.example', 'db_path' => "$dir/t.sqlite", 'mail_log' => "$dir/mail", 'admin_email' => 'Admin@Test.example',
    'languages' => 'de,en,es', 'openai_key' => 'x', 'openai_url' => "http://127.0.0.1:$port/",
], true) . ';');
putenv("ZB_CONFIG=$dir/config.php");
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/web.php';

$bad = 0;
function check(string $name, bool $ok): void
{
    global $bad;
    echo $ok ? 'ok    ' : 'FEHLER', " $name\n";
    $bad += $ok ? 0 : 1;
}

// Startbestand
$all = q('SELECT * FROM entries')->fetchAll();
check('Startbestand geladen', count($all) === count(require ROOT . '/seed/entries.php'));
check('Codes gültig', !array_filter($all, fn($e) => $e['code'] !== '' && !is_dpad($e['code']) && !preg_match('/^\d+$/', $e['code'])));
check('Kategorien gültig', !array_filter($all, fn($e) => !in_array($e['category'], CATEGORIES, true) || !in_array($e['trust'], TRUST, true)));
check('Alles auf Englisch', count(entries('1', [], 'e.id', 'en')) === count($all));
foreach (['en', 'es', 'fr'] as $l) {
    check("Sprachdatei $l vollständig", !array_diff_key(strings('de'), strings($l)) && array_keys(strings($l)['cats']) === array_keys(strings('de')['cats']));
}

// Suche im Netz
$day = date(DATE_RSS);
$rss = "<?xml version='1.0'?><rss><channel>
<item><title>GTA 6: Neues Easter Egg am Leuchtturm entdeckt - Beispielseite</title><link>https://www.a.example/x?utm_source=rss</link><description>&lt;b&gt;Fund&lt;/b&gt; &amp;amp; Ort</description><pubDate>$day</pubDate></item>
<item><title>Gleicher Artikel, GTA VI Easter Egg</title><link>https://a.example/x/</link><pubDate>$day</pubDate></item>
<item><title>GTA 6: Neues Easter Egg am Leuchtturm entdeckt - Andere Seite</title><link>https://b.example/y</link><pubDate>$day</pubDate></item>
<item><title>GTA 5 Easter Egg</title><link>https://a.example/gta5</link><pubDate>$day</pubDate></item>
<item><title>GTA 6 Easter Egg von früher</title><link>https://a.example/alt</link><pubDate>Mon, 01 Jan 2024 00:00:00 GMT</pubDate></item>
<item><title>GTA 6 Verkaufszahlen</title><link>https://a.example/zahlen</link><pubDate>$day</pubDate></item>
<item><title>GTA 6 Easter Egg böse</title><link>javascript:alert(1)</link><pubDate>$day</pubDate></item></channel></rss>";
$atom = "<feed xmlns='http://www.w3.org/2005/Atom'><entry><title>GTA VI cheat codes</title><link href='https://c.example/z'/><updated>" . date(DATE_ATOM) . '</updated></entry></feed>';
q('DELETE FROM sources');
q("INSERT INTO sources (name, url) VALUES ('rss','https://r'),('atom','https://a'),('kaputt','https://k')");
$fetch = fn($u) => ['https://r' => $rss, 'https://a' => $atom, 'https://k' => '<html>nein'][$u];
$r = run_scan($fetch);
$s = q('SELECT * FROM suggestions ORDER BY id')->fetchAll();
check('Nur passende, neue Artikel', $r['new'] === 2 && count($s) === 2);
check('Thema erkannt', $s[0]['category'] === 'easter-eggs' && $s[1]['category'] === 'cheats');
check('HTML im Auszug entfernt', $s[0]['excerpt'] === 'Fund & Ort');
check('Kaputter Feed stoppt den Rest nicht', $r['failed'] === 1);
check('Nichts automatisch veröffentlicht', (int) q('SELECT COUNT(*) FROM entries')->fetchColumn() === count($all));
check('Admin benachrichtigt', str_contains(file_get_contents("$dir/mail"), 'To: admin@test.example'));
check('Zweiter Lauf findet nichts doppelt', run_scan($fetch)['new'] === 0);
q("UPDATE suggestions SET status = 'abgelehnt'");
check('Abgelehntes kommt nicht wieder', run_scan($fetch)['new'] === 0);

// Login
unlink("$dir/mail");
request_login('spieler@test.example', 'de');
preg_match('~https://test\.example/login/([0-9a-f]{64})~', file_get_contents("$dir/mail"), $m);
check('Login-Link verschickt', isset($m[1]));
check('Token steht nicht im Klartext in der Datenbank', !q('SELECT 1 FROM login_tokens WHERE hash = ?', [$m[1]])->fetchColumn());
check('Link gilt', token_valid($m[1]));
check('Link meldet an', @redeem_token($m[1]) === 'spieler@test.example');
check('Link gilt nur einmal', @redeem_token($m[1]) === null);
q('INSERT INTO login_tokens VALUES (?, ?, ?, ?)', [hash('sha256', 'alt'), 'a@b.de', 'de', time() - 1]);
check('Abgelaufener Link gilt nicht', @redeem_token('alt') === null);
for ($i = 0; $i < 8; $i++) {
    request_login('spieler@test.example', 'de');
}
check('Höchstens 4 Mails pro Stunde und Adresse', substr_count(file_get_contents("$dir/mail"), 'To:') === 4);

// Karte
$places = require ROOT . '/seed/places.php';
check('Alle Orte liegen auf der Karte', count($places) === 143 && !array_filter($places, fn($p) => map_point($p[1], $p[2]) === null));
$titles = array_column($all, 'title');
check('Positionen gehören zu Einträgen', !array_diff(array_keys(require ROOT . '/seed/positions.php'), $titles));
check('Nächster Ort stimmt', near_place(8.3, 7.4) === 'Dalton Island' && near_place(2.6, 4.45) === 'Port Gellhorn');
$good = ['kind' => 'geld', 'title' => 'Koffer', 'body' => 'Unter der Brücke im Wasser.', 'x' => 5.5, 'y' => 8.8];
check('Gültiger Ort wird angenommen', check_spot($good)[1] === '');
foreach (['kind' => 'x', 'title' => 'ab', 'body' => 'kurz', 'x' => 9.5, 'y' => 'NAN'] as $k => $v) {
    check("Ungültiger Ort wird abgelehnt: $k", check_spot([$k => $v] + $good)[1] !== '');
}
$uid = (int) q("SELECT id FROM users WHERE email = 'spieler@test.example'")->fetchColumn();
foreach (['offen', 'online'] as $st) {
    q("INSERT INTO spots (user_id, kind, title, body, x, y, lang, status, created_at) VALUES (?, 'geld', ?, 'Text', 1, 1, 'de', ?, ?)", [$uid, $st, $st, now()]);
}
$seen = fn($u) => array_column(array_filter(map_spots($u), fn($s) => $s['id'][0] === 's'), 'title');
check('Ungeprüfte Orte sieht nur, wer sie eingetragen hat', $seen(null) === ['online'] && $seen(['id' => $uid]) === ['offen', 'online']);

// Übersetzer gegen einen nachgestellten Dienst
file_put_contents("$dir/mock.php", <<<'P'
<?php $in = json_decode(file_get_contents('php://input'), true);
$f = json_decode($in['messages'][1]['content'], true);
if (str_contains($f['title'], 'KAPUTT')) { http_response_code(401); echo '{"error":{"message":"Schlüssel abgelaufen"}}'; exit; }
echo json_encode(['choices' => [['message' => ['content' => json_encode(array_map(fn($v) => $v === '' ? '' : "ES $v", $f))]]]]);
P);
$srv = proc_open(['php', '-S', "127.0.0.1:$port", "$dir/mock.php"], [2 => ['file', '/dev/null', 'w'], 1 => ['file', '/dev/null', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100_000);
}
check('Fehlende Übersetzungen erkannt', count(missing_translations()) === count($all));
translate_missing(1);
$es = entries('1', [], 'e.id', 'es');
check('Übersetzung gespeichert', count($es) === 1 && str_starts_with($es[0]['title'], 'ES '));
$first = $all[0];
save_entry(['title' => 'KAPUTT'] + $first, (int) $first['id']);
check('Änderung macht Übersetzung veraltet', in_array('en', array_column(array_filter(missing_translations(), fn($x) => $x[0]['id'] === $first['id']), 1)));
check('Adresse bleibt nach Umbenennen gleich', q('SELECT slug FROM entries WHERE id = ?', [$first['id']])->fetchColumn() === $first['slug']);
$t = translate_missing(5);
check('Fehler des Dienstes wird gemeldet', !$t['ok'] && str_contains($t['message'], 'Schlüssel abgelaufen'));
proc_terminate($srv);

array_map('unlink', glob("$dir/*"));
rmdir($dir);
echo $bad ? "\n$bad Fehler\n" : "\nAlles in Ordnung\n";
exit($bad ? 1 : 0);
