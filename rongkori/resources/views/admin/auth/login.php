<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$flashSuccess = flash('success');
$flashError = flash('error');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('admin.login_title') . ' | ' . t('admin.panel_title')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="auth-header">
        <div class="lang-switcher">
            <a href="<?= e(url('/lang/bn')) ?>" class="lang-btn <?= $lang === 'bn' ? 'active' : '' ?>">বাংলা</a>
            <a href="<?= e(url('/lang/en')) ?>" class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        </div>
        <h1><?= e(t('admin.login_title')) ?></h1>
        <p><?= e(t('admin.login_sub')) ?></p>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success"><span><?= e($flashSuccess) ?></span></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-error"><span><?= e($flashError) ?></span></div>
    <?php endif; ?>

    <form action="<?= e(url('/admin/login')) ?>" method="post" class="auth-form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="loginEmail"><?= e(t('admin.email')) ?></label>
            <input type="email" id="loginEmail" name="email" required autocomplete="username">
        </div>
        <div class="form-group">
            <label for="loginPass"><?= e(t('admin.password')) ?></label>
            <input type="password" id="loginPass" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-full"><?= e(t('admin.login_btn')) ?></button>
    </form>

    <div class="auth-footer-link">
        <a href="<?= e(url('/')) ?>">&larr; <?= e(t('admin.view_store')) ?></a>
    </div>
</div>
</body>
</html>
