<div class="narrow">
<h1><?= e($title) ?></h1>
<?php if ($state === 'sent'): ?>
<p class="prose"><?= t('sent_text') ?></p>
<?php elseif ($state === 'confirm'): ?>
<form method="post"><button class="btn"><?= t('confirm_btn') ?></button></form>
<?php else: ?>
<?php if (!empty($error)): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<p class="prose"><?= !empty($next) ? t('spot_login') . ' ' : '' ?><?= t('login_lead') ?></p>
<form method="post" action="<?= url('/login') ?>" class="stack">
<?php if (!empty($next)): ?>  <input type="hidden" name="next" value="map">
<?php endif; ?>  <label for="email"><?= t('email') ?></label>
  <input type="email" id="email" name="email" autocomplete="email" required maxlength="254" value="<?= e($email ?? '') ?>">
  <button class="btn"><?= t('send_link') ?></button>
</form>
<p class="hint"><?= t('login_why') ?></p>
<?php endif; ?>
</div>
