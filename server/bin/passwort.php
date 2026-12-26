<?php
// Notfall: Zugang zurücksetzen, wenn sich kein Administrator mehr anmelden kann.
// Aufruf: php bin/passwort.php BENUTZERNAME [--faktoren]
// Mit --faktoren werden auch Passkeys, Authenticator-App und Notfallcodes entfernt.
declare(strict_types=1);
PHP_SAPI === 'cli' || exit;
umask(0077);
date_default_timezone_set('Europe/Berlin');
foreach (['db', 'auth', 'mfa'] as $f) {
    require dirname(__DIR__) . "/app/$f.php";
}
$u = row('SELECT * FROM users WHERE username = ?', [$argv[1] ?? '']);
if (!$u) {
    fwrite(STDERR, "Benutzer nicht gefunden. Aufruf: php bin/passwort.php BENUTZERNAME [--faktoren]\n");
    exit(1);
}
$pw = bin2hex(random_bytes(8));
set_password((int) $u['id'], $pw, true);
q('UPDATE users SET active = 1 WHERE id = ?', [$u['id']]);
q('DELETE FROM login_attempts');
if (in_array('--faktoren', $argv, true)) {
    reset_factors((int) $u['id']);
    audit('Zweiter Faktor per Server zurückgesetzt', 'benutzer', (int) $u['id']);
    echo "Passkeys, Authenticator-App und Notfallcodes wurden entfernt.\n";
}
audit('Passwort per Server zurückgesetzt', 'benutzer', (int) $u['id']);
echo "Neues Startpasswort für {$u['username']}: $pw\n";
