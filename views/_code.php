<?php if (is_dpad($en['code'])): $steps = code_steps($en['code']); ?>
<ol class="pad" aria-label="<?= t('code') ?>"><?php foreach ($steps as [$arrow, $name]): ?><li><span aria-hidden="true"><?= $arrow ?></span><span class="vh"><?= $name ?></span></li><?php endforeach; ?></ol>
<?php elseif ($en['code'] !== ''): ?>
<p class="digits"><span class="vh"><?= t('code') ?>: </span><?= e($en['code']) ?></p>
<?php elseif ($en['category'] === 'cheats'): ?>
<p class="nocode"><?= t('code_unknown') ?></p>
<?php endif; ?>
