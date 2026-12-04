<h1><?= e(t('nav.results')) ?></h1>
<div class="alert alert-info"><?= e(t('results.explain')) ?></div>
<?php if (!$groups): ?><p class="muted"><?= e(t('results.none')) ?></p><?php endif; ?>
<?php foreach ($groups as $g): ?>
<section class="card"><h2><?= e($g['title']) ?></h2>
<table class="table"><thead><tr><th><?= e(t('catalog.code')) ?></th><th><?= e(t('catalog.course')) ?></th><th><?= e(t('catalog.units')) ?></th><th><?= e(t('results.score')) ?></th><th><?= e(t('results.status')) ?></th><th><?= e(t('results.appeal')) ?></th></tr></thead><tbody>
<?php foreach ($g['items'] as $e): $sc = (float) $e['score']; ?>
<tr>
  <td data-l="<?= e(t('catalog.code')) ?>" dir="ltr"><?= e($e['code']) ?></td>
  <td data-l="<?= e(t('catalog.course')) ?>"><?= e(lname($e)) ?></td>
  <td data-l="<?= e(t('catalog.units')) ?>"><?= (int) $e['units'] ?></td>
  <td data-l="<?= e(t('results.score')) ?>"><strong class="<?= $sc >= $pass ? 'ok' : 'danger' ?>"><?= e(rtrim(rtrim(number_format($sc, 2, '.', ''), '0'), '.')) ?></strong>
    <?php if ($e['prev']): ?><br><small class="muted"><?= e(t('results.previous')) ?>: <s><?= e(rtrim(rtrim(number_format((float) $e['prev']['score'], 2, '.', ''), '0'), '.')) ?></s></small><?php endif; ?></td>
  <td data-l="<?= e(t('results.status')) ?>"><?= $e['status'] === 'final' ? badge('grade.status', 'final') : badge('grade.status', 'provisional') ?>
    <?php if ($e['appeal'] && in_array($e['appeal']['status'], ['submitted', 'accepted', 'corrected'], true)): ?><br><small><?= e(t('results.under_review')) ?></small><?php endif; ?></td>
  <td data-l="<?= e(t('results.appeal')) ?>">
    <?php if ($e['appeal']): ?>
      <?= badge('appeal.status', $e['appeal']['status']) ?>
      <?php if ($e['appeal']['decision_note']): ?><br><small class="muted"><?= e($e['appeal']['decision_note']) ?></small><?php endif; ?>
    <?php elseif ($e['can_appeal']): ?>
      <details><summary class="btn btn-sm btn-ghost"><?= e(t('results.appeal_btn')) ?> (<?= e(t('results.days_left', ['n' => $e['window']['days_left']])) ?>)</summary>
        <form method="post" action="<?= e(url('/results/' . $e['id'] . '/appeal')) ?>">
          <?= csrf_field() ?>
          <p class="alert alert-info"><?= e(t('results.appeal_warning')) ?></p>
          <label><?= e(t('results.appeal_reason')) ?><textarea name="reason" required minlength="10" maxlength="1000" rows="3"></textarea></label>
          <?php if ($e['remote_appeals']): ?>
            <label><?= e(t('results.method')) ?><select name="method"><option value="onsite"><?= e(t('results.onsite')) ?></option><option value="remote"><?= e(t('results.remote')) ?></option></select></label>
          <?php else: ?><input type="hidden" name="method" value="onsite"><p class="muted"><?= e(t('results.onsite_only')) ?></p><?php endif; ?>
          <button class="btn btn-sm" data-confirm="<?= e(t('common.sure')) ?>"><?= e(t('results.appeal_send')) ?></button>
        </form></details>
    <?php else: ?><span class="muted">—</span><?php endif; ?>
  </td>
</tr>
<?php endforeach; ?></tbody></table></section>
<?php endforeach; ?>
