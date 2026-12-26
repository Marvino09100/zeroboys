<?php
// Notfall: Passwort zurücksetzen, wenn sich kein Administrator mehr anmelden kann.
// Aufruf: php bin/passwort.php BENUTZERNAME
declare(strict_types=1);
PHP_SAPI === 'cli' || exit;
umask(0077);
date_default_timezone_set('Europe/Berlin');
require dirname(__DIR__) . '/app/db.php';
require dirname(__DIR__) . '/app/auth.php';
$u = row('SELECT * FROM users WHERE username = ?', [$argv[1] ?? '']);
if (!$u) {
    fwrite(STDERR, "Benutzer nicht gefunden. Aufruf: php bin/passwort.php BENUTZERNAME\n");
    exit(1);
}
$pw = bin2hex(random_bytes(8));
set_password((int) $u['id'], $pw, true);
q('UPDATE users SET active = 1 WHERE id = ?', [$u['id']]);
q('DELETE FROM login_attempts');
audit('Passwort per Server zurückgesetzt', 'benutzer', (int) $u['id']);
echo "Neues Startpasswort für {$u['username']}: $pw\n";
