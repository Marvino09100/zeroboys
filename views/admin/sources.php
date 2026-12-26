<p class="prose">Diese Feeds werden bei jeder Suche gelesen. Nur Artikel, die GTA 6 und ein passendes Thema nennen, landen in den Vorschlägen.</p>
<div class="scroll"><table>
<thead><tr><th>Quelle</th><th>Letztes Ergebnis</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
<td><b><?= e($r['name']) ?></b><br><small><?= e($r['url']) ?></small></td>
<td><?= $r['enabled'] ? e($r['last_result'] ?: 'Noch nicht gelesen') : 'Pausiert' ?></td>
<td><form method="post" class="row"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn plain" name="do" value="toggle"><?= $r['enabled'] ? 'Pausieren' : 'Aktivieren' ?></button><button class="btn plain" name="do" value="delete">Löschen</button></form></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<h2 class="sec">Quelle hinzufügen</h2>
<form method="post" class="stack">
  <label for="name">Name</label><input id="name" name="name" required>
  <label for="url">Feed-Adresse (RSS oder Atom)</label><input id="url" name="url" type="url" required placeholder="https://">
  <button class="btn">Hinzufügen</button>
</form>
