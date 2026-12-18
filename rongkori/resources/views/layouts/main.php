<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$brandName = $lang === 'bn'
    ? setting('brand_name_bn', 'রংকরি')
    : setting('brand_name_en', 'RONGKORI');
$tagline = $lang === 'bn'
    ? setting('tagline_bn', 'রঙে রাঙাও তোমার কল্পনা')
    : setting('tagline_en', 'Color Your Imagination');
$fullTitle = !empty($pageTitle) ? $pageTitle . ' | ' . $brandName : $brandName . ' — ' . $tagline;
$metaDesc = $metaDescription ?? ($lang === 'bn'
    ? setting('footer_about_bn')
    : setting('footer_about_en'));
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$reqUri = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
$canonicalUrl = $canonicalUrl ?? ($scheme . '://' . $host . $reqUri);
$ogImage = $ogImage ?? '';
$structuredData = $structuredData ?? null;
$promoActive = setting('promo_banner_active', '1') === '1';
$promoText = $lang === 'bn' ? setting('promo_banner_bn') : setting('promo_banner_en');
$cartCount = (int) ($cartCount ?? 0);
$flashSuccess = flash('success');
$flashError = flash('error');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <?php if ($ogImage !== ''): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#FFFBF5">
    <?php $faviconPath = setting('site_favicon', ''); ?>
    <?php if ($faviconPath !== ''): ?>
        <link rel="icon" href="<?= e(url($faviconPath)) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <?php if (is_array($structuredData) && $structuredData !== []): ?>
        <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endif; ?>
</head>
<body>
<?php if ($promoActive && $promoText !== ''): ?>
    <div class="promo-bar">
        <div class="container promo-bar-inner">
            <i data-lucide="sparkles" class="icon-sm"></i>
            <span><?= e($promoText) ?></span>
        </div>
    </div>
<?php endif; ?>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('/')) ?>" class="brand-logo" aria-label="<?= e($brandName) ?>">
            <span class="brand-mark" aria-hidden="true">
                <?php $logoPath = setting('site_logo', ''); ?>
                <?php if ($logoPath !== ''): ?>
                    <img src="<?= e(url($logoPath)) ?>" alt="<?= e($brandName) ?>" class="brand-logo-img">
                <?php else: ?>
                    <svg viewBox="0 0 36 36" width="36" height="36" fill="none">
                        <rect x="2" y="2" width="32" height="32" rx="10" fill="#F5C95D"/>
                        <path d="M11 24.5V11.5C11 10.67 11.67 10 12.5 10H20.5C22.98 10 25 12.02 25 14.5C25 16.98 22.98 19 20.5 19H11" stroke="#242424" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M18.5 19L24.5 25.5" stroke="#E89B8A" stroke-width="2.8" stroke-linecap="round"/>
                        <circle cx="25.5" cy="11.5" r="2.5" fill="#A9B9A1"/>
                    </svg>
                <?php endif; ?>
            </span>
            <span class="brand-text">
                <strong><?= e($brandName) ?></strong>
                <small><?= e($tagline) ?></small>
            </span>
        </a>

        <nav class="main-nav" id="mainNav" aria-label="Main Navigation">
            <a href="<?= e(url('/')) ?>" class="nav-link"><?= e(t('nav.home')) ?></a>
            <a href="<?= e(url('/shop')) ?>" class="nav-link"><?= e(t('nav.shop')) ?></a>
            <a href="<?= e(url('/track-order')) ?>" class="nav-link"><?= e(t('nav.track_order')) ?></a>
            <a href="<?= e(url('/page/about-us')) ?>" class="nav-link"><?= e(t('nav.about')) ?></a>
            <a href="<?= e(url('/page/contact-us')) ?>" class="nav-link"><?= e(t('nav.contact')) ?></a>
        </nav>

        <div class="header-actions">
            <form action="<?= e(url('/shop')) ?>" method="get" class="header-search" role="search">
                <input
                    type="search"
                    name="q"
                    value="<?= e($_GET['q'] ?? '') ?>"
                    placeholder="<?= e(t('nav.search_placeholder')) ?>"
                    aria-label="<?= e(t('nav.search_placeholder')) ?>"
                >
                <button type="submit" aria-label="<?= e(t('nav.search_btn')) ?>">
                    <i data-lucide="search" class="icon-sm"></i>
                </button>
            </form>

            <div class="lang-switcher" role="group" aria-label="Language switcher">
                <a href="<?= e(url('/lang/bn')) ?>" class="lang-btn <?= $lang === 'bn' ? 'active' : '' ?>">বাংলা</a>
                <a href="<?= e(url('/lang/en')) ?>" class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>">EN</a>
            </div>

            <a href="<?= e(url('/cart')) ?>" class="cart-btn" aria-label="<?= e(t('nav.cart')) ?>">
                <i data-lucide="shopping-bag" class="icon-md"></i>
                <span class="cart-label"><?= e(t('nav.cart')) ?></span>
                <span class="cart-badge"><?= e((string) $cartCount) ?></span>
            </a>

            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileDrawer" aria-label="<?= e(t('nav.menu')) ?>">
                <i data-lucide="menu" class="icon-md"></i>
            </button>
        </div>
    </div>

    <div class="mobile-drawer" id="mobileDrawer" hidden>
        <div class="container mobile-drawer-inner">
            <form action="<?= e(url('/shop')) ?>" method="get" class="mobile-search" role="search">
                <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="<?= e(t('nav.search_placeholder')) ?>">
                <button type="submit"><i data-lucide="search" class="icon-sm"></i></button>
            </form>
            <nav class="mobile-nav-links">
                <a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
                <a href="<?= e(url('/shop')) ?>"><?= e(t('nav.shop')) ?></a>
                <a href="<?= e(url('/track-order')) ?>"><?= e(t('nav.track_order')) ?></a>
                <a href="<?= e(url('/page/about-us')) ?>"><?= e(t('nav.about')) ?></a>
                <a href="<?= e(url('/page/contact-us')) ?>"><?= e(t('nav.contact')) ?></a>
            </nav>
        </div>
    </div>
</header>

<main class="site-main">
    <?php if (!empty($flashSuccess)): ?>
        <div class="container mt-md">
            <div class="alert alert-success" role="status">
                <span><?= e($flashSuccess) ?></span>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="container mt-md">
            <div class="alert alert-error" role="alert">
                <span><?= e($flashError) ?></span>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <h3><?= e($brandName) ?></h3>
            <p class="footer-tagline"><?= e($tagline) ?></p>
            <p class="footer-desc"><?= e($lang === 'bn' ? setting('footer_about_bn') : setting('footer_about_en')) ?></p>
            <p class="footer-physical-badge">
                <i data-lucide="book-open-check" class="icon-sm"></i>
                <span><?= e(t('footer.physical_only')) ?></span>
            </p>
        </div>

        <div class="footer-col">
            <h4><?= e(t('footer.quick_links')) ?></h4>
            <ul>
                <li><a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></li>
                <li><a href="<?= e(url('/shop')) ?>"><?= e(t('nav.shop')) ?></a></li>
                <li><a href="<?= e(url('/track-order')) ?>"><?= e(t('nav.track_order')) ?></a></li>
                <li><a href="<?= e(url('/page/about-us')) ?>"><?= e(t('footer.about_us')) ?></a></li>
                <li><a href="<?= e(url('/page/contact-us')) ?>"><?= e(t('footer.contact_us')) ?></a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4><?= e(t('footer.policies')) ?></h4>
            <ul>
                <li><a href="<?= e(url('/page/faq')) ?>"><?= e(t('footer.faq')) ?></a></li>
                <li><a href="<?= e(url('/page/shipping-policy')) ?>"><?= e(t('footer.shipping')) ?></a></li>
                <li><a href="<?= e(url('/page/return-refund-policy')) ?>"><?= e(t('footer.returns')) ?></a></li>
                <li><a href="<?= e(url('/page/privacy-policy')) ?>"><?= e(t('footer.privacy')) ?></a></li>
                <li><a href="<?= e(url('/page/terms-and-conditions')) ?>"><?= e(t('footer.terms')) ?></a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4><?= e(t('footer.contact_us')) ?></h4>
            <ul class="contact-list">
                <li><i data-lucide="phone" class="icon-sm"></i> <span><?= e(setting('contact_phone')) ?></span></li>
                <li><i data-lucide="mail" class="icon-sm"></i> <span><?= e(setting('contact_email')) ?></span></li>
                <li><i data-lucide="map-pin" class="icon-sm"></i> <span><?= e($lang === 'bn' ? setting('business_address_bn') : setting('business_address_en')) ?></span></li>
            </ul>
            <p class="footer-payment-note"><?= e(t('footer.payment_note')) ?></p>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> <?= e($brandName) ?>. <?= e(t('footer.rights')) ?></span>
            <span>BDT (৳) • Bangladesh</span>
        </div>
    </div>
</footer>

<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
