<ul class="list">
<?php foreach ($rows as $en): ?>
<li class="item" data-id="<?= $en['id'] ?>">
  <label class="tick"><input type="checkbox" data-tick="<?= $en['id'] ?>" aria-label="<?= e(t('tick', ['title' => $en['title']])) ?>"></label>
  <div class="txt">
    <h2><a href="<?= e(entry_url($en)) ?>"><?= e($en['title']) ?></a></h2>
<?php require ROOT . '/views/_code.php'; ?>
<?php if ($en['location'] !== ''): ?>    <p class="loc"><b><?= t('where') ?></b> <?= e($en['location']) ?></p>
<?php endif; if ($en['unlock'] !== ''): ?>    <p class="loc"><b><?= t('unlock') ?></b> <?= e($en['unlock']) ?></p>
<?php endif; ?>
    <p class="body"><?= e(mb_strimwidth(str_replace("\n", ' ', $en['body']), 0, 230, '…')) ?></p>
    <p class="meta"><span class="trust <?= $en['trust'] ?>"><?= t('trust_' . $en['trust']) ?></span><?php if ($en['missable']): ?> <span class="miss"><?= t('missable') ?></span><?php endif; ?></p>
  </div>
</li>
<?php endforeach; ?>
</ul>
