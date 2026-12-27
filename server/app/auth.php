<?php
declare(strict_types=1);

const SESSION_IDLE = 2 * 3600;   // Abmeldung nach 2 Stunden ohne Aktivität
const SESSION_MAX = 12 * 3600;   // spätestens nach 12 Stunden
const PASSWORD_MIN = 10;

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function start_session(): void
{
    // Eigener Ordner: Plesk räumt den gemeinsamen Ordner sonst nach 24 Minuten auf.
    session_save_path(data_dir() . '/sessions');
    ini_set('session.gc_maxlifetime', (string) SESSION_IDLE);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(is_https() ? '__Host-wis' : 'wis');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $t = time();
    if (isset($_SESSION['uid']) && ($t - $_SESSION['seen'] > SESSION_IDLE || $t - $_SESSION['login'] > SESSION_MAX)) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Sie wurden aus Sicherheitsgründen automatisch abgemeldet.', 'info');
    }
    $_SESSION['seen'] = $t;
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function current_user(): ?array
{
    static $cache = [];
    $uid = $_SESSION['uid'] ?? null;
    if ($uid === null) {
        return null;
    }
    if (!array_key_exists($uid, $cache)) {
        // epoch wird bei jeder Passwortänderung erhöht und beendet damit alle anderen Sitzungen.
        $cache[$uid] = row('SELECT * FROM users WHERE id = ? AND active = 1 AND epoch = ?', [$uid, $_SESSION['epoch']]);
    }
    return $cache[$uid];
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

const ROLES = ['mitarbeiter' => 'Mitarbeiter', 'manager' => 'Manager', 'admin' => 'Administrator'];

/** Manager und Administratoren: alle Rechte an Kunden, Terminen, Tipps und Service-Resets, auch Löschen. */
function can_manage(): bool
{
    return in_array(current_user()['role'] ?? '', ['admin', 'manager'], true);
}

function require_manager(): void
{
    if (!can_manage()) {
        fail(403, 'Diese Funktion ist Managern und Administratoren vorbehalten.');
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        fail(403, 'Diese Funktion ist Administratoren vorbehalten.');
    }
}

function login_session(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['pending'], $_SESSION['wa'], $_SESSION['sudo']);
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['epoch'] = (int) $user['epoch'];
    $_SESSION['login'] = $_SESSION['seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/**
 * Zählt einen Versuch und sagt, ob er noch erlaubt ist (Fenster 15 Minuten).
 * Erst zählen, dann prüfen: so helfen auch parallele Anfragen beim Raten nicht.
 */
function throttle(string $key, int $perBoth, int $perIp, int $perKey): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return transaction(function () use ($key, $ip, $perBoth, $perIp, $perKey) {
        q('DELETE FROM login_attempts WHERE at < ?', [time() - 900]);
        $n = row('SELECT COALESCE(SUM(username = ? AND ip = ?), 0) both, COALESCE(SUM(ip = ?), 0) ip,
                  COALESCE(SUM(username = ?), 0) name FROM login_attempts', [$key, $ip, $ip, $key]);
        if ($n['both'] >= $perBoth || $n['ip'] >= $perIp || $n['name'] >= $perKey) {
            return false;
        }
        q('INSERT INTO login_attempts (username, ip, at) VALUES (?, ?, ?)', [$key, $ip, time()]);
        return true;
    });
}

/**
 * Prüft Benutzername und Passwort. Gibt bei Misserfolg eine Fehlermeldung zurück, sonst null.
 * Mit eingerichtetem zweiten Faktor ist die Person danach noch nicht angemeldet, nur vorgemerkt.
 */
function attempt_login(string $username, string $password): ?string
{
    $key = 'pw:' . mb_substr(fold(trim($username)), 0, 100);
    if (!throttle($key, 5, 25, 50)) {
        return 'Zu viele Fehlversuche. Bitte warten Sie 15 Minuten.';
    }
    $user = row('SELECT * FROM users WHERE username = ? AND active = 1', [trim($username)]);
    // Auch ohne Treffer rechnen, damit die Antwortzeit keine Benutzernamen verrät.
    static $dummy = null;
    $hash = $user['password_hash'] ?? ($dummy ??= password_hash('kein-benutzer', PASSWORD_DEFAULT));
    if (!password_verify($password, $hash) || !$user) {
        audit('Anmeldung fehlgeschlagen', 'benutzer', $user ? (int) $user['id'] : null);
        return 'Benutzername oder Passwort ist falsch.';
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    q('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$key, $_SERVER['REMOTE_ADDR'] ?? '']);
    if (has_factor($user)) {
        session_regenerate_id(true);
        $_SESSION['pending'] = ['uid' => (int) $user['id'], 'epoch' => (int) $user['epoch'], 'time' => time()];
    } else {
        complete_login($user, 'nur Passwort, zweiter Faktor fehlt noch');
    }
    return null;
}

/** Schließt die Anmeldung ab, nachdem alle nötigen Faktoren geprüft sind. */
function complete_login(array $user, string $how): void
{
    q('UPDATE users SET last_login = ? WHERE id = ?', [now(), $user['id']]);
    login_session($user);
    audit("Anmeldung ($how)", 'benutzer', (int) $user['id'], (int) $user['id']);
    try {
        cleanup();
        backup_daily();
    } catch (Throwable $e) {
        error_log('WIS Backup: ' . $e->getMessage());
    }
}

function password_error(string $pw, string $username): ?string
{
    if (mb_strlen($pw) < PASSWORD_MIN) {
        return 'Das Passwort muss mindestens ' . PASSWORD_MIN . ' Zeichen lang sein.';
    }
    if (strlen($pw) > 72) {
        return 'Das Passwort ist zu lang (höchstens 72 Zeichen, Umlaute zählen doppelt).';
    }
    if ($username !== '' && str_contains(fold($pw), fold($username))) {
        return 'Das Passwort darf den Benutzernamen nicht enthalten.';
    }
    if (count(array_unique(mb_str_split($pw))) < 5) {
        return 'Das Passwort ist zu einfach. Verwenden Sie mehr verschiedene Zeichen.';
    }
    return null;
}

function set_password(int $id, string $pw, bool $mustChange): void
{
    q('UPDATE users SET password_hash = ?, must_change = ?, epoch = epoch + 1 WHERE id = ?',
        [password_hash($pw, PASSWORD_DEFAULT), (int) $mustChange, $id]);
}

/** Der Einrichtungscode steht nur auf dem Server. So kann kein Fremder die Erstanmeldung übernehmen. */
function setup_code(): string
{
    $file = data_dir() . '/einrichtungscode.txt';
    $h = @fopen($file, 'x');
    if ($h) {
        chmod($file, 0600);
        fwrite($h, strtoupper(bin2hex(random_bytes(6))));
        fclose($h);
    }
    return trim((string) file_get_contents($file));
}
