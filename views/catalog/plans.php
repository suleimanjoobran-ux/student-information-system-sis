<?php require __DIR__ . '/_tabs.php'; ?>
<h1><?= e(t('catalog.plans')) ?></h1>
<section class="card"><h2><?= e(t('catalog.add_plan')) ?></h2>
<form method="post" action="<?= e(url('/catalog/plans/upload')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <label><?= e(t('students.department')) ?><select name="department_id"><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e(lname($d)) ?></option><?php endforeach; ?></select></label>
  <label><?= e(t('catalog.plan_title')) ?><input name="title" required maxlength="190"></label>
  <input type="file" name="file" required accept="image/jpeg,image/png,application/pdf">
  <button class="btn"><?= e(t('docs.upload')) ?></button>
</form></section>
<section class="card"><table class="table"><thead><tr><th><?= e(t('catalog.plan_title')) ?></th><th><?= e(t('students.department')) ?></th><th><?= e(t('review.date')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($plans as $p): ?><tr><td data-l="<?= e(t('catalog.plan_title')) ?>"><?= e($p['title']) ?></td><td data-l="<?= e(t('students.department')) ?>"><?= e(lname($p, 'dept')) ?></td><td data-l="<?= e(t('review.date')) ?>"><?= e(fmt_date($p['created_at'])) ?></td><td><a class="btn btn-sm btn-ghost" target="_blank" rel="noopener" href="<?= e(url('/files/plan/' . $p['id'])) ?>"><?= e(t('common.open')) ?></a></td></tr><?php endforeach; ?>
</tbody></table></section>
