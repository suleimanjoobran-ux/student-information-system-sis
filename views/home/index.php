<?php $u = current_user(); ?>
<h1><?= e(t('home.welcome', ['name' => $u['full_name']])) ?></h1>
<?php if ($steps): ?>
  <ol class="steps">
    <?php foreach ($steps as $s): ?>
      <li class="step step-<?= e($s['state']) ?>">
        <a href="<?= e(url($s['href'])) ?>">
          <strong><?= e(t($s['key'])) ?></strong>
          <span class="muted"><?= e(t('state.' . $s['state'])) ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>
<?php if ($cards): ?>
  <div class="grid cards">
    <?php foreach ($cards as [$key, $n, $href]): ?>
      <a class="stat" href="<?= e(url($href)) ?>"><span class="num"><?= (int) $n ?></span><span><?= e(t($key)) ?></span></a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
