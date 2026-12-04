<section class="card center">
  <h1><?= e((string) $code) ?></h1>
  <p><?= e(t('err.' . $code)) ?></p>
  <a class="btn" href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
</section>
