<?php require __DIR__ . '/_tabs.php'; ?>
<h1><?= e(t('catalog.courses')) ?></h1>
<div class="grid cols-2">
<section class="card"><h2><?= e(t('catalog.add_course')) ?></h2>
<form method="post" action="<?= e(url('/catalog/courses/save')) ?>">
  <?= csrf_field() ?>
  <div class="row"><label><?= e(t('catalog.code')) ?><input name="code" required dir="ltr" placeholder="PHR482"></label>
  <label><?= e(t('catalog.units')) ?><input type="number" name="units" min="1" max="10" value="3" required></label></div>
  <label><?= e(t('catalog.name_ar')) ?><input name="name_ar" required></label>
  <label><?= e(t('catalog.name_en')) ?><input name="name_en" required dir="ltr"></label>
  <div class="row"><label><?= e(t('students.department')) ?><select name="department_id"><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e(lname($d)) ?></option><?php endforeach; ?></select></label>
  <label><?= e(t('students.semester')) ?><input type="number" name="semester_no" min="1" max="12" value="1" required></label></div>
  <button class="btn"><?= e(t('common.save')) ?></button>
</form></section>
<section class="card"><h2><?= e(t('students.import')) ?></h2>
  <p class="muted"><?= e(t('catalog.import_help')) ?></p>
  <form method="post" action="<?= e(url('/catalog/courses/import')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <input type="file" name="file" required accept=".csv,.xlsx"><button class="btn"><?= e(t('common.import')) ?></button></form>
  <p><a href="<?= e(url('/templates/courses')) ?>">⬇ <?= e(t('common.template')) ?> (Excel)</a> · <a href="<?= e(url('/templates/courses?format=csv')) ?>">CSV</a></p>
</section></div>
<section class="card">
  <form method="get" class="row"><select name="dept"><option value="0"><?= e(t('common.all')) ?></option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= $dept === (int) $d['id'] ? 'selected' : '' ?>><?= e(lname($d)) ?></option><?php endforeach; ?></select><button class="btn btn-sm"><?= e(t('common.filter')) ?></button></form>
  <table class="table"><thead><tr><th><?= e(t('catalog.code')) ?></th><th><?= e(t('catalog.course')) ?></th><th><?= e(t('catalog.units')) ?></th><th><?= e(t('students.semester')) ?></th><th><?= e(t('students.department')) ?></th></tr></thead><tbody>
  <?php foreach ($courses as $c): ?><tr><td data-l="<?= e(t('catalog.code')) ?>" dir="ltr"><?= e($c['code']) ?></td><td data-l="<?= e(t('catalog.course')) ?>"><?= e(lname($c)) ?></td><td data-l="<?= e(t('catalog.units')) ?>"><?= (int) $c['units'] ?></td><td data-l="<?= e(t('students.semester')) ?>"><?= (int) $c['semester_no'] ?></td><td data-l="<?= e(t('students.department')) ?>"><?= e(lname($c, 'dept')) ?></td></tr><?php endforeach; ?>
  </tbody></table>
</section>
