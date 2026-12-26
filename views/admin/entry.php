<?php foreach ($errors as $er): ?><p class="error" role="alert"><?= e($er) ?></p><?php endforeach; ?>
<?php if ($sug): ?>
<div class="notice"><p><b>Gefundener Artikel:</b> <a href="<?= e($sug['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($sug['title']) ?></a></p>
<p><?= e($sug['excerpt']) ?></p>
<p>Prüfe den Fund im Artikel und beschreibe ihn in eigenen Worten. Texte und Bilder anderer Seiten sind urheberrechtlich geschützt.</p></div>
<?php endif; ?>
<form method="post" class="stack">
  <label for="title">Titel</label><input id="title" name="title" value="<?= e($en['title']) ?>" maxlength="120" required>
  <label for="category">Kategorie</label><select id="category" name="category"><?php foreach (CATEGORIES as $k): ?><option value="<?= $k ?>"<?= $k === $en['category'] ? ' selected' : '' ?>><?= e(cat($k, 'de')['name']) ?></option><?php endforeach; ?></select>
  <label for="body">Beschreibung</label><textarea id="body" name="body" rows="7" required><?= e($en['body']) ?></textarea>
  <label for="location">Fundort</label><input id="location" name="location" value="<?= e($en['location']) ?>">
<?php $px = $en['x']; $py = $en['y']; require ROOT . '/views/admin/_picker.php'; ?>
  <label for="unlock">Freischalten</label><input id="unlock" name="unlock" value="<?= e($en['unlock']) ?>">
  <label for="code">Code</label><input id="code" name="code" value="<?= e($en['code']) ?>" aria-describedby="codehint"><small id="codehint">Cheats: U = hoch, D = runter, L = links, R = rechts, zum Beispiel URDL. Tresore: nur Ziffern.</small>
  <label for="trust">Beleglage</label><select id="trust" name="trust"><?php foreach (TRUST as $k): ?><option value="<?= $k ?>"<?= $k === $en['trust'] ? ' selected' : '' ?>><?= t("trust_$k") ?></option><?php endforeach; ?></select>
  <label for="sources">Quellen, eine Adresse pro Zeile</label><textarea id="sources" name="sources" rows="3"><?= e($en['sources']) ?></textarea>
  <label class="check"><input type="checkbox" name="missable" value="1"<?= $en['missable'] ? ' checked' : '' ?>> Verpassbar</label>
  <label class="check"><input type="checkbox" name="published" value="1"<?= $en['published'] ? ' checked' : '' ?>> Online sichtbar</label>
  <button class="btn"><?= $sug ? 'Freischalten' : 'Speichern' ?></button>
</form>
<?php foreach ($tr as $l => $r): ?>
<h2 class="sec">Übersetzung: <?= e(t('name', [], $l)) ?></h2>
<?php if (!empty($r['missing'])): ?><p class="notice">Fehlt noch. Der Eintrag erscheint in dieser Sprache erst mit Übersetzung.</p><?php elseif ($r['stale']): ?><p class="notice">Veraltet: Der deutsche Text wurde danach geändert.</p><?php endif; ?>
<form method="post" class="stack">
  <input type="hidden" name="lang" value="<?= $l ?>">
  <label for="t-<?= $l ?>">Titel</label><input id="t-<?= $l ?>" name="title" value="<?= e($r['title']) ?>" required>
  <label for="b-<?= $l ?>">Beschreibung</label><textarea id="b-<?= $l ?>" name="body" rows="5" required><?= e($r['body']) ?></textarea>
  <label for="l-<?= $l ?>">Fundort</label><input id="l-<?= $l ?>" name="location" value="<?= e($r['location']) ?>">
  <label for="u-<?= $l ?>">Freischalten</label><input id="u-<?= $l ?>" name="unlock" value="<?= e($r['unlock']) ?>">
  <button class="btn plain" name="do" value="translation">Übersetzung speichern</button>
</form>
<?php endforeach; ?>
<?php if ($en['id']): ?>
<h2 class="sec">Eintrag löschen</h2>
<form method="post" data-confirm="Eintrag und Übersetzungen endgültig löschen?"><button class="btn danger" name="do" value="delete">Löschen</button></form>
<?php endif; ?>
