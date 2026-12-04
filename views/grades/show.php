<p><a href="<?= e(url('/grades')) ?>">← <?= e(t('common.back')) ?></a></p>
<h1><?= e(t('grades.batch')) ?> #<?= (int) $b['id'] ?> <?= badge('batch.status', $b['status']) ?></h1>
<p class="muted"><?= e(lname($b, 'term')) ?> · <?= e(t('grades.kind_' . $b['kind'])) ?> · <?= e($b['uploader']) ?> · <?= e(fmt_dt($b['created_at'])) ?>
<?php if ($b['sha256']): ?> · <span dir="ltr" class="mono"><?= e(substr($b['sha256'], 0, 12)) ?>…</span><?php endif; ?></p>
<?php if ($actions): ?>
<section class="card"><h2><?= e(t('grades.actions')) ?></h2>
  <p class="muted"><?= e(t('grades.flow_help')) ?></p>
  <form method="post" action="<?= e(url('/grades/' . $b['id'] . '/advance')) ?>" class="row">
    <?= csrf_field() ?>
    <?php foreach ($actions as $a): ?>
      <button name="action" value="<?= e($a) ?>" class="btn <?= $a === 'cancel' ? 'btn-ghost' : '' ?>" data-confirm="<?= e(t('common.sure')) ?>"><?= e(t('grades.act.' . $a)) ?></button>
    <?php endforeach; ?>
  </form>
</section>
<?php elseif ($b['status'] === 'uploaded'): ?>
  <div class="alert alert-info"><?= e(t('grades.need_other_user')) ?></div>
<?php endif; ?>
<?php if ($errors): ?>
<section class="card"><h2><?= e(t('grades.errors')) ?> (<?= count($errors) ?>)</h2>
  <p class="muted"><?= e(t('grades.errors_help')) ?></p>
  <table class="table"><thead><tr><th><?= e(t('grades.row_no')) ?></th><th><?= e(t('grades.problem')) ?></th></tr></thead><tbody>
  <?php foreach ($errors as $er): ?><tr><td data-l="<?= e(t('grades.row_no')) ?>"><?= (int) $er['row'] ?></td><td data-l="<?= e(t('grades.problem')) ?>"><?= e(t($er['code'], $er['params'] ?? [])) ?></td></tr><?php endforeach; ?></tbody></table>
</section>
<?php endif; ?>
<?php if ($entries): ?>
<section class="card"><h2><?= e(t('grades.entries')) ?> (<?= count($entries) ?>)</h2>
<table class="table"><thead><tr><th><?= e(t('students.university_no')) ?></th><th><?= e(t('students.full_name')) ?></th><th><?= e(t('catalog.course')) ?></th><th><?= e(t('results.score')) ?></th><th><?= e(t('results.version')) ?></th></tr></thead><tbody>
<?php foreach ($entries as $e): ?><tr><td dir="ltr" data-l="<?= e(t('students.university_no')) ?>"><?= e($e['university_no']) ?></td><td data-l="<?= e(t('students.full_name')) ?>"><?= e($e['full_name']) ?></td><td data-l="<?= e(t('catalog.course')) ?>"><span dir="ltr"><?= e($e['code']) ?></span> <?= e(lname($e)) ?></td><td data-l="<?= e(t('results.score')) ?>"><strong><?= e(rtrim(rtrim(number_format((float) $e['score'], 2, '.', ''), '0'), '.')) ?></strong></td><td data-l="<?= e(t('results.version')) ?>"><?= (int) $e['version'] ?></td></tr><?php endforeach; ?>
</tbody></table></section>
<?php endif; ?>
<?php if (in_array(current_user()['role'], ['academic_affairs', 'registrar'], true) && $b['stored_name']): ?>
  <p><a href="<?= e(url('/files/grades/' . $b['id'])) ?>">⬇ <?= e(t('grades.original_file')) ?></a></p>
<?php endif; ?>
