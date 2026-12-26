<?php // Position auf der Karte wählen. $px, $py: aktuelle Werte oder null ?>
<?php require_once ROOT . '/views/_icons.php'; ?>
<div class="pick" data-map="pick">
  <span class="picklabel" id="picklabel">Position auf der Karte: <b data-near></b></span>
  <div class="map" data-stage role="group" aria-labelledby="picklabel"><canvas></canvas><div class="pins"></div>
    <div class="zoom"><button type="button" data-zoom="1" aria-label="Vergrößern">+</button><button type="button" data-zoom="-1" aria-label="Verkleinern">−</button></div></div>
  <small>Klick auf die Karte, um die Position zu setzen. <button type="button" class="linkish" data-clear>Von der Karte nehmen</button></small>
  <input type="hidden" name="x" value="<?= e((string) $px) ?>"><input type="hidden" name="y" value="<?= e((string) $py) ?>">
</div>
<script type="application/json" id="mapdata"><?= json_encode(['places' => require ROOT . '/seed/places.php', 'spots' => []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
