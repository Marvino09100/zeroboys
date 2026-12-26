<?php if (is_dpad($en['code'])): $steps = code_steps($en['code']); ?>
<div class="padrow"><ol class="pad" aria-label="<?= t('code') ?>"><?php foreach ($steps as [$arrow, $name]): ?><li><span aria-hidden="true"><?= $arrow ?></span><span class="vh"><?= $name ?></span></li><?php endforeach; ?></ol><button type="button" class="play" hidden aria-label="<?= e(t('play')) ?>" title="<?= e(t('play')) ?>"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M6,3.5v13l11,-6.5z"/></svg></button></div>
<?php elseif ($en['code'] !== ''): ?>
<p class="digits"><span class="vh"><?= t('code') ?>: <?= e($en['code']) ?></span><?php foreach (str_split($en['code']) as $d): ?><span aria-hidden="true"><?= e($d) ?></span><?php endforeach; ?></p>
<?php elseif ($en['category'] === 'cheats'): ?>
<p class="nocode"><?= t('code_unknown') ?></p>
<?php endif; ?>
