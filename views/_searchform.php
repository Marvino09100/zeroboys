<form class="search" action="<?= url('/search') ?>" role="search">
  <input type="search" name="q" aria-label="<?= t('search_label') ?>" placeholder="<?= t('search_ph') ?>" value="<?= e($q ?? '') ?>" maxlength="80" required>
  <button class="btn"><?= t('search') ?></button>
</form>
