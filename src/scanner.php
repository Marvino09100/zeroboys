<?php
declare(strict_types=1);

/**
 * Durchsucht die hinterlegten Feeds und legt passende Artikel als Vorschlag ab.
 * Veröffentlicht nie selbst: Freischalten kann nur der Admin.
 */

const SCAN_MAX_AGE_DAYS = 45;
const SCAN_MIN_SCORE = 2;

const SCAN_TOPICS = [
    'tresor-codes' => ['/\b(safe codes?|tresor|safe combination|vault code)/iu', 4],
    'cheats' => ['/\bcheats?\b|cheat[- ]?codes?/iu', 4],
    'easter-eggs' => ['/easter[- ]?eggs?|anspielung|\breferences?\b/iu', 4],
    'geheimnisse' => ['/\bsecrets?\b|geheim|hidden|versteckt|myster|\bufos?\b|bigfoot|skunk ape/iu', 3],
    'sammelobjekte' => ['/collectibles?|sammelobjekt|sammelkarten|100 ?%|100 percent/iu', 3],
    'waffen-und-autos' => ['/legendary weapons?|legendäre waffen|rare cars?|seltene autos|weapon locations?/iu', 3],
    'tipps' => ['/\btips?\b|\btipps?\b|\btricks?\b|beginner|einsteiger|\bguide\b/iu', 2],
];

function topic_of(string $title, string $excerpt): array
{
    $best = ['tipps', 0];
    $score = 0;
    foreach (SCAN_TOPICS as $cat => [$re, $weight]) {
        $s = preg_match($re, $title) ? $weight * 2 : (preg_match($re, $excerpt) ? $weight : 0);
        $score += $s;
        if ($s > $best[1]) {
            $best = [$cat, $s];
        }
    }
    // Reine Gerüchte, Verkaufs- und Leak-Meldungen nach unten.
    if (preg_match('/\b(rumou?rs?|gerücht|leaks?|pre-?order|vorbestell|stock|aktie|deal)\b/iu', $title)) {
        $score -= 4;
    }
    return [$best[0], $score];
}

function is_gta6(string $text): bool
{
    return (bool) preg_match('/\b(gta|grand theft auto)[ -]?(6|vi)\b/iu', $text);
}

/** URL ohne Tracking-Anhängsel, damit derselbe Artikel nicht doppelt erscheint. */
function normalize_url(string $url): string
{
    $p = parse_url($url);
    parse_str($p['query'] ?? '', $args);
    $args = array_filter($args, fn($k) => !preg_match('/^(utm_|fbclid|gclid|oc$|ref$)/', (string) $k), ARRAY_FILTER_USE_KEY);
    ksort($args);
    $host = preg_replace('/^www\./', '', strtolower($p['host'] ?? ''));
    return $host . rtrim($p['path'] ?? '', '/') . ($args ? '?' . http_build_query($args) : '');
}

function plain(string $html): string
{
    $t = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string) preg_replace('/\s+/u', ' ', $t));
}

/** RSS 2.0, RSS 1.0 und Atom. */
function parse_feed(string $xml): array
{
    $old = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($old);
    if (!$ok) {
        throw new RuntimeException('Antwort ist kein gültiger Feed');
    }
    $xp = new DOMXPath($doc);
    $items = [];
    foreach ($xp->query('//*[local-name()="item" or local-name()="entry"]') as $n) {
        $get = fn(string $names) => (string) $xp->evaluate("string(*[$names][1])", $n);
        $link = trim($get('local-name()="link" and normalize-space()'));
        if ($link === '') {
            $link = (string) $xp->evaluate('string(*[local-name()="link" and (not(@rel) or @rel="alternate")]/@href)', $n);
        }
        $time = strtotime($get('local-name()="pubDate" or local-name()="published" or local-name()="date"')
            ?: $get('local-name()="updated"'));
        $items[] = [
            'title' => plain($get('local-name()="title"')),
            'excerpt' => mb_substr(plain($get('local-name()="description" or local-name()="summary" or local-name()="content"')), 0, 600),
            'url' => $link,
            'time' => $time ?: null,
        ];
    }
    return $items;
}

function fetch_url(string $url): string
{
    $body = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20, CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => 'ChecklistFeedReader/1.0',
        CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$body): int {
            $body .= $chunk;
            return strlen($body) > 5_000_000 ? 0 : strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    if (!$ok) {
        throw new RuntimeException("Abruf fehlgeschlagen: $err");
    }
    if ($status !== 200) {
        throw new RuntimeException("Server antwortet mit HTTP $status");
    }
    return $body;
}

/** Speichert passende Artikel. Gibt die Zahl der neuen Vorschläge zurück. */
function store_items(array $items, string $source, array &$knownTitles): int
{
    $new = 0;
    foreach ($items as $it) {
        if ($it['title'] === '' || !http_url($it['url']) || !is_gta6($it['title'] . ' ' . $it['excerpt'])) {
            continue;
        }
        if ($it['time'] && $it['time'] < time() - SCAN_MAX_AGE_DAYS * 86400) {
            continue;
        }
        // Google News wiederholt im Auszug nur die Überschrift.
        if (str_starts_with($it['excerpt'], mb_substr((string) preg_replace('/ [-–|] [^-–|]{2,40}$/u', '', $it['title']), 0, 60))) {
            $it['excerpt'] = '';
        }
        [$cat, $score] = topic_of($it['title'], $it['excerpt']);
        if ($score < SCAN_MIN_SCORE) {
            continue;
        }
        // Google News hängt " - Name der Seite" an. Ohne das erkennt man Dubletten besser.
        $key = slugify((string) preg_replace('/ [-–|] [^-–|]{2,40}$/u', '', $it['title']));
        if (isset($knownTitles[$key])) {
            continue;
        }
        $st = q('INSERT OR IGNORE INTO suggestions (title, excerpt, url, url_hash, category, score, source, published_at, found_at)
                 VALUES (?,?,?,?,?,?,?,?,?)', [
            mb_substr($it['title'], 0, 250), $it['excerpt'], $it['url'], sha1(normalize_url($it['url'])),
            $cat, $score, $source, $it['time'] ? gmdate('Y-m-d\TH:i:s\Z', $it['time']) : null, now(),
        ]);
        $knownTitles[$key] = true;
        $new += $st->rowCount();
    }
    return $new;
}

function run_scan(?callable $fetch = null): array
{
    $fetch ??= 'fetch_url';
    $lock = fopen(config('db_path') . '.scan.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        return ['new' => 0, 'failed' => 0, 'log' => ['Eine Suche läuft bereits.']];
    }
    $known = [];
    foreach (q('SELECT title FROM suggestions') as $r) {
        $known[slugify((string) preg_replace('/ [-–|] [^-–|]{2,40}$/u', '', $r['title']))] = true;
    }
    $total = $failed = 0;
    $log = [];
    foreach (q('SELECT * FROM sources WHERE enabled = 1 ORDER BY id')->fetchAll() as $s) {
        try {
            $items = parse_feed($fetch($s['url']));
            $n = store_items($items, $s['name'], $known);
            $total += $n;
            $msg = count($items) . " Artikel gelesen, $n neu";
        } catch (Throwable $t) {
            $failed++;
            $msg = 'Fehler: ' . $t->getMessage();
        }
        q('UPDATE sources SET last_run = ?, last_result = ? WHERE id = ?', [now(), $msg, $s['id']]);
        $log[] = "{$s['name']}: $msg";
    }
    set_setting('last_scan', now());
    foreach ($total > 0 ? admin_emails() : [] as $to) {
        try {
            send_mail($to, "$total neue Vorschläge zum Freischalten", 'Zum Prüfen: ' . base_url() . "/admin\n");
        } catch (Throwable $t) {
            $log[] = 'Benachrichtigung nicht verschickt: ' . $t->getMessage();
        }
    }
    flock($lock, LOCK_UN);
    return ['new' => $total, 'failed' => $failed, 'log' => $log];
}
