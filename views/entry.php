<?php ob_start(); $m = $en['category']; ?>
<div class="chero small c-<?= $m ?>" id="main"><div class="in">
  <div class="item" data-id="<?= $en['id'] ?>">
    <nav class="crumbs"><a href="<?= url('/') ?>"><?= t('home') ?></a> <span aria-hidden="true">›</span> <a href="<?= cat_url($m) ?>"><?= e($info['name']) ?></a></nav>
    <h1><?= e($en['title']) ?></h1>
<?php require ROOT . '/views/_code.php'; ?>
    <label class="mark"><span class="tick"><input type="checkbox" data-tick="<?= $en['id'] ?>" aria-label="<?= e(t('tick', ['title' => $en['title']])) ?>"></span> <span aria-hidden="true"><?= t('mark') ?></span></label>
  </div>
<?php require ROOT . '/views/_motif.php'; ?>
</div></div>
<?php $GLOBALS['hero'] = ob_get_clean(); ?>
<article class="entry">
<?php foreach (explode("\n", $en['body']) as $p): if (trim($p) !== ''): ?>  <p class="prose"><?= e($p) ?></p>
<?php endif; endforeach; ?>
  <dl>
<?php if ($en['location'] !== ''): ?>    <div><dt><?= t('where') ?></dt><dd><?= e($en['location']) ?></dd></div>
<?php endif; if ($en['x'] !== null && in_array($m, KINDS, true)): ?>    <div><dt><?= t('map_nav') ?></dt><dd><a href="<?= map_url() ?>#e<?= $en['id'] ?>"><?= t('map_show') ?></a></dd></div>
<?php endif; if ($en['unlock'] !== ''): ?>    <div><dt><?= t('unlock') ?></dt><dd><?= e($en['unlock']) ?></dd></div>
<?php endif; ?>
  </dl>
  <p class="meta"><span class="trust <?= $en['trust'] ?>"><?= t('trust_' . $en['trust']) ?></span><?php if ($en['missable']): ?> <span class="miss"><?= t('missable') ?></span><?php endif; ?> <span><?= t('updated', ['date' => format_date($en['updated_at'])]) ?></span></p>
<?php if ($en['sources'] !== ''): ?>
  <p class="src"><b><?= t('sources') ?></b><?php foreach (explode("\n", $en['sources']) as $s): ?> <a href="<?= e($s) ?>" rel="noopener nofollow"><?= e(preg_replace('/^www\./', '', (string) parse_url($s, PHP_URL_HOST))) ?></a><?php endforeach; ?></p>
<?php endif; ?>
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
