<div class="row"><a class="btn" href="/admin/entry/new">Neuer Eintrag</a>
<?php if ($missing): ?><form method="post" action="/admin/translate"><button class="btn plain"><?= $missing ?> fehlende Übersetzungen erstellen</button></form><?php endif; ?></div>
<div class="scroll"><table>
<thead><tr><th>Titel</th><th>Kategorie</th><th>Beleglage</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?><tr><td><a href="/admin/entry/<?= $r['id'] ?>"><?= e($r['title']) ?></a></td><td><?= e(cat($r['category'], 'de')['name']) ?></td><td><?= t('trust_' . $r['trust']) ?></td><td><?= $r['published'] ? 'Online' : 'Entwurf' ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
