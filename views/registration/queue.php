<h1><?= e(t('nav.approvals')) ?></h1>
<?php if (!$rows): ?><p class="muted"><?= e(t('common.none')) ?></p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<section class="card">
  <p><strong><?= e($r['full_name']) ?></strong> · <span dir="ltr"><?= e($r['university_no']) ?></span> · <?= e(lname($r, 'dept')) ?> · <?= e(t('students.semester')) ?> <?= (int) $r['semester_no'] ?></p>
  <p><?= e(t('reg.total_units')) ?>: <strong class="<?= $r['total_units'] > $max ? 'danger' : '' ?>"><?= (int) $r['total_units'] ?></strong> / <?= (int) $max ?> · <small class="muted"><?= e(fmt_date($r['student_signed_at'])) ?></small></p>
  <p><a target="_blank" rel="noopener" href="<?= e(url('/registration/' . $r['id'] . '/print')) ?>"><?= e(t('common.open')) ?></a></p>
  <form method="post" action="<?= e(url('/approvals/' . $r['id'] . '/decide')) ?>" class="row">
    <?= csrf_field() ?>
    <input name="reason" placeholder="<?= e(t('reg.return_reason')) ?>" maxlength="500">
    <button name="decision" value="approve" class="btn btn-sm"><?= e(t('common.approve')) ?></button>
    <button name="decision" value="return" class="btn btn-ghost btn-sm"><?= e(t('reg.return')) ?></button>
  </form>
</section>
<?php endforeach; ?>
