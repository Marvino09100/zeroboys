<div class="row">
  <form method="post" action="/admin/scan"><button class="btn">Jetzt suchen</button></form>
  <span><?= $last ? 'Letzte Suche: ' . e((new DateTimeImmutable($last))->setTimezone(new DateTimeZone(config('timezone')))->format('d.m.Y H:i')) : 'Noch nicht gesucht' ?></span>
  <a href="/admin<?= $status === 'offen' ? '?status=abgelehnt' : '' ?>"><?= $status === 'offen' ? 'Abgelehnte zeigen' : 'Offene zeigen' ?></a>
</div>
<?php if (!$rows): ?><p class="prose"><?= $status === 'offen' ? 'Keine offenen Vorschläge. Starte eine Suche oder warte auf den nächsten automatischen Lauf.' : 'Nichts abgelehnt.' ?></p><?php endif; ?>
<ul class="list">
<?php foreach ($rows as $s): ?>
<li class="item"><div class="txt">
  <h2><a href="<?= e($s['url']) ?>" rel="noopener noreferrer" target="_blank"><?= e($s['title']) ?></a></h2>
<?php if ($s['excerpt'] !== ''): ?>  <p class="body"><?= e(mb_strimwidth($s['excerpt'], 0, 320, '…')) ?></p>
<?php endif; ?>  <p class="meta"><span><?= e(cat($s['category'], 'de')['name']) ?></span> <span><?= e($s['source']) ?></span><?php if ($s['published_at']): ?> <span><?= format_date($s['published_at']) ?></span><?php endif; ?></p>
  <div class="row">
    <a class="btn" href="/admin/entry/new?suggestion=<?= $s['id'] ?>">Prüfen und freischalten</a>
    <form method="post" action="/admin"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn plain" name="do" value="<?= $status === 'offen' ? 'reject' : 'restore' ?>"><?= $status === 'offen' ? 'Ablehnen' : 'Zurückholen' ?></button></form>
  </div>
</div></li>
<?php endforeach; ?>
</ul>
