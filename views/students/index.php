<h1><?= e(t('nav.students')) ?></h1>
<div class="grid cols-2">
<section class="card"><h2><?= e(t('students.add')) ?></h2>
<form method="post" action="<?= e(url('/students/create')) ?>">
  <?= csrf_field() ?>
  <label><?= e(t('students.university_no')) ?><input name="university_no" value="<?= old('university_no') ?>" required dir="ltr"></label>
  <label><?= e(t('students.full_name')) ?><input name="full_name" value="<?= old('full_name') ?>" required></label>
  <div class="row">
    <label><?= e(t('students.id_type')) ?><select name="id_type"><option value="national"><?= e(t('students.id_national')) ?></option><option value="passport"><?= e(t('students.id_passport')) ?></option></select></label>
    <label><?= e(t('students.id_number')) ?><input name="id_number" value="<?= old('id_number') ?>" required dir="ltr"></label>
  </div>
  <div class="row">
    <label><?= e(t('students.department')) ?><select name="department_id"><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e(lname($d)) ?></option><?php endforeach; ?></select></label>
    <label><?= e(t('students.semester')) ?><input type="number" name="semester_no" min="1" max="12" value="1" required></label>
  </div>
  <label><?= e(t('students.advisor')) ?><select name="advisor_id"><option value="0">—</option><?php foreach ($advisors as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['full_name']) ?></option><?php endforeach; ?></select></label>
  <button class="btn"><?= e(t('common.add')) ?></button>
</form></section>
<section class="card"><h2><?= e(t('students.import')) ?></h2>
  <p class="muted"><?= e(t('students.import_help')) ?></p>
  <form method="post" action="<?= e(url('/students/import')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="file" name="file" required accept=".csv,.xlsx">
    <button class="btn"><?= e(t('common.import')) ?></button>
  </form>
  <p><a href="<?= e(url('/templates/students')) ?>">⬇ <?= e(t('common.template')) ?> (Excel)</a> · <a href="<?= e(url('/templates/students?format=csv')) ?>">CSV</a></p>
</section>
</div>
<section class="card">
  <form method="get" class="row"><input name="q" value="<?= e($q) ?>" placeholder="<?= e(t('common.search')) ?>"><button class="btn btn-sm"><?= e(t('common.search')) ?></button></form>
  <table class="table"><thead><tr><th><?= e(t('students.university_no')) ?></th><th><?= e(t('students.full_name')) ?></th><th><?= e(t('students.department')) ?></th><th><?= e(t('students.semester')) ?></th><th><?= e(t('students.advisor')) ?></th><th><?= e(t('students.account')) ?></th><th><?= e(t('docs.overall')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($students as $s): ?>
    <tr>
      <td data-l="<?= e(t('students.university_no')) ?>" dir="ltr"><?= e($s['university_no']) ?></td>
      <td data-l="<?= e(t('students.full_name')) ?>"><?= e($s['full_name']) ?></td>
      <td data-l="<?= e(t('students.department')) ?>"><?= e(lname($s, 'dept')) ?></td>
      <td data-l="<?= e(t('students.semester')) ?>" colspan="3">
        <form method="post" action="<?= e(url('/students/' . $s['id'] . '/update')) ?>" class="row">
          <?= csrf_field() ?>
          <input type="hidden" name="department_id" value="<?= (int) $s['department_id'] ?>">
          <input class="narrow-input" type="number" name="semester_no" min="1" max="12" value="<?= (int) $s['semester_no'] ?>">
          <select name="advisor_id"><option value="0">—</option><?php foreach ($advisors as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (int) $s['advisor_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['full_name']) ?></option><?php endforeach; ?></select>
          <span><?= $s['user_id'] ? e(t('students.active')) : e(t('students.not_active')) ?></span>
          <button class="btn btn-ghost btn-sm"><?= e(t('common.save')) ?></button>
        </form>
      </td>
      <td data-l="<?= e(t('docs.overall')) ?>"><?= badge('docs_status', $s['docs_status']) ?></td><td></td>
    </tr>
  <?php endforeach; ?></tbody></table>
</section>
