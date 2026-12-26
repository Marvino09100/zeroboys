<nav class="crumbs"><a href="<?= url('/') ?>"><?= t('home') ?></a> <span aria-hidden="true">›</span> <a href="<?= cat_url($en['category']) ?>"><?= e($info['name']) ?></a></nav>
<article class="entry item" data-id="<?= $en['id'] ?>">
  <label class="tick"><input type="checkbox" data-tick="<?= $en['id'] ?>" aria-label="<?= e(t('tick', ['title' => $en['title']])) ?>"></label>
  <div class="txt">
    <h1><?= e($en['title']) ?></h1>
<?php require ROOT . '/views/_code.php'; ?>
<?php foreach (explode("\n", $en['body']) as $p): if (trim($p) !== ''): ?>    <p class="prose"><?= e($p) ?></p>
<?php endif; endforeach; ?>
    <dl>
<?php if ($en['location'] !== ''): ?>      <dt><?= t('where') ?></dt><dd><?= e($en['location']) ?></dd>
<?php endif; if ($en['unlock'] !== ''): ?>      <dt><?= t('unlock') ?></dt><dd><?= e($en['unlock']) ?></dd>
<?php endif; ?>
    </dl>
    <p class="meta"><span class="trust <?= $en['trust'] ?>"><?= t('trust_' . $en['trust']) ?></span><?php if ($en['missable']): ?> <span class="miss"><?= t('missable') ?></span><?php endif; ?> <span><?= t('updated', ['date' => format_date($en['updated_at'])]) ?></span></p>
<?php if ($en['sources'] !== ''): ?>
    <h2 class="sec"><?= t('sources') ?></h2>
    <ul class="links">
<?php foreach (explode("\n", $en['sources']) as $s): ?>      <li><a href="<?= e($s) ?>" rel="noopener nofollow"><?= e(preg_replace('/^www\./', '', (string) parse_url($s, PHP_URL_HOST))) ?></a></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </div>
</article>
<?php if ($more): ?>
<section>
  <h2 class="sec"><?= t('more_in', ['cat' => e($info['name'])]) ?></h2>
  <ul class="links">
<?php foreach ($more as $n): ?>    <li><a href="<?= e(entry_url($n)) ?>"><?= e($n['title']) ?></a></li>
<?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
