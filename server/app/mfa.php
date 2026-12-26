<?php
declare(strict_types=1);

// Zweiter Faktor: Passkeys (WebAuthn), Authenticator-App (TOTP, RFC 6238) und Notfallcodes.

const SUDO_TIME = 600;       // Nach 10 Minuten vor Änderungen an der Anmeldung erneut nach dem Passwort fragen
const PENDING_TIME = 300;    // Zeit für die Eingabe des zweiten Faktors
const RECOVERY_COUNT = 8;

function b64u(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function b64u_decode(string $s): string
{
    $r = base64_decode(strtr($s, '-_', '+/'), true);
    return $r === false ? '' : $r;
}

function has_factor(array $u): bool
{
    return $u['totp_secret'] !== '' || (bool) val('SELECT 1 FROM passkeys WHERE user_id = ? LIMIT 1', [$u['id']]);
}

/** Darf diese Person schon mit dem System arbeiten? Vorher sind Passwortwechsel und zweiter Faktor fällig. */
function account_ready(array $u): bool
{
    return !$u['must_change'] && has_factor($u) && empty($_SESSION['codes']);
}

/** Entfernt alle Faktoren. Die Person muss danach bei der nächsten Anmeldung einen neuen einrichten. */
function reset_factors(int $id): void
{
    q('DELETE FROM passkeys WHERE user_id = ?', [$id]);
    q('DELETE FROM recovery_codes WHERE user_id = ?', [$id]);
    q("UPDATE users SET totp_secret = '', totp_last = 0, epoch = epoch + 1 WHERE id = ?", [$id]);
}

/* ---------- Schlüssel für gespeicherte Geheimnisse ---------- */

/** Liegt neben der Datenbank, aber nicht in Backups. Ein Backup allein verrät daher keine App-Geheimnisse. */
function secret_key(): string
{
    $file = data_dir() . '/schluessel.bin';
    if (!is_file($file)) {
        $tmp = $file . '.' . bin2hex(random_bytes(4));
        file_put_contents($tmp, random_bytes(32));
        chmod($tmp, 0600);
        @link($tmp, $file) || is_file($file) || rename($tmp, $file); // Bei zwei gleichzeitigen Aufrufen gewinnt der erste
        @unlink($tmp);
    }
    $key = (string) file_get_contents($file);
    if (strlen($key) !== 32) {
        throw new RuntimeException('Schlüsseldatei ist beschädigt: ' . $file);
    }
    return $key;
}

function encrypt_secret(string $plain): string
{
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', secret_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}

function decrypt_secret(string $stored): ?string
{
    $raw = (string) base64_decode($stored, true);
    $r = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', secret_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $r === false ? null : $r;
}

/* ---------- Authenticator-App ---------- */

function base32(string $s): string
{
    $bits = '';
    foreach (str_split($s) as $c) {
        $bits .= sprintf('%08b', ord($c));
    }
    return implode('', array_map(fn ($b) => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec(str_pad($b, 5, '0'))], str_split($bits, 5)));
}

function totp(string $secret, int $step): string
{
    $h = hash_hmac('sha1', pack('J', $step), $secret, true);
    $n = unpack('N', substr($h, ord($h[19]) & 15, 4))[1] & 0x7fffffff;
    return sprintf('%06d', $n % 1000000);
}

/** Gibt den passenden Zeitschritt zurück oder null. Eine Abweichung von 30 Sekunden ist erlaubt. */
function totp_match(string $secret, string $code): ?int
{
    $now = intdiv(time(), 30);
    foreach ([$now, $now - 1, $now + 1] as $step) {
        if (hash_equals(totp($secret, $step), $code)) {
            return $step;
        }
    }
    return null;
}

function totp_uri(string $secret, string $username): string
{
    $make = fn (string $issuer) => 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($username) . '?secret=' . base32($secret) . '&issuer=' . rawurlencode($issuer);
    $uri = $make(str_replace(':', '', setting('shop', 'Werkstatt')));
    return strlen($uri) <= 200 ? $uri : $make('Werkstatt');
}

/** Prüft App-Code oder Notfallcode. Jeder Code gilt nur einmal. Gibt die Art zurück oder null. */
function verify_code(array $u, string $input): ?string
{
    $code = strtoupper(preg_replace('/[\s-]/', '', $input));
    if (preg_match('/^\d{6}$/', $code)) {
        $secret = $u['totp_secret'] !== '' ? decrypt_secret($u['totp_secret']) : null;
        $step = $secret !== null ? totp_match($secret, $code) : null;
        return $step !== null && q('UPDATE users SET totp_last = ? WHERE id = ? AND totp_last < ?', [$step, $u['id'], $step])->rowCount() === 1 ? 'App' : null;
    }
    if (preg_match('/^[A-Z2-7]{16}$/', $code)) {
        return q('DELETE FROM recovery_codes WHERE user_id = ? AND hash = ?', [$u['id'], hash('sha256', $code)])->rowCount() > 0 ? 'Notfallcode' : null;
    }
    return null;
}

/** Erzeugt neue Notfallcodes und macht alte ungültig. Gespeichert werden nur Hashwerte. */
function new_recovery_codes(int $userId): array
{
    $codes = [];
    q('DELETE FROM recovery_codes WHERE user_id = ?', [$userId]);
    for ($i = 0; $i < RECOVERY_COUNT; $i++) {
        $c = base32(random_bytes(10));
        q('INSERT INTO recovery_codes (user_id, hash) VALUES (?, ?)', [$userId, hash('sha256', $c)]);
        $codes[] = implode('-', str_split($c, 4));
    }
    return $codes;
}

/* ---------- Passkeys ---------- */

function rp_id(): string
{
    return strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
}

function wa_origin(): string
{
    return (is_https() ? 'https://' : 'http://') . strtolower($_SERVER['HTTP_HOST'] ?? '');
}

function wa_challenge(string $type): string
{
    $c = b64u(random_bytes(32));
    $_SESSION['wa'] = ['type' => $type, 'challenge' => $c, 'time' => time()];
    return $c;
}

/** Prüft die vom Browser signierten Angaben und die Kopfdaten des Geräts. Wirft bei jeder Abweichung. */
function wa_check(string $type, string $clientJson, string $auth): int
{
    $wa = $_SESSION['wa'] ?? null;
    unset($_SESSION['wa']); // Jede Aufgabe gilt nur einmal
    $c = json_decode($clientJson, true);
    $ok = is_array($wa) && is_array($c)
        && $wa['type'] === $type && time() - $wa['time'] <= PENDING_TIME
        && ($c['type'] ?? '') === $type
        && is_string($c['challenge'] ?? null) && hash_equals($wa['challenge'], $c['challenge'])
        && ($c['origin'] ?? '') === wa_origin() && empty($c['crossOrigin'])
        && strlen($auth) >= 37 && hash_equals(hash('sha256', rp_id(), true), substr($auth, 0, 32))
        && (ord($auth[32]) & 0x05) === 0x05; // Anwesend und per PIN, Finger oder Gesicht bestätigt
    if (!$ok) {
        throw new DomainException('Der Passkey konnte nicht geprüft werden. Bitte versuchen Sie es erneut.');
    }
    return unpack('N', substr($auth, 33, 4))[1];
}

function wa_register(array $u): void
{
    $auth = b64u_decode(post('auth'));
    $count = wa_check('webauthn.create', b64u_decode(post('client')), $auth);
    $len = strlen($auth) >= 55 ? unpack('n', substr($auth, 53, 2))[1] : 0;
    $cred = substr($auth, 55, $len);
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(b64u_decode(post('key'))), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $key = openssl_pkey_get_public($pem);
    $d = $key ? openssl_pkey_get_details($key) : [];
    $good = ($d['type'] ?? -1) === OPENSSL_KEYTYPE_EC && ($d['ec']['curve_name'] ?? '') === 'prime256v1'
        || ($d['type'] ?? -1) === OPENSSL_KEYTYPE_RSA && $d['bits'] >= 2048;
    if ((ord($auth[32]) & 0x40) === 0 || $len < 16 || $len > 1023 || strlen($cred) !== $len || !$good) {
        throw new DomainException('Dieses Gerät liefert keinen unterstützten Passkey.');
    }
    if (val('SELECT 1 FROM passkeys WHERE cred_id = ?', [b64u($cred)])) {
        throw new DomainException('Dieser Passkey ist bereits eingerichtet.');
    }
    if ((int) val('SELECT COUNT(*) FROM passkeys WHERE user_id = ?', [$u['id']]) >= 10) {
        throw new DomainException('Mehr als 10 Passkeys sind nicht möglich. Bitte entfernen Sie zuerst einen alten.');
    }
    q('INSERT INTO passkeys (user_id, cred_id, public_key, sign_count, rp_id, name, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$u['id'], b64u($cred), $pem, $count, rp_id(), mb_substr(post('name'), 0, 60) ?: 'Passkey', now()]);
}

/** Prüft eine Anmeldung per Passkey und gibt den Benutzer zurück. */
function wa_login(?int $expectedUser): array
{
    $auth = b64u_decode(post('auth'));
    $client = b64u_decode(post('client'));
    $count = wa_check('webauthn.get', $client, $auth);
    $k = row('SELECT * FROM passkeys WHERE cred_id = ? AND rp_id = ?', [post('id'), rp_id()]);
    $u = $k ? row('SELECT * FROM users WHERE id = ? AND active = 1', [$k['user_id']]) : null;
    if (!$u || ($expectedUser !== null && (int) $u['id'] !== $expectedUser)
        || openssl_verify($auth . hash('sha256', $client, true), b64u_decode(post('sig')), $k['public_key'], OPENSSL_ALGO_SHA256) !== 1) {
        throw new DomainException('Dieser Passkey ist hier nicht bekannt. Melden Sie sich mit Benutzername und Passwort an.');
    }
    // Ein rückwärts laufender Zähler deutet auf ein kopiertes Gerät hin. Viele Passkeys melden immer 0.
    if (($count > 0 || $k['sign_count'] > 0) && $count <= $k['sign_count']) {
        audit('Passkey abgelehnt (Zähler)', 'benutzer', (int) $u['id'], (int) $u['id']);
        throw new DomainException('Der Passkey wurde aus Sicherheitsgründen abgelehnt. Bitte wenden Sie sich an einen Administrator.');
    }
    q('UPDATE passkeys SET sign_count = ?, last_used = ? WHERE id = ?', [$count, now(), $k['id']]);
    return $u;
}

/* ---------- Ablauf ---------- */

/** Wer das Passwort schon richtig eingegeben hat, aber noch den zweiten Faktor braucht. */
function pending_user(): ?array
{
    $p = $_SESSION['pending'] ?? null;
    if (!$p || time() - $p['time'] > PENDING_TIME) {
        unset($_SESSION['pending']);
        return null;
    }
    return row('SELECT * FROM users WHERE id = ? AND active = 1 AND epoch = ?', [$p['uid'], $p['epoch']]);
}

function sudo_ok(): bool
{
    return time() - max($_SESSION['login'] ?? 0, $_SESSION['sudo'] ?? 0) < SUDO_TIME;
}

/** Nach jeder Änderung an den Faktoren: andere Sitzungen beenden, bei Bedarf Notfallcodes ausgeben. */
function factors_changed(array $u, string $what): void
{
    if (!val('SELECT 1 FROM recovery_codes WHERE user_id = ? LIMIT 1', [$u['id']])) {
        $_SESSION['codes'] = new_recovery_codes((int) $u['id']);
    }
    q('UPDATE users SET epoch = epoch + 1 WHERE id = ?', [$u['id']]);
    audit($what, 'benutzer', (int) $u['id']);
    login_session(row('SELECT * FROM users WHERE id = ?', [$u['id']]));
}

/** Schnittstelle für die Passkey-Aufrufe aus app.js. */
function page_passkey(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect(url('start'));
    }
    $u = current_user();
    $out = [];
    try {
        $step = post('schritt');
        if (in_array($step, ['neu', 'speichern'], true)) {
            if (!$u || $u['must_change'] || !sudo_ok()) {
                throw new DomainException('Bitte laden Sie die Seite neu und bestätigen Sie Ihr Passwort.');
            }
            if ($step === 'neu') {
                $out = ['publicKey' => [
                    'rp' => ['id' => rp_id(), 'name' => setting('shop', 'Werkstatt')],
                    'user' => ['id' => b64u('wis-' . $u['id']), 'name' => $u['username'], 'displayName' => $u['name']],
                    'challenge' => wa_challenge('webauthn.create'),
                    'pubKeyCredParams' => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
                    'authenticatorSelection' => ['residentKey' => 'required', 'requireResidentKey' => true, 'userVerification' => 'required'],
                    'excludeCredentials' => array_map(fn ($k) => ['type' => 'public-key', 'id' => $k['cred_id']], rows('SELECT cred_id FROM passkeys WHERE user_id = ?', [$u['id']])),
                    'attestation' => 'none', 'timeout' => 120000,
                ]];
            } else {
                transaction(function () use ($u) {
                    wa_register($u);
                    factors_changed($u, 'Passkey eingerichtet');
                });
                flash('Passkey eingerichtet.');
                $out = ['url' => url('sicherheit')];
            }
        } else {
            $pending = pending_user();
            if ($step === 'frage') {
                $keys = $pending ? rows('SELECT cred_id FROM passkeys WHERE user_id = ? AND rp_id = ?', [$pending['id'], rp_id()]) : [];
                $out = ['publicKey' => ['rpId' => rp_id(), 'challenge' => wa_challenge('webauthn.get'), 'userVerification' => 'required', 'timeout' => 120000,
                    'allowCredentials' => array_map(fn ($k) => ['type' => 'public-key', 'id' => $k['cred_id']], $keys)]];
            } elseif ($step === 'antwort') {
                complete_login(wa_login($pending ? (int) $pending['id'] : null), 'Passkey');
                $out = ['url' => url('start')];
            } else {
                throw new DomainException('Unbekannter Vorgang.');
            }
        }
    } catch (DomainException $e) {
        http_response_code(422);
        $out = ['error' => $e->getMessage()];
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

/** Zweiter Schritt der Anmeldung. */
function page_bestaetigen(): void
{
    $u = pending_user();
    if (!$u) {
        flash('Bitte melden Sie sich erneut an.', 'info');
        redirect(url('anmelden'));
    }
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $key = '2fa:' . $u['id'];
        if (!throttle($key, 5, 25, 10)) {
            $err = 'Zu viele Fehlversuche. Bitte warten Sie 15 Minuten.';
        } elseif ($how = verify_code($u, post('code'))) {
            q('DELETE FROM login_attempts WHERE username = ?', [$key]);
            complete_login($u, $how);
            if ($how === 'Notfallcode') {
                $left = (int) val('SELECT COUNT(*) FROM recovery_codes WHERE user_id = ?', [$u['id']]);
                flash("Notfallcode verwendet, noch $left übrig. Neue Codes erhalten Sie unter „Anmeldung & Sicherheit“.", 'info');
            }
            redirect(url('start'));
        } else {
            audit('Zweiter Faktor fehlgeschlagen', 'benutzer', (int) $u['id'], (int) $u['id']);
            $err = 'Der Code ist falsch, abgelaufen oder wurde schon benutzt.';
        }
        http_response_code(401);
    }
    $passkey = (bool) val('SELECT 1 FROM passkeys WHERE user_id = ? LIMIT 1', [$u['id']]);
    render('Anmeldung bestätigen', function () use ($u, $err, $passkey) { ?>
        <div class="card narrow"><h1>Anmeldung bestätigen</h1>
            <p class="flash bad" role="alert" data-passkey-error <?= $err ? '' : 'hidden' ?>><?= h($err) ?></p>
            <?php if ($passkey): ?><button class="btn primary" type="button" data-passkey="login" data-csrf="<?= h($_SESSION['csrf']) ?>">Mit Passkey bestätigen</button><?php endif ?>
            <?php if ($u['totp_secret'] !== ''): ?>
                <form method="post" action="<?= h(url('bestaetigen')) ?>"><?= csrf_field() ?>
                    <label>6-stelliger Code aus der Authenticator-App<input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" <?= $passkey ? '' : 'autofocus' ?>></label>
                    <button class="btn <?= $passkey ? '' : 'primary' ?>">Bestätigen</button></form>
            <?php endif ?>
            <details class="more"><summary>Gerät nicht zur Hand?</summary>
                <form method="post" action="<?= h(url('bestaetigen')) ?>"><?= csrf_field() ?>
                    <label>Notfallcode<input name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="24" placeholder="XXXX-XXXX-XXXX-XXXX"></label>
                    <button class="btn">Notfallcode verwenden</button></form>
                <p class="hint">Keinen Code mehr? Ein Administrator kann Ihre Anmeldung in der Verwaltung zurücksetzen.</p></details>
            <form method="post" action="<?= h(url('abmelden')) ?>" class="center"><?= csrf_field() ?><button class="link">Abbrechen</button></form>
        </div>
    <?php });
}

function page_sicherheit(): void
{
    $u = current_user();
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $err = security_action($u, post('aktion'));
        if ($err === null) {
            redirect(url('sicherheit'));
        }
        http_response_code(422);
    }
    if (!empty($_SESSION['codes'])) {
        render('Notfallcodes', function () { ?>
            <div class="card narrow codes"><h1>Ihre Notfallcodes</h1>
                <p>Damit melden Sie sich an, wenn Ihr Handy oder Passkey fehlt. Jeder Code gilt einmal. <strong>Sie werden nur jetzt angezeigt.</strong></p>
                <ul><?php foreach ($_SESSION['codes'] as $c): ?><li><code><?= h($c) ?></code></li><?php endforeach ?></ul>
                <p>Drucken oder notieren Sie die Codes und bewahren Sie sie verschlossen auf, nicht am Arbeitsplatz.</p>
                <button class="btn" type="button" data-print>Drucken</button>
                <form method="post" action="<?= h(url('sicherheit')) ?>"><?= csrf_field() ?><button class="btn primary" name="aktion" value="codes_ok">Ich habe die Codes gesichert</button></form></div>
        <?php });
        return;
    }
    $ready = has_factor($u);
    $sudo = sudo_ok();
    $keys = rows('SELECT * FROM passkeys WHERE user_id = ? ORDER BY id', [$u['id']]);
    $app = $u['totp_secret'] !== '';
    $left = (int) val('SELECT COUNT(*) FROM recovery_codes WHERE user_id = ?', [$u['id']]);
    $setup = $_SESSION['totp_new'] ?? null;
    render('Anmeldung & Sicherheit', function () use ($u, $err, $ready, $sudo, $keys, $app, $left, $setup) {
        $button = fn (string $action, string $label, string $class = '', string $extra = '') => '<form method="post" action="' . h(url('sicherheit')) . '">' . csrf_field() . $extra . '<button class="btn ' . $class . '" name="aktion" value="' . $action . '">' . h($label) . '</button></form>'; ?>
        <div class="<?= $ready ? '' : 'setup' ?>">
        <h1><?= $ready ? 'Anmeldung & Sicherheit' : 'Konto absichern' ?></h1>
        <?php if (!$ready): ?><p>Zum Schutz der Kundendaten braucht jedes Konto einen zweiten Schutz neben dem Passwort. Richten Sie <strong>eine der beiden</strong> Möglichkeiten ein. Das dauert etwa eine Minute.</p><?php endif ?>
        <p class="flash bad" role="alert" data-passkey-error <?= $err ? '' : 'hidden' ?>><?= h($err) ?></p>
        <?php if (!$sudo): ?>
            <form class="card form" method="post" action="<?= h(url('sicherheit')) ?>"><?= csrf_field() ?>
                <input type="hidden" name="username" autocomplete="username" value="<?= h($u['username']) ?>">
                <label class="wide">Bitte bestätigen Sie zuerst Ihr Passwort, um etwas zu ändern<input type="password" name="password" required autocomplete="current-password"></label>
                <div class="buttons wide"><button class="btn primary" name="aktion" value="sudo">Bestätigen</button></div></form>
        <?php endif ?>

        <?php if ($setup && $sudo): $uri = totp_uri($setup, $u['username']); ?>
            <section class="card"><h2>Authenticator-App verbinden</h2>
                <ol class="mfa-steps"><li>Öffnen Sie eine Authenticator-App, z. B. Google Authenticator, Microsoft Authenticator oder die Passwort-App Ihres iPhones.</li>
                    <li>Scannen Sie dieses Bild:<div class="qr"><?= qr_svg($uri) ?></div>
                        <small>Am selben Handy: <a href="<?= h($uri) ?>">In App öffnen</a>. Oder Schlüssel eintippen: <code><?= h(implode(' ', str_split(base32($setup), 4))) ?></code></small></li>
                    <li>Geben Sie den angezeigten Code ein:
                        <form method="post" action="<?= h(url('sicherheit')) ?>"><?= csrf_field() ?>
                            <input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" aria-label="6-stelliger Code" autofocus>
                            <div class="buttons"><button class="btn primary" name="aktion" value="app_ok">Einrichten</button></div></form></li></ol>
                <?= $button('app_abbruch', 'Abbrechen') ?></section>
        <?php else: ?>
            <section class="card"><h2>Passkey <span class="tag"><?= $keys ? 'aktiv' : 'empfohlen' ?></span></h2>
                <p>Anmelden mit Fingerabdruck, Gesicht oder Geräte-PIN, ganz ohne Passwort. Ihr Fingerabdruck oder Gesicht bleibt auf dem Gerät.</p>
                <?php foreach ($keys as $k): ?><div class="factor"><span class="grow"><strong><?= h($k['name']) ?></strong><br><small>Eingerichtet am <?= h(de_date($k['created_at'])) ?><?= $k['last_used'] ? ', zuletzt genutzt ' . h(de_date($k['last_used'])) : '' ?></small></span>
                    <?php if ($sudo && (count($keys) > 1 || $app)): ?><?= $button('passkey_weg', 'Entfernen', 'danger', '<input type="hidden" name="id" value="' . (int) $k['id'] . '">') ?><?php endif ?></div><?php endforeach ?>
                <?php if ($sudo): ?><div class="add"><label>Name des Geräts<input data-passkey-name maxlength="60" placeholder="z. B. Mein iPhone"></label>
                    <button class="btn <?= $ready ? '' : 'primary' ?>" type="button" data-passkey="create" data-csrf="<?= h($_SESSION['csrf']) ?>">Passkey <?= $keys ? 'hinzufügen' : 'einrichten' ?></button></div>
                    <p class="hint" data-passkey-missing hidden>Dieser Browser unterstützt keine Passkeys. Nutzen Sie die Authenticator-App.</p><?php endif ?></section>
            <section class="card"><h2>Authenticator-App <?php if ($app): ?><span class="tag">aktiv</span><?php endif ?></h2>
                <p>Zusätzlich zum Passwort geben Sie einen 6-stelligen Code aus einer App auf Ihrem Handy ein.</p>
                <?php if ($sudo): ?><div class="buttons"><?= $button('app_start', $app ? 'Neu einrichten' : 'App einrichten') ?><?= $app && $keys ? $button('app_weg', 'Entfernen', 'danger') : '' ?></div><?php endif ?></section>
        <?php endif ?>
        <?php if ($ready && !$setup): ?>
            <section class="card"><h2>Notfallcodes</h2><p>Noch <?= $left ?> von <?= RECOVERY_COUNT ?> Codes gültig. Neue Codes machen die alten ungültig.</p>
                <?php if ($sudo): ?><?= $button('codes_neu', 'Neue Codes erzeugen') ?><?php endif ?></section>
            <p class="hint">Mindestens ein Passkey oder die Authenticator-App muss eingerichtet bleiben. Tipp: Richten Sie ein zweites Gerät ein, dann sperrt Sie ein Verlust nicht aus.</p>
        <?php elseif (!$ready): ?>
            <form method="post" action="<?= h(url('abmelden')) ?>" class="center"><?= csrf_field() ?><button class="link">Abmelden</button></form>
        <?php endif ?>
        </div>
    <?php });
}

function security_action(array $u, string $action): ?string
{
    $id = (int) $u['id'];
    if ($action === 'codes_ok') {
        unset($_SESSION['codes']);
        flash('Ihr Konto ist jetzt geschützt.');
        redirect(url('start'));
    }
    if ($action === 'sudo') {
        if (!throttle("sudo:$id", 5, 25, 10)) {
            return 'Zu viele Fehlversuche. Bitte warten Sie 15 Minuten.';
        }
        if (!password_verify(post_raw('password'), $u['password_hash'])) {
            return 'Das Passwort ist falsch.';
        }
        q('DELETE FROM login_attempts WHERE username = ?', ["sudo:$id"]);
        $_SESSION['sudo'] = time();
        return null;
    }
    if (!sudo_ok()) {
        return 'Bitte bestätigen Sie zuerst Ihr Passwort.';
    }
    switch ($action) {
        case 'app_start':
            $_SESSION['totp_new'] = random_bytes(20);
            return null;
        case 'app_abbruch':
            unset($_SESSION['totp_new']);
            return null;
        case 'app_ok':
            $secret = $_SESSION['totp_new'] ?? null;
            $step = $secret ? totp_match($secret, preg_replace('/\s/', '', post('code'))) : null;
            if ($step === null) {
                return 'Der Code stimmt nicht. Prüfen Sie, ob die Uhrzeit Ihres Handys automatisch eingestellt ist.';
            }
            transaction(function () use ($u, $id, $secret, $step) {
                q('UPDATE users SET totp_secret = ?, totp_last = ? WHERE id = ?', [encrypt_secret($secret), $step, $id]);
                factors_changed($u, 'Authenticator-App eingerichtet');
            });
            unset($_SESSION['totp_new']);
            flash('Authenticator-App eingerichtet.');
            return null;
        case 'app_weg':
        case 'passkey_weg':
            return transaction(function () use ($u, $id, $action) {
                if ($action === 'app_weg') {
                    q("UPDATE users SET totp_secret = '', totp_last = 0 WHERE id = ? AND EXISTS (SELECT 1 FROM passkeys WHERE user_id = ?)", [$id, $id]);
                } else {
                    // Nur entfernen, wenn danach noch ein Faktor übrig bleibt
                    q("DELETE FROM passkeys WHERE id = ? AND user_id = ? AND ((SELECT COUNT(*) FROM passkeys WHERE user_id = ?) > 1 OR (SELECT totp_secret FROM users WHERE id = ?) <> '')", [(int) post('id'), $id, $id, $id]);
                }
                if (!val('SELECT changes()')) {
                    return 'Ein Passkey oder die Authenticator-App muss eingerichtet bleiben.';
                }
                factors_changed($u, $action === 'app_weg' ? 'Authenticator-App entfernt' : 'Passkey entfernt');
                flash('Entfernt.');
                return null;
            });
        case 'codes_neu':
            if (!has_factor($u)) {
                return 'Bitte richten Sie zuerst einen Passkey oder die Authenticator-App ein.';
            }
            $_SESSION['codes'] = transaction(fn () => new_recovery_codes($id));
            audit('Notfallcodes erneuert', 'benutzer', $id);
            return null;
    }
    return 'Unbekannte Aktion.';
}
