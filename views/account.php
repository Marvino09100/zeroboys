<div class="narrow">
<h1><?= t('account') ?></h1>
<p><?= t('account_as', ['email' => e($user['email'])]) ?></p>
<form method="post"><button class="btn" name="do" value="logout"><?= t('logout') ?></button></form>
<h2 class="sec"><?= t('delete_account') ?></h2>
<p class="prose"><?= t('delete_text') ?></p>
<form method="post" data-confirm="<?= e(t('delete_text')) ?>"><button class="btn danger" name="do" value="delete"><?= t('delete_account') ?></button></form>
</div>
