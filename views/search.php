<h1><?= e($title) ?></h1>
<?php require ROOT . '/views/_searchform.php'; ?>
<?php if ($q !== '' && !$rows): ?><p class="prose"><?= t('search_none', ['q' => e($q)]) ?></p>
<?php elseif ($rows): require ROOT . '/views/_list.php'; endif; ?>
