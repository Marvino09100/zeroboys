<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('Dieses System benötigt PHP 8.1 oder neuer. Bitte in Plesk unter "PHP-Einstellungen" umstellen.');
}
umask(0077);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Berlin');

foreach (['pdo_sqlite', 'mbstring', 'ctype', 'openssl'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        exit("Die PHP-Erweiterung $ext fehlt. Bitte in Plesk aktivieren.");
    }
}
foreach (['db', 'auth', 'mfa', 'qr', 'helpers', 'calendar', 'todos', 'entities', 'steps', 'pages', 'legal', 'tv', 'stats'] as $f) {
    require dirname(__DIR__) . "/app/$f.php";
}

header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; manifest-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store');
header_remove('X-Powered-By');

ob_start();
try {
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    } elseif (!$local) {
        header('Location: https://' . preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) . $_SERVER['REQUEST_URI'], true, 301);
        exit;
    }

    // Schutz vor falsch eingestelltem Dokumentenstamm: Sonst wäre die Datenbank herunterladbar.
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($root && str_starts_with(data_dir() . '/', rtrim($root, '/') . '/')) {
        http_response_code(500);
        exit('Unsichere Einstellung: Der Dokumentenstamm muss in Plesk auf den Ordner "public" zeigen. Das System bleibt bis dahin gesperrt.');
    }

    // Der Fernseher fragt ständig nach. Er bekommt deshalb keine Sitzung, nur sein eigenes Geheimnis.
    if (get('p') === 'tv' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        page_tv();
        exit;
    }

    start_session();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], post('csrf'))) {
        fail(403, 'Die Seite war zu lange geöffnet oder Sie wurden abgemeldet. Bitte laden Sie sie neu und versuchen Sie es noch einmal.');
    }

    $page = get('p') ?: 'start';
    $user = current_user();
    if (!val('SELECT COUNT(*) FROM users')) {
        $page = 'einrichtung';
    } elseif ($page === 'einrichtung') {
        $page = 'start';
    }
    if (!$user && !in_array($page, ['einrichtung', 'anmelden', 'bestaetigen', 'passkey', 'abmelden', 'datenschutz'], true)) {
        if ($page === 'koppeln' || $page === 'fernseher') {
            $_SESSION['next'] = url($page, array_filter(['id' => get_id(), 'c' => mb_substr(get('c'), 0, 20)])); // Nach der Anmeldung dort weitermachen
        }
        redirect(url('anmelden'));
    }
    if ($user && $user['must_change'] && !in_array($page, ['passwort', 'abmelden'], true)) {
        redirect(url('passwort'));
    }
    // Ohne Passkey oder Authenticator-App bleibt alles außer der Einrichtung gesperrt.
    if ($user && !$user['must_change'] && !account_ready($user) && !in_array($page, ['sicherheit', 'passkey', 'passwort', 'abmelden'], true)) {
        redirect(url('sicherheit'));
    }

    if ($user && $page === 'start' && isset($_SESSION['next'])) {
        $next = $_SESSION['next'];
        unset($_SESSION['next']);
        redirect($next);
    }

    match ($page) {
        'start' => page_start(),
        'termine' => page_termine(),
        'termin' => page_termin(),
        'vormerkungen' => page_vormerkungen(),
        'vormerkung' => page_vormerkung(),
        'statistik' => page_statistik(),
        'kundenwahl' => page_kundenwahl(),
        'erinnerungen' => page_erinnerungen(),
        'erinnerung' => page_erinnerung(),
        'kunden' => page_kunden(),
        'kunde' => page_kunde(),
        'fahrzeug' => page_fahrzeug(),
        'tipps' => page_tipps(),
        'tipp' => page_tipp(),
        'resets' => page_resets(),
        'reset' => page_reset(),
        'formular' => page_formular(),
        'loeschen' => page_loeschen(),
        'datenauskunft' => page_datenauskunft(),
        'fernseher' => page_fernseher(),
        'fernseherdesign' => page_fernseherdesign(),
        'fernseherweg' => page_fernseherweg(),
        'koppeln' => page_koppeln(),
        'verwaltung' => page_verwaltung(),
        'backup' => page_backup(),
        'rechtliches' => page_rechtliches(),
        'dokument' => page_dokument(),
        'datenschutz' => page_datenschutz(),
        'loeschpruefung' => page_loeschpruefung(),
        'sicherheit' => page_sicherheit(),
        'passkey' => page_passkey(),
        'bestaetigen' => page_bestaetigen(),
        'passwort' => page_passwort(),
        'anmelden' => page_anmelden(),
        'abmelden' => page_abmelden(),
        'einrichtung' => page_einrichtung(),
        default => fail(404, 'Diese Seite gibt es nicht.'),
    };
} catch (Throwable $e) {
    // Einzelheiten nur ins Server-Protokoll, nie an den Browser.
    $ref = bin2hex(random_bytes(4));
    error_log("WIS [$ref] " . $e);
    while (ob_get_level()) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Fehler</title><h1>Es ist ein Fehler aufgetreten</h1><p>Bitte versuchen Sie es erneut. Fehlernummer: ' . $ref . '</p>';
}
