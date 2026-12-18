<?php
declare(strict_types=1);

/**
 * Reusable Physical Coloring Book Card Partial
 * Expected variable: array $book
 */
$hasDiscount = !empty($book['discounted_price']) && (float) $book['discounted_price'] < (float) $book['regular_price'];
$activePrice = $hasDiscount ? (float) $book['discounted_price'] : (float) $book['regular_price'];
$isPod = ($book['fulfillment_type'] ?? 'own_stock') === 'pod';
$stockQty = max(0, (int) ($book['stock_quantity'] ?? 0) - (int) ($book['reserved_quantity'] ?? 0));
$canBuy = $isPod || $stockQty > 0;
$discountPct = $hasDiscount && (float) $book['regular_price'] > 0
    ? (int) round((1 - ($activePrice / (float) $book['regular_price'])) * 100)
    : 0;
?>
<article class="book-card">
    <a href="<?= e(url('/product/' . $book['slug'])) ?>" class="book-cover">
        <?php if (!empty($book['cover_image'])): ?>
            <div class="book-cover-media">
                <img src="<?= e(url($book['cover_image'])) ?>" alt="<?= e(localized($book, 'title')) ?>" loading="lazy">
                <span class="book-age-tag"><?= e(t('home.age')) ?> <?= e($book['age_group']) ?></span>
                <?php if ($discountPct > 0): ?>
                    <span class="book-discount-tag">-<?= e((string) $discountPct) ?>%</span>
                <?php endif; ?>
                <span class="book-pages-tag"><?= e((string) $book['page_count']) ?> <?= e(t('home.pages')) ?></span>
            </div>
        <?php else: ?>
            <div class="book-cover-placeholder">
                <span class="book-age-tag"><?= e(t('home.age')) ?> <?= e($book['age_group']) ?></span>
                <?php if ($discountPct > 0): ?>
                    <span class="book-discount-tag">-<?= e((string) $discountPct) ?>%</span>
                <?php endif; ?>
                <i data-lucide="book-heart" class="cover-icon"></i>
                <span class="book-pages-tag"><?= e((string) $book['page_count']) ?> <?= e(t('home.pages')) ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="book-body">
        <div class="book-status-row">
            <?php if ($isPod): ?>
                <span class="status-tag status-pod"><?= e(t('home.pod_badge')) ?></span>
            <?php elseif ($stockQty > 0): ?>
                <span class="status-tag status-stock"><?= e(t('home.in_stock')) ?></span>
            <?php else: ?>
                <span class="status-tag status-out"><?= e(t('home.out_of_stock')) ?></span>
            <?php endif; ?>
        </div>

        <h3 class="book-title">
            <a href="<?= e(url('/product/' . $book['slug'])) ?>">
                <?= e(localized($book, 'title')) ?>
            </a>
        </h3>

        <p class="book-excerpt"><?= e(localized($book, 'short_desc')) ?></p>

        <div class="book-footer">
            <div class="book-price">
                <strong class="price-now"><?= e(money($activePrice)) ?></strong>
                <?php if ($hasDiscount): ?>
                    <del class="price-old"><?= e(money($book['regular_price'])) ?></del>
                <?php endif; ?>
            </div>

            <?php if ($canBuy): ?>
                <form action="<?= e(url('/cart/add')) ?>" method="post" class="inline-cart-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= e((string) $book['id']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="redirect_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/shop') ?>">
                    <button type="submit" class="btn btn-primary btn-sm" title="<?= e(t('home.add_to_cart')) ?>">
                        <i data-lucide="shopping-bag" class="icon-sm"></i>
                        <span><?= e(t('home.add_to_cart')) ?></span>
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('/product/' . $book['slug'])) ?>" class="btn btn-secondary btn-sm">
                    <?= e(t('home.view_details')) ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>
