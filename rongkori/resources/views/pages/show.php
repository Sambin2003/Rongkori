<?php
declare(strict_types=1);
?>

<section class="page-banner">
    <div class="container">
        <h1><?= e(localized($page, 'title')) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <article class="cms-prose">
            <?= localized($page, 'content') ?>
        </article>
    </div>
</section>
