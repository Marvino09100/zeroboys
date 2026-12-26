<?php $all = array_merge(...array_values($ids)); ?>
<?php ob_start(); ?>
<div class="hero home" id="main"><div class="in">
  <h1><?= t('home_h1') ?></h1>
  <p><?= t('home_lead') ?></p>
  <div class="prog" data-ids="<?= implode(',', $all) ?>" data-text="<?= e(t('done_of')) ?>"><progress max="<?= count($all) ?>" value="0" aria-label="<?= e(t('home_h1')) ?>"></progress><span><?= t('n_entries', ['n' => count($all)]) ?></span></div>
</div></div>
<?php $GLOBALS['hero'] = ob_get_clean(); ?>
<ul class="signs">
<?php foreach (CATEGORIES as $c): $info = cat($c); if (!$ids[$c]) continue; ?>
  <li class="exit">
    <a class="sign" href="<?= cat_url($c) ?>"><h2><?= e($info['name']) ?></h2><p><?= e($info['short'] ?? $info['intro']) ?></p>
      <span class="tab prog" data-ids="<?= implode(',', $ids[$c]) ?>" data-text="<?= e(t('done_of')) ?>"><span><?= t('n_entries', ['n' => count($ids[$c])]) ?></span></span></a>
  </li>
<?php endforeach; ?>
</ul>
<?php unset($c); ?>
<section>
  <h2 class="sec"><?= t('newest') ?></h2>
  <ul class="links">
<?php foreach ($newest as $n): ?>    <li><a href="<?= e(entry_url($n)) ?>"><?= e($n['title']) ?></a> <span><?= e(cat($n['category'])['name']) ?></span></li>
<?php endforeach; ?>
  </ul>
</section>
<section>
  <h2 class="sec"><?= t('faq') ?></h2>
<?php foreach ([1, 2, 3, 4] as $i): ?>
  <h3><?= t("q$i") ?></h3>
  <p class="prose"><?= t("a$i") ?></p>
<?php endforeach; ?>
</section>
