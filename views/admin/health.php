<h1><?= e(t('nav.health')) ?></h1>
<section class="card"><ul class="plain">
<?php foreach ($checks as [$label, $ok]): ?><li><span class="badge <?= $ok ? 'b-approved' : 'b-rejected' ?>"><?= $ok ? '✓' : '✗' ?></span> <span dir="ltr"><?= e($label) ?></span></li><?php endforeach; ?>
<li><span class="badge <?= $chain['ok'] ? 'b-approved' : 'b-rejected' ?>"><?= $chain['ok'] ? '✓' : '✗' ?></span> <?= e(t('audit.verify')) ?>: <?= e($chain['ok'] ? t('audit.chain_ok', ['n' => $chain['checked']]) : t('audit.chain_broken', ['id' => $chain['broken_at']])) ?></li>
</ul></section>
