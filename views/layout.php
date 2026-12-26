<?php
$alts ??= [];
$switch ??= $alts;
$noindex ??= false;
$user = current_user();
$canonical = $alts[lang()] ?? null;
$v = fn(string $f) => "/assets/$f?v=" . filemtime(ROOT . "/public/assets/$f");
?><!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?><?= mb_strlen($title) < 46 ? ' | ' . e(config('site_name')) : '' ?></title>
<?php if (!empty($desc)): ?><meta name="description" content="<?= e($desc) ?>">
<?php endif; if ($noindex): ?><meta name="robots" content="noindex">
<?php elseif ($canonical): ?><link rel="canonical" href="<?= e(base_url() . $canonical) ?>">
<?php foreach (count($alts) > 1 ? $alts : [] as $l => $p): ?><link rel="alternate" hreflang="<?= $l ?>" href="<?= e(base_url() . $p) ?>">
<?php endforeach; if (count($alts) > 1): ?><link rel="alternate" hreflang="x-default" href="<?= e(base_url() . ($alts['en'] ?? $alts['de'])) ?>">
<?php endif; ?><meta property="og:type" content="<?= $ogtype ?? 'website' ?>">
<meta property="og:site_name" content="<?= e(config('site_name')) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc ?? '') ?>">
<meta property="og:url" content="<?= e(base_url() . $canonical) ?>">
<meta property="og:locale" content="<?= ['de' => 'de_DE', 'en' => 'en_US', 'es' => 'es_ES', 'fr' => 'fr_FR'][lang()] ?? lang() ?>">
<meta property="og:image" content="<?= e(base_url()) ?>/assets/og.png">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?><meta name="theme-color" content="#3a2c78">
<link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/overpass.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= $v('style.css') ?>">
<link rel="alternate" type="application/rss+xml" title="RSS" href="/feed.xml">
<script src="<?= $v('app.js') ?>" defer></script>
<?php foreach ($jsonld ?? [] as $j): ?><script type="application/ld+json"><?= json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach; ?></head>
<body<?= $user ? ' data-user' : '' ?>>
<a class="skip" href="#main"><?= t('skip') ?></a>
<div class="head"><header class="top">
  <a class="brand" href="<?= url('/') ?>"><?= e(config('site_name')) ?></a>
  <form class="search" action="<?= url('/search') ?>" role="search">
    <input type="search" name="q" aria-label="<?= t('search_label') ?>" placeholder="<?= t('search_ph') ?>" value="<?= e($q ?? '') ?>" maxlength="80" required>
    <button><?= t('search') ?></button>
  </form>
  <nav class="tools" aria-label="<?= t('language') ?>">
<?php if (count(languages()) > 1): foreach (languages() as $l): ?>
    <a href="<?= e($switch[$l] ?? url('/', $l)) ?>" hreflang="<?= $l ?>" lang="<?= $l ?>" title="<?= e(t('name', [], $l)) ?>"<?= $l === lang() ? ' aria-current="true"' : '' ?>><?= strtoupper($l) ?></a>
<?php endforeach; endif; ?>
    <a class="acct" href="<?= url($user ? '/account' : '/login') ?>"><?= t($user ? 'account' : 'login') ?></a>
  </nav>
</header></div>
<nav class="cats" aria-label="<?= t('categories') ?>"><ul>
<?php foreach (CATEGORIES as $k): ?>  <li><a href="<?= cat_url($k) ?>"<?= ($c ?? $en['category'] ?? '') === $k ? ' aria-current="true"' : '' ?>><?= e(cat($k)['name']) ?></a></li>
<?php endforeach; ?></ul></nav>
<?= $hero ?? '' ?>
<main<?= isset($hero) ? '' : ' id="main"' ?>>
<?= $content ?>
</main>
<footer>
  <p><?= t('fan_note') ?></p>
  <p><a href="<?= url('/impressum') ?>"><?= t('imprint') ?></a> <a href="<?= url('/datenschutz') ?>"><?= t('privacy') ?></a> <a href="/feed.xml">RSS</a><?php if ($user && $user['admin']): ?> <a href="/admin">Admin</a><?php endif; ?></p>
</footer>
</body>
</html>
