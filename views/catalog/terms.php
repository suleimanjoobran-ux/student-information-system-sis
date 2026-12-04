<?php require __DIR__ . '/_tabs.php'; ?>
<h1><?= e(t('catalog.terms')) ?></h1>
<section class="card"><h2><?= e(t('catalog.add_term')) ?></h2>
<form method="post" action="<?= e(url('/catalog/terms/save')) ?>">
  <?= csrf_field() ?>
  <div class="row"><label><?= e(t('catalog.term_code')) ?><input name="code" required dir="ltr" placeholder="2026-2027-F" pattern="[0-9]{4}-[0-9]{4}-[FS]"></label>
  <label><?= e(t('catalog.term_kind')) ?><select name="kind"><option value="fall"><?= e(t('catalog.fall')) ?></option><option value="spring"><?= e(t('catalog.spring')) ?></option></select></label>
  <label><?= e(t('catalog.appeal_days')) ?><input type="number" name="appeal_days" min="1" max="60" value="7" required></label></div>
  <label><?= e(t('catalog.name_ar')) ?><input name="name_ar" required placeholder="خريف 2026-2027"></label>
  <label><?= e(t('catalog.name_en')) ?><input name="name_en" required dir="ltr" placeholder="Fall 2026-2027"></label>
  <label class="check"><input type="checkbox" name="remote_appeals" value="1"> <?= e(t('catalog.remote_appeals')) ?></label>
  <button class="btn"><?= e(t('common.add')) ?></button>
</form></section>
<section class="card"><table class="table"><thead><tr><th><?= e(t('catalog.term_code')) ?></th><th><?= e(t('catalog.course')) ?></th><th><?= e(t('catalog.appeal_days')) ?></th><th><?= e(t('catalog.is_active')) ?></th><th><?= e(t('catalog.reg_open')) ?></th><th><?= e(t('catalog.remote_appeals')) ?></th></tr></thead><tbody>
<?php foreach ($terms as $tm): ?><tr>
  <td dir="ltr" data-l="<?= e(t('catalog.term_code')) ?>"><?= e($tm['code']) ?></td><td data-l="<?= e(t('catalog.course')) ?>"><?= e(lname($tm)) ?></td><td data-l="<?= e(t('catalog.appeal_days')) ?>"><?= (int) $tm['appeal_days'] ?></td>
  <?php foreach (['is_active', 'registration_open', 'remote_appeals'] as $f): ?>
  <td data-l="<?= e(t('catalog.' . ($f === 'registration_open' ? 'reg_open' : $f))) ?>"><form method="post" action="<?= e(url('/catalog/terms/' . $tm['id'] . '/toggle')) ?>"><?= csrf_field() ?><input type="hidden" name="field" value="<?= e($f) ?>"><button class="btn btn-sm <?= $tm[$f] ? '' : 'btn-ghost' ?>"><?= e(t($tm[$f] ? 'common.yes' : 'common.no')) ?></button></form></td>
  <?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></section>
