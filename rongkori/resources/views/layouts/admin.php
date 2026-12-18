<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$activeNav = $activeNav ?? 'dashboard';
$flashSuccess = flash('success');
$flashError = flash('error');
$adminName = $adminUser['full_name'] ?? 'Admin';
$roleLabel = $lang === 'bn' ? ($adminUser['role_name_bn'] ?? '') : ($adminUser['role_name_en'] ?? '');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? t('admin.panel_title')) . ' | ' . t('admin.panel_title')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-brand">
            <a href="<?= e(url('/admin')) ?>">
                <strong><?= e(t('admin.panel_title')) ?></strong>
                <small>Color Your Imagination</small>
            </a>
        </div>

        <nav class="admin-nav">
            <a href="<?= e(url('/admin')) ?>" class="admin-nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard" class="icon-sm"></i>
                <span><?= e(t('admin.dashboard')) ?></span>
            </a>
            <a href="<?= e(url('/admin/orders')) ?>" class="admin-nav-link <?= $activeNav === 'orders' ? 'active' : '' ?>">
                <i data-lucide="shopping-cart" class="icon-sm"></i>
                <span><?= e(t('admin.orders')) ?></span>
            </a>
            <a href="<?= e(url('/admin/fulfillment')) ?>" class="admin-nav-link <?= $activeNav === 'fulfillment' ? 'active' : '' ?>">
                <i data-lucide="printer" class="icon-sm"></i>
                <span><?= e(t('admin.fulfillment')) ?></span>
            </a>
            <a href="<?= e(url('/admin/printing-partners')) ?>" class="admin-nav-link <?= $activeNav === 'partners' ? 'active' : '' ?>">
                <i data-lucide="factory" class="icon-sm"></i>
                <span><?= e(t('admin.printing_partners')) ?></span>
            </a>
            <a href="<?= e(url('/admin/couriers')) ?>" class="admin-nav-link <?= $activeNav === 'couriers' ? 'active' : '' ?>">
                <i data-lucide="truck" class="icon-sm"></i>
                <span><?= e(t('admin.couriers')) ?></span>
            </a>
            <a href="<?= e(url('/admin/payments')) ?>" class="admin-nav-link <?= $activeNav === 'payments' ? 'active' : '' ?>">
                <i data-lucide="credit-card" class="icon-sm"></i>
                <span><?= e(t('admin.payments')) ?></span>
            </a>
            <a href="<?= e(url('/admin/products')) ?>" class="admin-nav-link <?= $activeNav === 'products' ? 'active' : '' ?>">
                <i data-lucide="book-open" class="icon-sm"></i>
                <span><?= e(t('admin.products')) ?></span>
            </a>
            <a href="<?= e(url('/admin/categories')) ?>" class="admin-nav-link <?= $activeNav === 'categories' ? 'active' : '' ?>">
                <i data-lucide="folder-tree" class="icon-sm"></i>
                <span><?= e(t('admin.categories')) ?></span>
            </a>
            <a href="<?= e(url('/admin/inventory')) ?>" class="admin-nav-link <?= $activeNav === 'inventory' ? 'active' : '' ?>">
                <i data-lucide="boxes" class="icon-sm"></i>
                <span><?= e(t('admin.inventory')) ?></span>
            </a>
            <a href="<?= e(url('/admin/customers')) ?>" class="admin-nav-link <?= $activeNav === 'customers' ? 'active' : '' ?>">
                <i data-lucide="users" class="icon-sm"></i>
                <span><?= e(t('admin.customers')) ?></span>
            </a>
            <a href="<?= e(url('/admin/coupons')) ?>" class="admin-nav-link <?= $activeNav === 'coupons' ? 'active' : '' ?>">
                <i data-lucide="ticket-percent" class="icon-sm"></i>
                <span><?= e(t('admin.coupons')) ?></span>
            </a>
            <a href="<?= e(url('/admin/pages')) ?>" class="admin-nav-link <?= $activeNav === 'pages' ? 'active' : '' ?>">
                <i data-lucide="file-text" class="icon-sm"></i>
                <span><?= e(t('admin.pages')) ?></span>
            </a>
            <a href="<?= e(url('/admin/settings')) ?>" class="admin-nav-link <?= $activeNav === 'settings' ? 'active' : '' ?>">
                <i data-lucide="settings" class="icon-sm"></i>
                <span><?= e(t('admin.settings')) ?></span>
            </a>
            <?php if (\App\Services\AdminAuthService::can('manage_all')): ?>
                <a href="<?= e(url('/admin/backups')) ?>" class="admin-nav-link <?= $activeNav === 'backups' ? 'active' : '' ?>">
                    <i data-lucide="database-backup" class="icon-sm"></i>
                    <span><?= e(t('admin.backups')) ?></span>
                </a>
            <?php endif; ?>
            <a href="<?= e(url('/admin/password')) ?>" class="admin-nav-link <?= $activeNav === 'password' ? 'active' : '' ?>">
                <i data-lucide="key-round" class="icon-sm"></i>
                <span><?= e(t('admin.change_password')) ?></span>
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <a href="<?= e(url('/')) ?>" target="_blank" class="admin-nav-link">
                <i data-lucide="external-link" class="icon-sm"></i>
                <span><?= e(t('admin.view_store')) ?></span>
            </a>
            <form action="<?= e(url('/admin/logout')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="admin-logout-btn">
                    <i data-lucide="log-out" class="icon-sm"></i>
                    <span><?= e(t('admin.logout')) ?></span>
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-main-wrap">
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="admin-mobile-toggle" id="adminSidebarToggle" aria-label="Menu">
                    <i data-lucide="menu" class="icon-md"></i>
                </button>
                <h1 class="topbar-title"><?= e($pageTitle ?? t('admin.dashboard')) ?></h1>
            </div>

            <div class="topbar-right">
                <div class="lang-switcher">
                    <a href="<?= e(url('/lang/bn')) ?>" class="lang-btn <?= $lang === 'bn' ? 'active' : '' ?>">বাংলা</a>
                    <a href="<?= e(url('/lang/en')) ?>" class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>">EN</a>
                </div>
                <div class="admin-user-chip">
                    <strong><?= e($adminName) ?></strong>
                    <span><?= e($roleLabel) ?></span>
                </div>
            </div>
        </header>

        <main class="admin-content">
            <?php if (!empty($flashSuccess)): ?>
                <div class="alert alert-success"><span><?= e($flashSuccess) ?></span></div>
            <?php endif; ?>
            <?php if (!empty($flashError)): ?>
                <div class="alert alert-error"><span><?= e($flashError) ?></span></div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
    const toggle = document.getElementById('adminSidebarToggle');
    const sidebar = document.getElementById('adminSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    }
});
</script>
</body>
</html>
