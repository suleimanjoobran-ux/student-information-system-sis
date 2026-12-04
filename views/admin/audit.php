<h1><?= e(t('nav.audit')) ?></h1>
<p><a class="btn btn-sm" href="<?= e(url('/audit?verify=1')) ?>"><?= e(t('audit.verify')) ?></a></p>
<?php if ($verify): ?>
  <div class="alert alert-<?= $verify['ok'] ? 'success' : 'error' ?>"><?= e($verify['ok'] ? t('audit.chain_ok', ['n' => $verify['checked']]) : t('audit.chain_broken', ['id' => $verify['broken_at']])) ?></div>
<?php endif; ?>
<section class="card"><table class="table"><thead><tr><th>#</th><th><?= e(t('review.date')) ?></th><th><?= e(t('audit.user')) ?></th><th><?= e(t('audit.action')) ?></th><th><?= e(t('audit.entity')) ?></th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td data-l="#"><?= (int) $r['id'] ?></td><td dir="ltr" data-l="<?= e(t('review.date')) ?>"><?= e(fmt_dt($r['created_at'])) ?></td><td data-l="<?= e(t('audit.user')) ?>"><?= e($r['username'] ?? '—') ?> <small class="muted"><?= $r['role'] ? e(role_label($r['role'])) : '' ?></small></td><td dir="ltr" data-l="<?= e(t('audit.action')) ?>"><?= e($r['action']) ?></td><td dir="ltr" data-l="<?= e(t('audit.entity')) ?>"><?= e($r['entity'] . ($r['entity_id'] ? ' #' . $r['entity_id'] : '')) ?></td><td dir="ltr" data-l="IP"><?= e($r['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></section>
