<h1><?= e(t('nav.review_docs')) ?></h1>
<section class="card"><h2><?= e(t('review.pending_docs')) ?></h2>
<?php if (!$pending): ?><p class="muted"><?= e(t('common.none')) ?></p><?php else: ?>
<table class="table"><thead><tr><th><?= e(t('students.university_no')) ?></th><th><?= e(t('students.full_name')) ?></th><th><?= e(t('students.department')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($pending as $s): ?>
<tr><td data-l="<?= e(t('students.university_no')) ?>" dir="ltr"><?= e($s['university_no']) ?></td><td data-l="<?= e(t('students.full_name')) ?>"><?= e($s['full_name']) ?></td><td data-l="<?= e(t('students.department')) ?>"><?= e(lname($s, 'dept')) ?></td>
<td><a class="btn btn-sm" href="<?= e(url('/review/documents/' . $s['id'])) ?>"><?= e(t('common.review')) ?></a></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></section>

<section class="card"><h2><?= e(t('review.equivalence_waiting')) ?></h2>
<?php if (!$foreign): ?><p class="muted"><?= e(t('common.none')) ?></p><?php else: ?>
<ul class="plain"><?php foreach ($foreign as $s): ?><li><a href="<?= e(url('/review/documents/' . $s['id'])) ?>"><?= e($s['university_no'] . ' — ' . $s['full_name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>

<section class="card"><h2><?= e(t('review.change_requests')) ?></h2>
<?php if (!$changes): ?><p class="muted"><?= e(t('common.none')) ?></p><?php endif; ?>
<?php foreach ($changes as $c): ?>
  <div class="item">
    <p><strong><?= e($c['university_no'] . ' — ' . $c['full_name']) ?></strong> <small class="muted"><?= e(fmt_date($c['created_at'])) ?></small></p>
    <p><?= nl2br(e($c['note'])) ?></p>
    <form method="post" action="<?= e(url('/review/change/' . $c['id'] . '/decide')) ?>" class="row">
      <?= csrf_field() ?>
      <button name="action" value="approve" class="btn btn-sm"><?= e(t('common.approve')) ?></button>
      <button name="action" value="reject" class="btn btn-ghost btn-sm"><?= e(t('common.reject')) ?></button>
    </form>
  </div>
<?php endforeach; ?></section>
