<?php ob_start(); $m = $c; $pids = array_column($rows, 'id'); ?>
<div class="chero c-<?= $c ?>" id="main"><div class="in">
  <div>
    <h1><?= e($info['title']) ?></h1>
    <p><?= e($info['intro']) ?></p>
<?php require ROOT . '/views/_progress.php'; ?>
  </div>
<?php require ROOT . '/views/_motif.php'; ?>
</div></div>
<?php $GLOBALS['hero'] = ob_get_clean(); ?>
<div class="filter" hidden>
  <input type="search" id="filter" aria-label="<?= t('filter_ph') ?>" placeholder="<?= t('filter_ph') ?>">
  <label class="switch"><input type="checkbox" id="open"> <?= t('only_open') ?></label>
</div>
<p id="none" hidden><?= t('filter_none') ?></p>
<?php require ROOT . '/views/_list.php'; ?>
