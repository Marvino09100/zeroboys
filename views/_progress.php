<div class="prog" data-ids="<?= implode(',', $pids) ?>" data-text="<?= e(t('done_of')) ?>">
  <div class="track" aria-hidden="true"><i></i><svg viewBox="0 -8 300 104"><?php $paint = '#ff5fa2'; require ROOT . '/views/_car.php'; ?></svg></div>
  <span><?= t('n_entries', ['n' => count($pids)]) ?></span>
</div>
