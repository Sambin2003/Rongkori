<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
$ageGroups = ['3-5', '6-8', '9-12', 'teens-adults'];
?>

<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="hero-eyebrow">
                <i data-lucide="palette" class="icon-sm"></i>
                <span><?= e(t('hero.badge')) ?></span>
            </div>
            <h1><?= e(t('hero.title')) ?></h1>
            <p class="hero-subtitle"><?= e(t('hero.subtitle')) ?></p>
            <div class="hero-actions">
                <a href="<?= e(url('/shop')) ?>" class="btn btn-primary btn-lg">
                    <span><?= e(t('hero.cta_primary')) ?></span>
                    <i data-lucide="arrow-right" class="icon-sm"></i>
                </a>
                <a href="<?= e(url('/track-order')) ?>" class="btn btn-outline btn-lg">
                    <i data-lucide="package-search" class="icon-sm"></i>
                    <span><?= e(t('hero.cta_track')) ?></span>
                </a>
            </div>
        </div>

        <div class="hero-showcase">
            <div class="hero-card-stack">
                <div class="hero-art-card card-amber">
                    <span class="art-tag">160 GSM</span>
                    <div class="art-illustration">
                        <i data-lucide="book-open" class="hero-art-icon"></i>
                    </div>
                    <p><?= e($lang === 'bn' ? 'প্রিন্টেড কালারিং বই' : 'Printed Coloring Editions') ?></p>
                </div>
                <div class="hero-art-card card-coral">
                    <span class="art-tag"><?= e($lang === 'bn' ? 'সারা বাংলাদেশ' : 'Nationwide') ?></span>
                    <div class="art-illustration">
                        <i data-lucide="sparkles" class="hero-art-icon"></i>
                    </div>
                    <p><?= e($lang === 'bn' ? 'হাতে-আঁকা বাংলা ও ইংরেজি থিম' : 'Original Bilingual Themes') ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!($dbConnected ?? false)): ?>
<section class="section">
    <div class="container">
        <div class="setup-notice-card">
            <i data-lucide="database" class="icon-lg"></i>
            <div>
                <h3><?= e($lang === 'bn' ? 'ডাটাবেস কনফিগারেশন অপেক্ষমাণ' : 'Database Setup Pending') ?></h3>
                <p><?= e(t('errors.db_notice')) ?></p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Categories -->
<section class="section section-soft">
    <div class="container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.categories_title')) ?></h2>
                <p><?= e(t('home.categories_sub')) ?></p>
            </div>
            <a href="<?= e(url('/shop')) ?>" class="section-link">
                <span><?= e(t('home.view_all')) ?></span>
                <i data-lucide="chevron-right" class="icon-sm"></i>
            </a>
        </div>

        <div class="category-grid">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= e(url('/category/' . $cat['slug'])) ?>" class="category-card">
                        <div class="category-icon-wrap">
                            <i data-lucide="swatch-book" class="icon-md"></i>
                        </div>
                        <div class="category-meta">
                            <h3><?= e(localized($cat, 'name')) ?></h3>
                            <p><?= e(localized($cat, 'description')) ?></p>
                            <small class="cat-count-label"><?= e((string) ($cat['product_count'] ?? 0)) ?> <?= e(t('home.books_count')) ?></small>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted-text"><?= e(t('errors.db_notice')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Featured Books -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.featured_title')) ?></h2>
                <p><?= e(t('home.featured_subtitle')) ?></p>
            </div>
            <a href="<?= e(url('/shop')) ?>" class="section-link">
                <span><?= e(t('home.view_all')) ?></span>
                <i data-lucide="chevron-right" class="icon-sm"></i>
            </a>
        </div>

        <div class="product-grid">
            <?php if (!empty($featuredBooks)): ?>
                <?php foreach ($featuredBooks as $book): ?>
                    <?php require BASE_PATH . '/resources/views/partials/book-card.php'; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted-text"><?= e(t('errors.db_notice')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Age-based Collections -->
<section class="section section-soft">
    <div class="container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.age_title')) ?></h2>
                <p><?= e(t('home.age_sub')) ?></p>
            </div>
        </div>
        <div class="age-grid">
            <?php foreach ($ageGroups as $ageKey): ?>
                <a href="<?= e(url('/shop?age=' . urlencode($ageKey))) ?>" class="age-card">
                    <span class="age-badge"><?= e($ageKey === 'teens-adults' ? '13+' : $ageKey) ?></span>
                    <h3><?= e(t('ages.' . $ageKey)) ?></h3>
                    <p><?= e((string) ($ageCounts[$ageKey] ?? 0)) ?> <?= e(t('home.books_count')) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- New Arrivals -->
<?php if (!empty($newArrivals)): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.new_arrivals_title')) ?></h2>
                <p><?= e(t('home.new_arrivals_sub')) ?></p>
            </div>
            <a href="<?= e(url('/shop?sort=newest')) ?>" class="section-link">
                <span><?= e(t('home.view_all')) ?></span>
                <i data-lucide="chevron-right" class="icon-sm"></i>
            </a>
        </div>
        <div class="product-grid">
            <?php foreach ($newArrivals as $book): ?>
                <?php require BASE_PATH . '/resources/views/partials/book-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Promotional Banner -->
<section class="section">
    <div class="container">
        <div class="mid-promo-banner">
            <div>
                <h2><?= e($lang === 'bn' ? setting('promo_banner_bn') : setting('promo_banner_en')) ?></h2>
                <p><?= e($lang === 'bn' ? 'প্রিন্টেড কালারিং বই • ঢাকা ও সারা দেশে দ্রুত হোম ডেলিভারি' : 'Physical printed editions • Fast home delivery across Dhaka & all 64 districts') ?></p>
            </div>
            <a href="<?= e(url('/shop')) ?>" class="btn btn-primary btn-lg"><?= e(t('home.promo_cta')) ?></a>
        </div>
    </div>
</section>

<!-- Popular Books -->
<?php if (!empty($popularBooks)): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.popular_title')) ?></h2>
                <p><?= e(t('home.popular_sub')) ?></p>
            </div>
            <a href="<?= e(url('/shop?sort=popular')) ?>" class="section-link">
                <span><?= e(t('home.view_all')) ?></span>
                <i data-lucide="chevron-right" class="icon-sm"></i>
            </a>
        </div>
        <div class="product-grid">
            <?php foreach ($popularBooks as $book): ?>
                <?php require BASE_PATH . '/resources/views/partials/book-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Why Choose Rongkori -->
<section class="section section-sage">
    <div class="container">
        <h2 class="centered-title"><?= e(t('home.why_title')) ?></h2>
        <div class="promises-grid">
            <div class="promise-card">
                <div class="promise-icon bg-amber"><i data-lucide="layers" class="icon-md"></i></div>
                <h3><?= e(t('home.promise_paper')) ?></h3>
                <p><?= e(t('home.promise_paper_sub')) ?></p>
            </div>
            <div class="promise-card">
                <div class="promise-icon bg-coral"><i data-lucide="heart-handshake" class="icon-md"></i></div>
                <h3><?= e(t('home.promise_bd')) ?></h3>
                <p><?= e(t('home.promise_bd_sub')) ?></p>
            </div>
            <div class="promise-card">
                <div class="promise-icon bg-sage"><i data-lucide="truck" class="icon-md"></i></div>
                <h3><?= e(t('home.promise_cod')) ?></h3>
                <p><?= e(t('home.promise_cod_sub')) ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Customer Reviews -->
<?php if (!empty($reviews)): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.reviews_title')) ?></h2>
                <p><?= e(t('home.reviews_sub')) ?></p>
            </div>
        </div>
        <div class="reviews-grid">
            <?php foreach ($reviews as $review): ?>
                <article class="review-card">
                    <div class="review-stars" aria-label="<?= e((string) $review['rating']) ?> / 5">
                        <?php for ($i = 0; $i < (int) $review['rating']; $i++): ?>
                            <i data-lucide="star" class="star-icon"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="review-quote">“<?= e(localized($review, 'review')) ?>”</p>
                    <div class="review-author">
                        <strong><?= e($review['reviewer_name']) ?></strong>
                        <?php if (!empty($review['reviewer_location'])): ?>
                            <span><?= e($review['reviewer_location']) ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- FAQ Section -->
<section class="section section-soft">
    <div class="container faq-container">
        <div class="section-header">
            <div>
                <h2><?= e(t('home.faq_title')) ?></h2>
                <p><?= e(t('home.faq_sub')) ?></p>
            </div>
            <a href="<?= e(url('/page/faq')) ?>" class="section-link">
                <span><?= e(t('footer.faq')) ?></span>
                <i data-lucide="chevron-right" class="icon-sm"></i>
            </a>
        </div>

        <div class="faq-list">
            <details class="faq-item" open>
                <summary><?= e($lang === 'bn' ? 'আপনাদের বইগুলো কি প্রিন্টেড ফিজিক্যাল বই?' : 'Are RONGKORI books physical printed books?') ?></summary>
                <p><?= e($lang === 'bn' ? 'হ্যাঁ, রংকরি শুধুমাত্র প্রিন্টেড ফিজিক্যাল কালারিং বই বিক্রি করে। আমরা কোনো পিডিএফ বা ডিজিটাল ডাউনলোড বিক্রি করি না।' : 'Yes! We sell only physical printed coloring books delivered across Bangladesh. No PDFs or digital downloads are sold.') ?></p>
            </details>
            <details class="faq-item">
                <summary><?= e($lang === 'bn' ? 'কাগজের মান কেমন এবং মার্কার দিয়ে রঙ করা যাবে কি?' : 'What paper thickness is used and is it safe for markers?') ?></summary>
                <p><?= e($lang === 'bn' ? 'আমাদের অধিকাংশ বই ১৪০–১৬০ জিএসএম মোটা অফসেট কাগজে একপাশে প্রিন্ট করা, যাতে রঙ পেন্সিল, ক্রেয়ন ও মার্কার ব্যবহার করলেও পেছনে দাগ না লাগে।' : 'Most editions use 140–160 GSM thick offset paper printed single-sided to minimize bleed-through from markers and pens.') ?></p>
            </details>
            <details class="faq-item">
                <summary><?= e($lang === 'bn' ? 'ডেলিভারি চার্জ ও সময় কত?' : 'What are the delivery charges and timelines?') ?></summary>
                <p><?= e($lang === 'bn' ? 'ঢাকার ভেতরে ডেলিভারি চার্জ ৬০ টাকা (১-২ দিন) এবং ঢাকার বাইরে ১২০ টাকা (৩-৫ দিন)। ১২০০ টাকার বেশি অর্ডারে ফ্রি ডেলিভারি।' : 'Inside Dhaka delivery is ৳60 (1–2 days) and outside Dhaka is ৳120 (3–5 days). Orders over ৳1,200 ship free.') ?></p>
            </details>
        </div>
    </div>
</section>
