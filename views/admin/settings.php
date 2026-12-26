<p class="prose">Der Datenschutztext ist ein Entwurf, der die Technik dieser Seite beschreibt. Ergänze die Stellen in eckigen Klammern und lass ihn prüfen.</p>
<form method="post" class="stack">
  <label for="impressum">Impressum</label><textarea id="impressum" name="impressum" rows="8"><?= e($impressum) ?></textarea>
  <label for="datenschutz">Datenschutz</label><textarea id="datenschutz" name="datenschutz" rows="20"><?= e($datenschutz) ?></textarea>
  <button class="btn">Speichern</button>
</form>
