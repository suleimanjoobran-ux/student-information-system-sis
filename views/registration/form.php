<h1><?= e(t('reg.form_title')) ?></h1>
<?php if ($term): ?><p class="muted"><?= e(t('reg.term')) ?>: <strong><?= e(lname($term)) ?></strong></p><?php endif; ?>
<?php if ($blocker): ?>
  <div class="alert alert-info"><?= e(t($blocker)) ?></div>
  <?php if ($blocker === 'reg.docs_needed' || $blocker === 'reg.equivalence_needed'): ?><a class="btn" href="<?= e(url('/documents')) ?>"><?= e(t('nav.documents')) ?></a><?php endif; ?>
<?php else: ?>
  <section class="card">
    <p><strong><?= e($s['full_name']) ?></strong> · <span dir="ltr"><?= e($s['university_no']) ?></span> · <?= e(t('students.semester')) ?> <?= (int) $s['semester_no'] ?></p>
    <p><?= e(t('reg.status')) ?>: <?= badge('reg.status', $reg['status']) ?>
       <?php if ($reg['status'] === 'returned'): ?><span class="alert alert-error"><?= e(t('reg.returned_reason')) ?>: <?= e($reg['return_reason']) ?></span><?php endif; ?></p>
    <?php if (!$editable): ?>
      <p class="muted"><?= e(t('reg.locked')) ?></p>
      <p><a class="btn" target="_blank" rel="noopener" href="<?= e(url('/registration/' . $reg['id'] . '/print')) ?>"><?= e(t('reg.print')) ?></a></p>
    <?php endif; ?>
  </section>
  <form method="post" action="<?= e(url('/registration/save')) ?>" id="regform" data-max="<?= (int) $max ?>">
    <?= csrf_field() ?>
    <?php foreach (['stage' => 'reg.cat_stage', 'carryover' => 'reg.cat_carryover', 'term' => 'reg.cat_term'] as $cat => $label):
        $list = $editable ? $options[$cat] : array_values(array_filter($reg['lines'] ?? [], static fn ($l) => $l['category'] === $cat));
        if (!$editable && !$list) { continue; } ?>
    <section class="card">
      <h2><?= e(t($label)) ?></h2>
      <?php if (!$list): ?><p class="muted"><?= e(t('common.none')) ?></p><?php else: ?>
      <table class="table"><thead><tr><?php if ($editable): ?><th></th><?php endif; ?><th><?= e(t('catalog.code')) ?></th><th><?= e(t('catalog.course')) ?></th><th><?= e(t('catalog.units')) ?></th><th><?= e(t('reg.attempt')) ?></th></tr></thead><tbody>
      <?php foreach ($list as $c):
          $cid = (int) ($editable ? $c['id'] : $c['course_id']);
          $att = $editable ? \App\Services\RegistrationService::attemptNo((int) $s['id'], $cid, (int) $reg['id']) : (int) $c['attempt_no']; ?>
        <tr>
          <?php if ($editable): ?><td><input type="checkbox" class="course-check" name="courses[]" value="<?= $cid ?>" data-units="<?= (int) $c['units'] ?>" <?= in_array($cid, $selected, true) ? 'checked' : '' ?> aria-label="<?= e($c['code']) ?>"></td>
          <?php endif; ?>
          <td data-l="<?= e(t('catalog.code')) ?>" dir="ltr"><?= e($c['code']) ?><?php if (!$editable): ?><input type="checkbox" class="course-check" data-units="<?= (int) $c['units'] ?>" checked disabled hidden><?php endif; ?></td>
          <td data-l="<?= e(t('catalog.course')) ?>"><?= e(lname($c)) ?></td>
          <td data-l="<?= e(t('catalog.units')) ?>"><?= (int) $c['units'] ?></td>
          <td data-l="<?= e(t('reg.attempt')) ?>"><?= e(t($att === 1 ? 'reg.first_time' : 'reg.repeat')) ?></td>
        </tr>
      <?php endforeach; ?></tbody></table><?php endif; ?>
    </section>
    <?php endforeach; ?>
    <section class="card sticky-bar">
      <strong><?= e(t('reg.total_units')) ?>: <span id="units-total">0</span> / <?= (int) $max ?></strong>
      <?php if ($editable): ?>
      <div class="row">
        <button class="btn btn-ghost" name="action" value="save"><?= e(t('reg.save_draft')) ?></button>
        <button class="btn" name="action" value="submit" data-confirm="<?= e(t('reg.confirm_submit')) ?>"><?= e(t('reg.submit')) ?></button>
      </div><?php endif; ?>
    </section>
  </form>
<?php endif; ?>
