<div class="row">
<?php foreach (['offen' => 'Offen', 'online' => 'Auf der Karte', 'abgelehnt' => 'Abgelehnt'] as $k => $n): ?>  <a class="btn<?= $status === $k ? '' : ' plain' ?>" href="/admin/spots<?= $k === 'offen' ? '' : "?status=$k" ?>"<?= $status === $k ? ' aria-current="true"' : '' ?>><?= $n ?></a>
<?php endforeach; ?>
</div>
<?php if (!$rows): ?><p class="prose"><?= $status === 'offen' ? 'Keine offenen Orte. Neue Einträge von Nutzern erscheinen hier.' : 'Hier ist noch nichts.' ?></p><?php endif; ?>
<ul class="list">
<?php foreach ($rows as $s): ?>
<li class="item"><div class="txt">
  <h2><a href="/admin/spot/<?= $s['id'] ?>"><?= e($s['title']) ?></a></h2>
  <p class="body"><?= e($s['body']) ?></p>
  <p class="meta"><span><?= e(kind_name($s['kind'], 'de')) ?></span> <span>Nahe <?= e(near_place((float) $s['x'], (float) $s['y'])) ?></span> <span><?= strtoupper(e($s['lang'])) ?></span> <span><?= format_date($s['created_at']) ?></span> <span><?= e($s['email'] ?? 'Konto gelöscht') ?></span></p>
  <div class="row"><a class="btn" href="/admin/spot/<?= $s['id'] ?>"><?= $status === 'online' ? 'Bearbeiten' : 'Prüfen und freischalten' ?></a>
<?php if ($status === 'offen'): ?>    <form method="post" action="/admin/spot/<?= $s['id'] ?>"><button class="btn plain" name="do" value="reject">Ablehnen</button></form>
<?php endif; ?></div>
</div></li>
<?php endforeach; ?>
</ul>
