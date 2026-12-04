<section class="card narrow">
  <h1><?= e(t('auth.activate')) ?></h1>
  <p class="muted"><?= e(t('auth.activate_help')) ?></p>
  <form method="post" action="<?= e(url('/activate')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <label><?= e(t('students.university_no')) ?>
      <input name="university_no" value="<?= old('university_no') ?>" required inputmode="numeric" dir="ltr">
    </label>
    <label><?= e(t('auth.id_number')) ?>
      <input name="id_number" value="<?= old('id_number') ?>" required dir="ltr">
    </label>
    <label><?= e(t('auth.email')) ?>
      <input type="email" name="email" value="<?= old('email') ?>" required dir="ltr">
    </label>
    <label><?= e(t('auth.password')) ?>
      <input type="password" name="password" required minlength="8" autocomplete="new-password">
      <small class="muted"><?= e(t('auth.password_rule')) ?></small>
    </label>
    <label><?= e(t('auth.password_again')) ?>
      <input type="password" name="password2" required minlength="8" autocomplete="new-password">
    </label>
    <button class="btn btn-block"><?= e(t('auth.activate')) ?></button>
  </form>
  <p class="muted"><a href="<?= e(url('/login')) ?>"><?= e(t('auth.login')) ?></a></p>
</section>
