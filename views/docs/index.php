<?php $kindKey = ['photo' => 'docs.photo', 'id_doc' => ($s['id_type'] === 'passport' ? 'docs.passport' : 'docs.national_id'), 'secondary_cert' => 'docs.secondary']; ?>
<h1><?= e(t('nav.documents')) ?></h1>
<p><?= e(t('docs.overall')) ?>: <?= badge('docs_status', $s['docs_status']) ?></p>
<?php if ($s['cert_origin'] === 'foreign'): ?>
  <p><?= e(t('docs.equivalence')) ?>: <?= $s['equivalence_confirmed'] ? badge('doc', 'approved') : '<span class="badge b-pending">' . e(t('docs.equivalence_pending')) . '</span>' ?></p>
<?php endif; ?>
<?php if ($s['docs_locked']): ?>
  <div class="alert alert-info"><?= e(t('docs.locked')) ?></div>
<?php endif; ?>

<div class="grid cols-3">
<?php foreach ($kinds as $k): $d = $docs[$k] ?? null; ?>
  <section class="card">
    <h2><?= e(t($kindKey[$k])) ?></h2>
    <?php if ($d): ?>
      <p><?= badge('doc', $d['status']) ?> <small class="muted"><?= e(fmt_date($d['created_at'])) ?></small></p>
      <?php if ($d['status'] === 'rejected'): ?><p class="alert alert-error"><?= e(t('docs.rejected_reason')) ?>: <?= e($d['reason']) ?></p><?php endif; ?>
      <?php if (str_starts_with($d['mime'], 'image/')): ?>
        <a href="<?= e(url('/files/document/' . $d['id'])) ?>" target="_blank" rel="noopener"><img class="thumb" src="<?= e(url('/files/document/' . $d['id'])) ?>" alt="<?= e(t($kindKey[$k])) ?>"></a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/files/document/' . $d['id'])) ?>" target="_blank" rel="noopener"><?= e(t('common.open')) ?> (PDF)</a>
      <?php endif; ?>
    <?php else: ?>
      <p class="muted"><?= e(t('docs.missing')) ?></p>
    <?php endif; ?>
    <?php if (!$s['docs_locked']): ?>
      <form method="post" action="<?= e(url('/documents/upload')) ?>" enctype="multipart/form-data" class="mt">
        <?= csrf_field() ?>
        <input type="hidden" name="kind" value="<?= e($k) ?>">
        <?php if ($k === 'secondary_cert'): ?>
          <label><?= e(t('docs.cert_origin')) ?>
            <select name="cert_origin">
              <option value="local" <?= $s['cert_origin'] === 'local' ? 'selected' : '' ?>><?= e(t('docs.origin_local')) ?></option>
              <option value="foreign" <?= $s['cert_origin'] === 'foreign' ? 'selected' : '' ?>><?= e(t('docs.origin_foreign')) ?></option>
            </select>
          </label>
        <?php endif; ?>
        <input type="file" name="file" required accept="<?= $k === 'photo' ? 'image/jpeg,image/png' : 'image/jpeg,image/png,application/pdf' ?>">
        <button class="btn btn-sm"><?= e(t($d ? 'docs.replace' : 'docs.upload')) ?></button>
      </form>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
<p class="muted"><?= e(t('docs.formats', ['mb' => cfg_int('MAX_UPLOAD_MB', 5)])) ?></p>

<?php if ($s['docs_locked']): ?>
  <section class="card">
    <h2><?= e(t('docs.change_title')) ?></h2>
    <?php if ($pendingChange): ?>
      <p class="muted"><?= e(t('docs.change_exists')) ?></p>
    <?php else: ?>
      <form method="post" action="<?= e(url('/documents/change-request')) ?>">
        <?= csrf_field() ?>
        <label><?= e(t('docs.change_note')) ?><textarea name="note" required minlength="10" maxlength="1000" rows="3"></textarea></label>
        <button class="btn"><?= e(t('docs.change_send')) ?></button>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>
