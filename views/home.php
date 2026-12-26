<?php $pids = array_merge(...array_values($ids)); $words = explode(' ', t('home_h1')); $last = array_pop($words); ob_start(); ?>
<div class="hero" id="main">
<?php require ROOT . '/views/_scene.php'; ?>
  <div class="in">
    <h1><span class="w1"><?= e(implode(' ', $words)) ?></span> <span class="w2"><?= e($last) ?></span></h1>
    <p><?= t('home_lead') ?></p>
<?php require ROOT . '/views/_progress.php'; ?>
<?php require ROOT . '/views/_searchform.php'; ?>
  </div>
</div>
<?php $GLOBALS['hero'] = ob_get_clean(); ?>
<ul class="posters">
<?php foreach (CATEGORIES as $m): $info = cat($m); if (!$ids[$m]) continue; ?>
  <li class="c-<?= $m ?>"><a class="poster" href="<?= cat_url($m) ?>">
    <h2><?= e($info['name']) ?></h2>
    <span class="prog count" data-ids="<?= implode(',', $ids[$m]) ?>" data-text="<?= e(t('done_of')) ?>"><span><?= t('n_entries', ['n' => count($ids[$m])]) ?></span></span>
<?php require ROOT . '/views/_motif.php'; ?>
  </a></li>
<?php endforeach; $m = 'karte'; ?>
  <li class="c-karte"><a class="poster" href="<?= map_url() ?>">
    <h2><?= t('map_h1') ?></h2>
    <span class="count"><?= t('map_poster', ['n' => $spots]) ?></span>
<?php require ROOT . '/views/_motif.php'; ?>
  </a></li>
</ul>
<section class="split">
  <h2 class="sec"><?= t('newest') ?></h2>
  <ul class="links">
<?php foreach ($newest as $n): ?>    <li><a href="<?= e(entry_url($n)) ?>"><?= e($n['title']) ?></a> <span><?= e(cat($n['category'])['name']) ?></span></li>
<?php endforeach; ?>
  </ul>
</section>
<section class="split">
  <h2 class="sec"><?= t('faq') ?></h2>
  <div>
<?php foreach ([1, 2, 3, 4] as $i): ?>
  <details name="faq"<?= $i === 1 ? ' open' : '' ?>><summary><h3><?= t("q$i") ?></h3></summary><p class="prose"><?= t("a$i") ?></p></details>
<?php endforeach; ?>
  </div>
</section>
