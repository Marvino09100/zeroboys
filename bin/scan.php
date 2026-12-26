<?php
// Für den Cronjob: php /pfad/zur/seite/bin/scan.php
require __DIR__ . '/../src/bootstrap.php';
PHP_SAPI === 'cli' || exit(1);
$r = run_scan();
echo implode("\n", $r['log']), "\n{$r['new']} neue Vorschläge\n";
$t = translate_missing();
echo $t['message'], "\n";
exit($r['failed'] > 0 && $r['failed'] === count($r['log']) ? 1 : 0);
