<?php $role = current_user()['role']; ?>
<h1><?= e(t('nav.appeals')) ?></h1>
<?php if (!$rows): ?><p class="muted"><?= e(t('common.none')) ?></p><?php endif; ?>
<?php foreach ($rows as $a): ?>
<section class="card">
  <p><strong><?= e($a['full_name']) ?></strong> · <span dir="ltr"><?= e($a['university_no']) ?></span> · <span dir="ltr"><?= e($a['code']) ?></span> <?= e(lname($a)) ?> · <?= e(lname($a, 'term')) ?></p>
  <p><?= e(t('results.score')) ?>: <strong><?= e(rtrim(rtrim(number_format((float) $a['score'], 2, '.', ''), '0'), '.')) ?></strong> · <?= badge('appeal.status', $a['status']) ?> · <?= e(t('results.method')) ?>: <?= e(t('results.' . $a['method'])) ?> · <small class="muted"><?= e(fmt_date($a['created_at'])) ?></small></p>
  <p><?= nl2br(e($a['reason'])) ?></p>
  <?php if ($a['decision_note']): ?><p class="muted"><?= e(t('appeals.decision_note')) ?>: <?= e($a['decision_note']) ?></p><?php endif; ?>
  <?php if ($role === 'dean' || $role === 'council'): if ($a['status'] === 'submitted'): ?>
    <form method="post" action="<?= e(url('/appeals/' . $a['id'] . '/decide')) ?>" class="row"><?= csrf_field() ?>
      <input name="note" maxlength="500" placeholder="<?= e(t('appeals.note')) ?>">
      <button name="decision" value="accept" class="btn btn-sm"><?= e(t('appeals.accept')) ?></button>
      <button name="decision" value="reject" class="btn btn-ghost btn-sm"><?= e(t('appeals.reject')) ?></button></form>
  <?php endif; endif; ?>
  <?php if ($role === 'academic_affairs' && $a['status'] === 'accepted'): ?>
    <form method="post" action="<?= e(url('/appeals/' . $a['id'] . '/correct')) ?>" class="row"><?= csrf_field() ?>
      <select name="outcome"><option value="changed"><?= e(t('appeals.changed')) ?></option><option value="unchanged"><?= e(t('appeals.unchanged')) ?></option></select>
      <input name="score" inputmode="decimal" placeholder="<?= e(t('appeals.new_score')) ?>" dir="ltr">
      <input name="note" required maxlength="500" placeholder="<?= e(t('appeals.note')) ?>">
      <button class="btn btn-sm" data-confirm="<?= e(t('common.sure')) ?>"><?= e(t('appeals.record')) ?></button></form>
  <?php endif; ?>
</section>
<?php endforeach; ?>
