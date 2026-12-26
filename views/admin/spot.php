<?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<p class="hint">Eingetragen am <?= format_date($s['created_at']) ?> von <?= e($s['email'] ?? 'einem gelöschten Konto') ?>, Sprache: <?= e(t('name', [], $s['lang'])) ?></p>
<form method="post" class="stack">
  <label for="title">Name</label><input id="title" name="title" value="<?= e($s['title']) ?>" minlength="3" maxlength="80" required>
  <label for="kind">Art</label><select id="kind" name="kind"><?php foreach (KINDS as $k): ?><option value="<?= $k ?>"<?= $k === $s['kind'] ? ' selected' : '' ?>><?= e(kind_name($k, 'de')) ?></option><?php endforeach; ?></select>
  <label for="body">Beschreibung</label><textarea id="body" name="body" rows="5" minlength="10" maxlength="600" required><?= e($s['body']) ?></textarea>
<?php $px = $s['x']; $py = $s['y']; require ROOT . '/views/admin/_picker.php'; ?>
  <button class="btn"><?= $s['status'] === 'online' ? 'Speichern' : 'Freischalten' ?></button>
</form>
<form method="post" class="row" data-confirm="Diesen Ort endgültig löschen?"><button class="btn danger" name="do" value="delete">Löschen</button></form>
