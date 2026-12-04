<h1><?= e(t('nav.reports')) ?></h1>
<section class="card"><h2><?= e(t('reports.final_grades')) ?></h2>
  <p class="muted"><?= e(t('reports.final_help')) ?></p>
  <form method="get" action="<?= e(url('/reports/grades.xlsx')) ?>" class="row">
    <select name="term"><?php foreach ($terms as $tm): ?><option value="<?= (int) $tm['id'] ?>"><?= e(lname($tm)) ?></option><?php endforeach; ?></select>
    <select name="format"><option value="xlsx">Excel (.xlsx)</option><option value="csv">CSV</option></select>
    <button class="btn"><?= e(t('reports.download')) ?></button>
  </form>
</section>
