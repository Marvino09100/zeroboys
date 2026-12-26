<?php ob_start(); ?>
<div class="hero low" id="main"><div class="in">
  <h1><?= e($info['title']) ?></h1>
  <p><?= e($info['intro']) ?></p>
  <div class="prog" data-ids="<?= implode(',', array_column($rows, 'id')) ?>" data-text="<?= e(t('done_of')) ?>"><progress max="<?= max(1, count($rows)) ?>" value="0" aria-label="<?= e($info['name']) ?>"></progress><span><?= t('n_entries', ['n' => count($rows)]) ?></span></div>
</div></div>
<?php $GLOBALS['hero'] = ob_get_clean(); ?>
<div class="filter" hidden>
  <input type="search" id="filter" aria-label="<?= t('filter_ph') ?>" placeholder="<?= t('filter_ph') ?>">
  <label><input type="checkbox" id="open"> <?= t('only_open') ?></label>
</div>
<p id="none" hidden><?= t('filter_none') ?></p>
<?php require ROOT . '/views/_list.php'; ?>
