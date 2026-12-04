<h1><?= e(t('nav.users')) ?></h1>
<div class="alert alert-info"><?= e(t('admin.it_scope')) ?></div>
<section class="card"><h2><?= e(t('admin.add_user')) ?></h2>
<form method="post" action="<?= e(url('/admin/users/create')) ?>">
  <?= csrf_field() ?>
  <div class="row"><label><?= e(t('auth.username')) ?><input name="username" required dir="ltr" pattern="[a-z0-9._-]{3,40}"></label>
  <label><?= e(t('students.full_name')) ?><input name="full_name" required></label></div>
  <div class="row"><label><?= e(t('admin.role')) ?><select name="role"><?php foreach ($roles as $r): ?><option value="<?= e($r) ?>"><?= e(role_label($r)) ?></option><?php endforeach; ?></select></label>
  <label><?= e(t('students.department')) ?><select name="department_id"><option value="0">—</option><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e(lname($d)) ?></option><?php endforeach; ?></select></label>
  <label><?= e(t('auth.email')) ?><input type="email" name="email" dir="ltr"></label></div>
  <button class="btn"><?= e(t('common.add')) ?></button>
</form></section>
<section class="card"><table class="table"><thead><tr><th><?= e(t('auth.username')) ?></th><th><?= e(t('students.full_name')) ?></th><th><?= e(t('admin.role')) ?></th><th><?= e(t('students.department')) ?></th><th><?= e(t('students.account')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr>
  <td dir="ltr" data-l="<?= e(t('auth.username')) ?>"><?= e($u['username']) ?></td><td data-l="<?= e(t('students.full_name')) ?>"><?= e($u['full_name']) ?></td><td data-l="<?= e(t('admin.role')) ?>"><?= e(role_label($u['role'])) ?></td><td data-l="<?= e(t('students.department')) ?>"><?= e(lname($u, 'dept')) ?: '—' ?></td>
  <td data-l="<?= e(t('students.account')) ?>"><?= $u['is_active'] ? e(t('students.active')) : e(t('admin.disabled')) ?></td>
  <td class="row">
    <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/reset')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" data-confirm="<?= e(t('common.sure')) ?>"><?= e(t('admin.reset')) ?></button></form>
    <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" data-confirm="<?= e(t('common.sure')) ?>"><?= e(t($u['is_active'] ? 'admin.disable' : 'admin.enable')) ?></button></form>
  </td></tr><?php endforeach; ?>
</tbody></table></section>
