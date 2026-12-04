<section class="card narrow">
  <h1><?= e(t('auth.verify')) ?></h1>
  <p class="muted"><?= e(t('auth.verify_help', ['email' => (string) $email])) ?></p>
  <form method="post" action="<?= e(url('/verify')) ?>">
    <?= csrf_field() ?>
    <label><?= e(t('auth.code')) ?>
      <input name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" dir="ltr" class="code">
    </label>
    <button class="btn btn-block"><?= e(t('auth.verify')) ?></button>
  </form>
  <form method="post" action="<?= e(url('/verify/resend')) ?>" class="mt">
    <?= csrf_field() ?>
    <button class="btn btn-ghost btn-block"><?= e(t('auth.resend')) ?></button>
  </form>
</section>
