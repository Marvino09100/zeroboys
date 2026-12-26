<?php
// Tägliches Backup für die geplanten Aufgaben in Plesk.
declare(strict_types=1);
PHP_SAPI === 'cli' || exit;
umask(0077);
date_default_timezone_set('Europe/Berlin');
require dirname(__DIR__) . '/app/db.php';
cleanup();
echo 'Backup: ' . backup_daily() . PHP_EOL;
