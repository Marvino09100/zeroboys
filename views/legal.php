<h1><?= e($title) ?></h1>
<?php if (lang() !== 'de'): ?><p><?= t('german_only') ?></p><?php endif; ?>
<div class="legal" lang="de"><?= nl2br(e($text !== '' ? $text : 'Noch nicht hinterlegt.')) ?></div>
