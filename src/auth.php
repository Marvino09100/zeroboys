<?php
declare(strict_types=1);

const TOKEN_TTL = 900;            // Login-Link gilt 15 Minuten
const SESSION_TTL = 30 * 86400;

function admin_emails(): array
{
    return array_values(array_filter(array_map(fn($m) => strtolower(trim($m)), explode(',', config('admin_email'))),
        fn($m) => (bool) filter_var($m, FILTER_VALIDATE_EMAIL)));
}

function set_session_cookie(string $value, int $expires): void
{
    setcookie('zb_session', $value, ['expires' => $expires, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => is_https()]);
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $token = $_COOKIE['zb_session'] ?? '';
        $user = is_string($token) && $token !== ''
            ? (q('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.hash = ? AND s.expires > ?',
                [hash('sha256', $token), time()])->fetch() ?: null)
            : null;
        if ($user) {
            $user['admin'] = in_array($user['email'], admin_emails(), true);
        }
    }
    return $user;
}

/** Verschickt den Login-Link. Wirft nur bei Versandfehlern; zu viele Anfragen werden still verworfen. */
function request_login(string $email, string $lang, string $next = ''): void
{
    if (config('base_url') === '') {
        // Ohne feste Adresse könnte ein gefälschter Host-Header den Link umlenken.
        throw new RuntimeException('base_url fehlt in config.php');
    }
    $now = time();
    q('DELETE FROM login_requests WHERE at < ?', [$now - 3600]);
    q('DELETE FROM login_tokens WHERE expires < ?', [$now]);
    q('DELETE FROM sessions WHERE expires < ?', [$now]);
    $keys = ['m:' . hash('sha256', $email) => 4, 'i:' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') => 15];
    foreach ($keys as $k => $max) {
        if (q('SELECT COUNT(*) FROM login_requests WHERE key = ?', [$k])->fetchColumn() >= $max) {
            return;
        }
    }
    foreach ($keys as $k => $_) {
        q('INSERT INTO login_requests VALUES (?, ?)', [$k, $now]);
    }
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO login_tokens VALUES (?, ?, ?, ?)', [hash('sha256', $token), $email, $lang, $now + TOKEN_TTL]);
    send_mail($email, t('mail_subject', ['site' => config('site_name')], $lang),
        t('mail_body', ['site' => config('site_name'), 'link' => base_url() . url("/login/$token", $lang) . ($next !== '' ? "?next=$next" : '')], $lang));
}

function token_valid(string $token): bool
{
    return (bool) q('SELECT 1 FROM login_tokens WHERE hash = ? AND expires > ?', [hash('sha256', $token), time()])->fetchColumn();
}

/** Löst den Link ein (genau einmal), legt beim ersten Mal das Konto an und meldet an. Gibt die Adresse zurück. */
function redeem_token(string $token): ?string
{
    $hash = hash('sha256', $token);
    $email = q('SELECT email FROM login_tokens WHERE hash = ? AND expires > ?', [$hash, time()])->fetchColumn();
    // Nur wer den Token auch wirklich löscht, wird angemeldet: zwei gleichzeitige Klicks zählen einmal.
    if ($email === false || q('DELETE FROM login_tokens WHERE hash = ?', [$hash])->rowCount() !== 1) {
        return null;
    }
    q('INSERT OR IGNORE INTO users (email, created_at) VALUES (?, ?)', [$email, now()]);
    $id = q('SELECT id FROM users WHERE email = ?', [$email])->fetchColumn();
    $session = bin2hex(random_bytes(32));
    q('INSERT INTO sessions VALUES (?, ?, ?)', [hash('sha256', $session), $id, time() + SESSION_TTL]);
    set_session_cookie($session, time() + SESSION_TTL);
    return $email;
}

function logout(): void
{
    q('DELETE FROM sessions WHERE hash = ?', [hash('sha256', (string) ($_COOKIE['zb_session'] ?? ''))]);
    set_session_cookie('', 1);
}

/** Schutz vor fremden Formularen: Jeder POST muss von dieser Seite selbst kommen. */
function same_origin_post(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'same-origin';
    }
    return strtolower($origin) === strtolower((string) preg_replace('~^(https?://[^/]+).*$~', '$1', base_url()));
}
