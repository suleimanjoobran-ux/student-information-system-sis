<section class="card narrow">
  <h1><?= e(t('auth.login')) ?></h1>
  <form method="post" action="<?= e(url('/login')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <label><?= e(t('auth.username')) ?>
      <input name="username" value="<?= old('username') ?>" required autofocus autocomplete="username" dir="ltr">
    </label>
    <label><?= e(t('auth.password')) ?>
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn btn-block"><?= e(t('auth.login')) ?></button>
  </form>
  <p class="muted"><?= e(t('auth.first_time')) ?> <a href="<?= e(url('/activate')) ?>"><?= e(t('auth.activate')) ?></a></p>
</section>
