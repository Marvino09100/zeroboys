<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> | Admin</title>
<link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(ROOT . '/public/assets/style.css') ?>">
<script src="/assets/app.js?v=<?= filemtime(ROOT . '/public/assets/app.js') ?>" defer></script>
<?php if (!empty($map)): ?><script src="/assets/map.js?v=<?= filemtime(ROOT . '/public/assets/map.js') ?>" defer></script>
<?php endif; ?></head>
<body class="admin">
<header class="head"><div class="bar"><a class="brand" href="/"><?= e(config('site_name')) ?></a>
<nav class="tools links-only" aria-label="Admin">
<?php foreach (['/admin' => 'Vorschläge' . ($open ? " ($open)" : ''), '/admin/spots' => 'Orte' . ($openSpots ? " ($openSpots)" : ''), '/admin/entries' => 'Einträge', '/admin/sources' => 'Quellen', '/admin/settings' => 'Rechtstexte', '/account' => 'Konto'] as $h => $n): ?>
  <a href="<?= $h ?>"<?= parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === $h ? ' aria-current="true"' : '' ?>><?= $n ?></a>
<?php endforeach; ?>
</nav></div></header>
<main id="main">
<h1><?= e($title) ?></h1>
<?php if ($flash !== ''): ?><p class="notice" role="status"><?= e($flash) ?></p><?php endif; ?>
<?php foreach ($warn as $w): ?><p class="error"><?= e($w) ?></p><?php endforeach; ?>
<?= $content ?>
</main>
</body>
</html>
