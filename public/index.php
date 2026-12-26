<?php
declare(strict_types=1);

// Eingebauter PHP-Server: vorhandene Dateien direkt ausliefern.
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !str_ends_with($f, '.php')) {
        return false;
    }
}
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/admin.php';

header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: private, no-cache');
if (is_https()) {
    header('Strict-Transport-Security: max-age=15552000');
}
dispatch();
