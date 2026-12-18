<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$items = $catalog['items'] ?? [];
$total = (int) ($catalog['total'] ?? 0);
$page = (int) ($catalog['page'] ?? 1);
$totalPages = (int) ($catalog['total_pages'] ?? 1);
$formAction = !empty($activeCategory) ? url('/category/' . $activeCategory['slug']) : url('/shop');
$ageOptions = ['3-5', '6-8', '9-12', 'teens-adults'];

$buildPageUrl = static function (int $targetPage) use ($formAction, $filters, $activeCategory): string {
    $query = [
        'q'         => $filters['q'] ?? '',
        'age'       => $filters['age_group'] ?? '',
        'min_price' => $filters['min_price'] ?? '',
        'max_price' => $filters['max_price'] ?? '',
        'sort'      => $filters['sort'] ?? 'newest',
        'page'      => $targetPage,
    ];
    if ($activeCategory === null && !empty($filters['category_slug'])) {
        $query['category'] = $filters['category_slug'];
    }
    $query = array_filter($query, static fn($v) => $v !== '' && $v !== null);
    return $formAction . '?' . http_build_query($query);
};
?>

<section class="page-banner">
    <div class="container">
        <h1><?= e($activeCategory ? localized($activeCategory, 'name') : t('shop.title')) ?></h1>
        <p><?= e($activeCategory ? localized($activeCategory, 'description') : t('shop.subtitle')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container shop-layout">
        <aside class="shop-sidebar">
            <form action="<?= e($formAction) ?>" method="get" class="filter-card">
                <div class="filter-header">
                    <h2><i data-lucide="sliders-horizontal" class="icon-sm"></i> <?= e(t('shop.filters')) ?></h2>
                    <a href="<?= e(url('/shop')) ?>" class="filter-reset"><?= e(t('shop.reset_filters')) ?></a>
                </div>

                <div class="form-group">
                    <label for="filterQ"><?= e(t('shop.search')) ?></label>
                    <input type="search" id="filterQ" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e(t('nav.search_placeholder')) ?>">
                </div>

                <?php if ($activeCategory === null): ?>
                    <div class="form-group">
                        <label for="filterCat"><?= e(t('shop.category')) ?></label>
                        <select id="filterCat" name="category">
                            <option value=""><?= e(t('shop.all_categories')) ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat['slug']) ?>" <?= ($filters['category_slug'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                                    <?= e(localized($cat, 'name')) ?> (<?= e((string) $cat['product_count']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="filterAge"><?= e(t('shop.age_group')) ?></label>
                    <select id="filterAge" name="age">
                        <option value=""><?= e(t('shop.all_ages')) ?></option>
                        <?php foreach ($ageOptions as $ageKey): ?>
                            <option value="<?= e($ageKey) ?>" <?= ($filters['age_group'] ?? '') === $ageKey ? 'selected' : '' ?>>
                                <?= e(t('ages.' . $ageKey)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><?= e(t('shop.price_range')) ?></label>
                    <div class="price-inputs">
                        <input type="number" name="min_price" min="0" step="10" value="<?= e($filters['min_price'] ?? '') ?>" placeholder="<?= e(t('shop.min_price')) ?>">
                        <span>—</span>
                        <input type="number" name="max_price" min="0" step="10" value="<?= e($filters['max_price'] ?? '') ?>" placeholder="<?= e(t('shop.max_price')) ?>">
                    </div>
                </div>

                <input type="hidden" name="sort" value="<?= e($filters['sort'] ?? 'newest') ?>">
                <button type="submit" class="btn btn-primary btn-full"><?= e(t('shop.apply_filters')) ?></button>
            </form>
        </aside>

        <div class="shop-main">
            <div class="shop-toolbar">
                <p class="shop-count"><?= e(t('shop.showing_count', ['total' => $total])) ?></p>
                <form action="<?= e($formAction) ?>" method="get" class="sort-form">
                    <?php if (!empty($filters['q'])): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
                    <?php if ($activeCategory === null && !empty($filters['category_slug'])): ?><input type="hidden" name="category" value="<?= e($filters['category_slug']) ?>"><?php endif; ?>
                    <?php if (!empty($filters['age_group'])): ?><input type="hidden" name="age" value="<?= e($filters['age_group']) ?>"><?php endif; ?>
                    <?php if ($filters['min_price'] !== ''): ?><input type="hidden" name="min_price" value="<?= e($filters['min_price']) ?>"><?php endif; ?>
                    <?php if ($filters['max_price'] !== ''): ?><input type="hidden" name="max_price" value="<?= e($filters['max_price']) ?>"><?php endif; ?>

                    <label for="sortSelect"><?= e(t('shop.sort_by')) ?>:</label>
                    <select id="sortSelect" name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>><?= e(t('shop.sort_newest')) ?></option>
                        <option value="popular" <?= ($filters['sort'] ?? '') === 'popular' ? 'selected' : '' ?>><?= e(t('shop.sort_popular')) ?></option>
                        <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>><?= e(t('shop.sort_price_asc')) ?></option>
                        <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>><?= e(t('shop.sort_price_desc')) ?></option>
                    </select>
                </form>
            </div>

            <?php if (!empty($items)): ?>
                <div class="product-grid">
                    <?php foreach ($items as $book): ?>
                        <?php require BASE_PATH . '/resources/views/partials/book-card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= e($buildPageUrl($page - 1)) ?>" class="page-link">&laquo; <?= e(t('shop.prev')) ?></a>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="<?= e($buildPageUrl($p)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= e((string) $p) ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e($buildPageUrl($page + 1)) ?>" class="page-link"><?= e(t('shop.next')) ?> &raquo;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state-card">
                    <i data-lucide="search-x" class="icon-lg"></i>
                    <p><?= e(t('shop.no_results')) ?></p>
                    <a href="<?= e(url('/shop')) ?>" class="btn btn-secondary"><?= e(t('shop.reset_filters')) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
