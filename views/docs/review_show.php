<?php $kindKey = ['photo' => 'docs.photo', 'id_doc' => ($s['id_type'] === 'passport' ? 'docs.passport' : 'docs.national_id'), 'secondary_cert' => 'docs.secondary']; ?>
<p><a href="<?= e(url('/review/documents')) ?>">← <?= e(t('common.back')) ?></a></p>
<h1><?= e($s['full_name']) ?></h1>
<p dir="ltr" class="muted"><?= e($s['university_no']) ?> · <?= e(lname($s, 'dept')) ?> · <?= e(t('students.id_' . $s['id_type'])) ?>: <?= e($s['id_number']) ?></p>
<p><?= e(t('docs.overall')) ?>: <?= badge('docs_status', $s['docs_status']) ?></p>
<div class="alert alert-info"><?= e(t('review.photo_hint')) ?></div>
<div class="grid cols-3">
<?php foreach ($kinds as $k): $d = $docs[$k] ?? null; ?>
<section class="card">
  <h2><?= e(t($kindKey[$k])) ?></h2>
  <?php if (!$d): ?><p class="muted"><?= e(t('docs.missing')) ?></p><?php else: ?>
    <p><?= badge('doc', $d['status']) ?></p>
    <?php if (str_starts_with($d['mime'], 'image/')): ?>
      <a href="<?= e(url('/files/document/' . $d['id'])) ?>" target="_blank" rel="noopener"><img class="thumb" src="<?= e(url('/files/document/' . $d['id'])) ?>" alt=""></a>
    <?php else: ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/files/document/' . $d['id'])) ?>" target="_blank" rel="noopener">PDF</a><?php endif; ?>
    <?php if ($d['status'] === 'pending' || $d['status'] === 'rejected' || $d['status'] === 'approved'): ?>
    <form method="post" action="<?= e(url('/review/document/' . $d['id'] . '/decide')) ?>" class="mt">
      <?= csrf_field() ?>
      <label><?= e(t('review.reason')) ?><input name="reason" maxlength="500" value="<?= e($d['reason'] ?? '') ?>"></label>
      <div class="row">
        <button name="action" value="approve" class="btn btn-sm"><?= e(t('common.approve')) ?></button>
        <button name="action" value="reject" class="btn btn-ghost btn-sm"><?= e(t('common.reject')) ?></button>
      </div>
    </form>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php endforeach; ?>
</div>
<?php if ($s['cert_origin'] === 'foreign'): ?>
<section class="card">
  <h2><?= e(t('docs.equivalence')) ?></h2>
  <p><?= $s['equivalence_confirmed'] ? badge('doc', 'approved') . ' ' . e(fmt_date($s['equivalence_at'])) : e(t('docs.equivalence_pending')) ?></p>
  <form method="post" action="<?= e(url('/review/documents/' . $s['id'] . '/equivalence')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="confirm" value="<?= $s['equivalence_confirmed'] ? '0' : '1' ?>">
    <button class="btn" data-confirm="<?= e(t('common.sure')) ?>"><?= e(t($s['equivalence_confirmed'] ? 'review.revoke_equivalence' : 'review.confirm_equivalence')) ?></button>
  </form>
</section>
<?php endif; ?>
