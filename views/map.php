<?php
$icon = fn(string $k) => '<svg aria-hidden="true"><use href="#i-' . $k . '"/></svg>';
$by = array_fill_keys(KINDS, []);
foreach ($spots as $s) {
    if (($s['status'] ?? 'online') === 'online') {
        $by[$s['kind']][] = $s;
    }
}
$txt = [];
foreach (['map_near', 'map_close', 'map_more', 'spot_by', 'spot_wait', 'spot_no', 'spot_del', 'spot_delq', 'spot_net'] as $k) {
    $txt[$k] = t($k);
}
$txt['tick'] = t('mark');
ob_start();
require ROOT . '/views/_icons.php';
?>
<div class="mapwrap" id="main" data-map="main">
  <div class="map" data-stage tabindex="0" role="region" aria-label="<?= t('map_h1') ?>"><canvas></canvas><div class="pins"></div>
    <noscript><p class="notice"><?= t('map_js') ?></p></noscript>
  </div>
  <div class="maphead">
    <h1>GTA 6 <?= t('map_nav') ?></h1>
    <div class="kinds" role="group" aria-label="<?= t('map_filter') ?>">
<?php foreach (KINDS as $k): ?>      <button type="button" class="kind k-<?= $k ?>" data-kind="<?= $k ?>" aria-pressed="true"><i><?= $icon($k) ?></i> <?= e(kind_name($k)) ?></button>
<?php endforeach; ?>
    </div>
  </div>
  <div class="aim" hidden aria-hidden="true"></div>
  <div class="zoom"><button type="button" data-zoom="1" aria-label="<?= t('map_in') ?>">+</button><button type="button" data-zoom="-1" aria-label="<?= t('map_out') ?>">−</button><button type="button" data-zoom="0" aria-label="<?= t('map_fit') ?>" title="<?= t('map_fit') ?>"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 8V3h5M12 3h5v5M17 12v5h-5M8 17H3v-5"/></svg></button></div>
  <a class="btn add" data-add href="<?= current_user() ? '#' : url('/login') . '?next=map' ?>"><?= t('map_add') ?></a>
  <div class="sheet item" data-sheet="spot" hidden tabindex="-1" role="dialog" aria-labelledby="spot-title"></div>
  <div class="sheet slim" data-sheet="aim" hidden tabindex="-1" role="dialog" aria-label="<?= t('map_add') ?>">
    <p><?= t('map_aim') ?> <b data-near aria-live="polite"></b></p>
    <div class="row"><button type="button" class="btn" data-set><?= t('map_here') ?></button><button type="button" class="btn plain" data-cancel><?= t('map_cancel') ?></button></div>
  </div>
  <form class="sheet" data-sheet="form" hidden tabindex="-1" role="dialog" aria-labelledby="form-title">
    <h2 id="form-title"><?= t('spot_new') ?></h2>
    <p class="near"><span data-near></span> <button type="button" class="linkish" data-move><?= t('map_move') ?></button></p>
    <fieldset><legend><?= t('spot_kind') ?></legend><div class="kinds">
<?php foreach (KINDS as $k): ?>      <label class="kind k-<?= $k ?>"><input type="radio" name="kind" value="<?= $k ?>" required class="vh"><i><?= $icon($k) ?></i> <?= e(kind_name($k)) ?></label>
<?php endforeach; ?>
    </div></fieldset>
    <label for="spot-name"><?= t('spot_name') ?></label><input id="spot-name" name="title" minlength="3" maxlength="80" required autocomplete="off">
    <label for="spot-text"><?= t('spot_text') ?></label><textarea id="spot-text" name="body" rows="4" minlength="10" maxlength="600" required></textarea>
    <p class="error" role="alert" hidden></p>
    <div class="row"><button class="btn"><?= t('spot_send') ?></button><button type="button" class="btn plain" data-cancel><?= t('map_cancel') ?></button></div>
  </form>
  <p class="toast" role="status"></p>
</div>
<script type="application/json" id="mapdata"><?= json_encode(['places' => require ROOT . '/seed/places.php', 'spots' => $spots, 't' => $txt, 'user' => (bool) current_user(),
    'names' => array_combine(KINDS, array_map(fn($k) => kind_name($k), KINDS))], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php $GLOBALS['hero'] = ob_get_clean(); ?>
<h2 class="sec"><?= t('map_all') ?></h2>
<p class="prose"><?= t('map_note') ?></p>
<div class="spotlists">
<?php foreach ($by as $k => $list): if (!$list) continue; ?>
  <section><h3><?= e(kind_name($k)) ?></h3><ul class="links">
<?php foreach ($list as $s): ?>    <li><a href="#<?= $s['id'] ?>"<?= isset($s['lang']) ? ' lang="' . $s['lang'] . '"' : '' ?>><?= e($s['title']) ?></a> <span><?= e(isset($s['entry']) ? $s['loc'] : t('map_near', ['place' => $s['loc']])) ?></span></li>
<?php endforeach; ?>
  </ul></section>
<?php endforeach; ?>
</div>
<p class="hint"><?= t('map_source') ?> <a href="https://gta6.mgn.gg/every-place-on-the-gta-6-map" rel="noopener nofollow">gta6.mgn.gg</a></p>
