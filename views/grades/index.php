<?php $u = current_user(); ?>
<h1><?= e(t('nav.grades')) ?></h1>
<?php if ($u['role'] === 'academic_affairs'): ?>
<section class="card"><h2><?= e(t('grades.upload_title')) ?></h2>
  <p class="muted"><?= e(t('grades.upload_help')) ?></p>
  <form method="post" action="<?= e(url('/grades/upload')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label><?= e(t('catalog.terms')) ?><select name="term_id"><?php foreach ($terms as $tm): ?><option value="<?= (int) $tm['id'] ?>" <?= $tm['is_active'] ? 'selected' : '' ?>><?= e(lname($tm)) ?></option><?php endforeach; ?></select></label>
    <input type="file" name="file" required accept=".csv,.xlsx">
    <button class="btn"><?= e(t('grades.upload')) ?></button>
  </form>
  <p><a href="<?= e(url('/templates/grades')) ?>">⬇ <?= e(t('common.template')) ?> (Excel)</a> · <a href="<?= e(url('/templates/grades?format=csv')) ?>">CSV</a></p>
</section>
<?php endif; ?>
<section class="card"><table class="table"><thead><tr><th>#</th><th><?= e(t('catalog.terms')) ?></th><th><?= e(t('grades.kind')) ?></th><th><?= e(t('grades.rows')) ?></th><th><?= e(t('grades.status')) ?></th><th><?= e(t('grades.uploader')) ?></th><th><?= e(t('review.date')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($batches as $b): ?><tr>
  <td data-l="#"><?= (int) $b['id'] ?></td><td data-l="<?= e(t('catalog.terms')) ?>"><?= e(lname($b, 'term')) ?></td><td data-l="<?= e(t('grades.kind')) ?>"><?= e(t('grades.kind_' . $b['kind'])) ?></td>
  <td data-l="<?= e(t('grades.rows')) ?>"><?= (int) $b['row_count'] ?></td><td data-l="<?= e(t('grades.status')) ?>"><?= badge('batch.status', $b['status']) ?></td>
  <td data-l="<?= e(t('grades.uploader')) ?>"><?= e($b['uploader']) ?></td><td data-l="<?= e(t('review.date')) ?>"><?= e(fmt_date($b['created_at'])) ?></td>
  <td><a class="btn btn-sm" href="<?= e(url('/grades/' . $b['id'])) ?>"><?= e(t('common.open')) ?></a></td></tr><?php endforeach; ?>
</tbody></table></section>
