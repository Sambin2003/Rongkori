<?php
declare(strict_types=1);
?>
<section class="section error-section">
    <div class="container error-box">
        <span class="error-code">404</span>
        <h1><?= e(t('errors.404_heading')) ?></h1>
        <p><?= e(t('errors.404_text')) ?></p>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= e(t('errors.back_home')) ?></a>
    </div>
</section>
