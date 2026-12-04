<?php
$st = $r['student'];
$cats = ['stage' => 'reg.cat_stage', 'carryover' => 'reg.cat_carryover', 'term' => 'reg.cat_term'];
$by = ['stage' => [], 'carryover' => [], 'term' => []];
foreach ($r['lines'] as $l) { $by[$l['category']][] = $l; }
?>
<div class="no-print row"><button class="btn" data-print="1"><?= e(t('reg.print')) ?></button> <button type="button" class="btn btn-ghost" data-back="1"><?= e(t('common.back')) ?></button></div>
<article class="paper">
  <header class="paper-head">
    <div><strong><?= e(college_name()) ?></strong></div>
    <h1><?= e(t('reg.form_title')) ?></h1>
    <div dir="ltr"><?= e(fmt_date(now())) ?></div>
  </header>
  <table class="kv"><tr><th><?= e(t('students.full_name')) ?></th><td><?= e($st['full_name']) ?></td><th><?= e(t('students.university_no')) ?></th><td dir="ltr"><?= e($st['university_no']) ?></td></tr>
  <tr><th><?= e(t('students.department')) ?></th><td><?= e(lname($st, 'dept')) ?></td><th><?= e(t('reg.term')) ?></th><td><?= e(lname($r, 'term')) ?></td></tr></table>
  <?php foreach ($cats as $cat => $label): if (!$by[$cat]) continue; ?>
    <table class="table paper-table"><caption><?= e(t($label)) ?></caption>
      <thead><tr><th><?= e(t('catalog.code')) ?></th><th><?= e(t('catalog.course')) ?></th><th><?= e(t('catalog.units')) ?></th><th><?= e(t('reg.attempt')) ?></th></tr></thead><tbody>
      <?php foreach ($by[$cat] as $l): ?><tr><td dir="ltr"><?= e($l['code']) ?></td><td><?= e(lname($l)) ?></td><td><?= (int) $l['units'] ?></td><td><?= e(t($l['attempt_no'] == 1 ? 'reg.first_time' : 'reg.repeat')) ?></td></tr><?php endforeach; ?>
      </tbody></table>
  <?php endforeach; ?>
  <p><strong><?= e(t('reg.total_units')) ?>: <?= (int) $r['total_units'] ?></strong></p>
  <div class="sigs">
    <?php foreach ([
        ['reg.sig_student', $st['full_name'], $r['student_signed_at']],
        ['reg.sig_advisor', $r['advisor_name'], $r['advisor_at']],
        ['reg.sig_head', $r['head_name'], $r['head_at']],
        ['reg.sig_registrar', $r['registrar_name'], $r['registrar_at']],
    ] as [$k, $name, $when]): ?>
      <div class="sig"><span><?= e(t($k)) ?></span><strong><?= $when ? e($name) : '________' ?></strong><small dir="ltr"><?= e(t('review.date')) ?>: <?= $when ? e(fmt_date($when)) : '________' ?></small></div>
    <?php endforeach; ?>
  </div>
</article>
