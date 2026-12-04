<?php
use App\Core\Lang;
$user = current_user();
$other = Lang::code() === 'ar' ? 'en' : 'ar';
?><!doctype html>
<html lang="<?= e(Lang::code()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' — ' : '') . e(t('app.name')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<header class="topbar no-print">
  <a class="brand" href="<?= e(url('/')) ?>">
    <span class="brand-mark" aria-hidden="true">أ</span>
    <span class="brand-text"><strong><?= e(t('app.name')) ?></strong><small><?= e(college_name()) ?></small></span>
  </a>
  <div class="topbar-end">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/lang/' . $other)) ?>" hreflang="<?= e($other) ?>"><?= e(t('lang.switch')) ?></a>
    <?php if ($user): ?>
      <span class="who"><?= e($user['full_name']) ?> · <em><?= e(role_label($user['role'])) ?></em></span>
      <form method="post" action="<?= e(url('/logout')) ?>" class="inline"><?= csrf_field() ?><button class="btn btn-ghost btn-sm"><?= e(t('nav.logout')) ?></button></form>
      <button class="btn btn-ghost btn-sm nav-toggle" type="button" data-toggle="nav" aria-label="<?= e(t('nav.menu')) ?>">☰</button>
    <?php endif; ?>
  </div>
</header>
<?php if ($user): ?>
<nav class="mainnav no-print" id="nav" aria-label="<?= e(t('nav.menu')) ?>">
  <?php foreach (nav_items($user['role']) as [$href, $key]): ?>
    <a href="<?= e(url($href)) ?>"><?= e(t($key)) ?></a>
  <?php endforeach; ?>
  <a href="<?= e(url('/password')) ?>"><?= e(t('auth.change_password')) ?></a>
</nav>
<?php endif; ?>
<main class="container">
  <?php foreach ($_SESSION['flash'] ?? [] as $f): ?>
    <div class="alert alert-<?= e($f['t']) ?>" role="alert"><?= e($f['m']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="footer no-print"><?= e(college_name()) ?> · <?= e(t('app.name')) ?></footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
