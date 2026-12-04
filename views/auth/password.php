<section class="card narrow">
  <h1><?= e(t('auth.change_password')) ?></h1>
  <?php if ($forced): ?><div class="alert alert-info"><?= e(t('auth.must_change')) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('/password')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <label><?= e(t('auth.current_password')) ?><input type="password" name="current" required autocomplete="current-password"></label>
    <label><?= e(t('auth.new_password')) ?><input type="password" name="password" required minlength="8" autocomplete="new-password">
      <small class="muted"><?= e(t('auth.password_rule')) ?></small></label>
    <label><?= e(t('auth.password_again')) ?><input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
    <button class="btn btn-block"><?= e(t('common.save')) ?></button>
  </form>
</section>
