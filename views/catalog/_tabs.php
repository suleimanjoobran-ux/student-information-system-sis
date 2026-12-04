<?php $cur = $_SERVER['REQUEST_URI'] ?? ''; ?>
<div class="tabs no-print">
  <a href="<?= e(url('/catalog/courses')) ?>" class="<?= str_contains($cur, '/courses') ? 'on' : '' ?>"><?= e(t('catalog.courses')) ?></a>
  <a href="<?= e(url('/catalog/terms')) ?>" class="<?= str_contains($cur, '/terms') ? 'on' : '' ?>"><?= e(t('catalog.terms')) ?></a>
  <a href="<?= e(url('/catalog/plans')) ?>" class="<?= str_contains($cur, '/plans') ? 'on' : '' ?>"><?= e(t('catalog.plans')) ?></a>
</div>
