<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$flashError = flash('error');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('admin.setup_title') . ' | ' . t('admin.panel_title')) ?></title>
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
        <h1><?= e(t('admin.setup_title')) ?></h1>
        <p><?= e(t('admin.setup_sub')) ?></p>
    </div>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-error"><span><?= e($flashError) ?></span></div>
    <?php endif; ?>

    <form action="<?= e(url('/admin/setup')) ?>" method="post" class="auth-form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="setupName"><?= e(t('admin.full_name')) ?></label>
            <input type="text" id="setupName" name="full_name" required maxlength="120">
        </div>
        <div class="form-group">
            <label for="setupEmail"><?= e(t('admin.email')) ?></label>
            <input type="email" id="setupEmail" name="email" required maxlength="150">
        </div>
        <div class="form-group">
            <label for="setupPass"><?= e(t('admin.new_password')) ?></label>
            <input type="password" id="setupPass" name="password" required minlength="8">
        </div>
        <div class="form-group">
            <label for="setupConfirm"><?= e(t('admin.confirm_password')) ?></label>
            <input type="password" id="setupConfirm" name="confirm_password" required minlength="8">
        </div>
        <button type="submit" class="btn btn-primary btn-full"><?= e(t('admin.create_admin_btn')) ?></button>
    </form>
</div>
</body>
</html>
