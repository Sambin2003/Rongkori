<?php
declare(strict_types=1);

$lang = $currentLang ?? current_lang();
$hasDiscount = !empty($product['discounted_price']) && (float) $product['discounted_price'] < (float) $product['regular_price'];
$isPod = ($product['fulfillment_type'] ?? 'own_stock') === 'pod';
$canBuy = $isPod || $availableStock > 0;
$discountPct = $hasDiscount && (float) $product['regular_price'] > 0
    ? (int) round((1 - ($effectivePrice / (float) $product['regular_price'])) * 100)
    : 0;
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
            <span>/</span>
            <a href="<?= e(url('/category/' . $product['category_slug'])) ?>"><?= e(localized($product, 'category_name')) ?></a>
            <span>/</span>
            <span><?= e(localized($product, 'title')) ?></span>
        </nav>

        <div class="product-detail-grid">
            <div class="product-gallery">
                <div class="main-image-frame" id="mainProductFrame">
                    <?php if (!empty($product['cover_image'])): ?>
                        <img src="<?= e(url($product['cover_image'])) ?>" alt="<?= e(localized($product, 'title')) ?>" id="mainProductImg">
                    <?php else: ?>
                        <div class="detail-cover-placeholder">
                            <i data-lucide="book-open-check" class="detail-placeholder-icon"></i>
                            <span><?= e(localized($product, 'title')) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($gallery)): ?>
                    <div class="gallery-thumbs">
                        <?php if (!empty($product['cover_image'])): ?>
                            <button type="button" class="thumb-btn active" data-img-src="<?= e(url($product['cover_image'])) ?>">
                                <img src="<?= e(url($product['cover_image'])) ?>" alt="<?= e(localized($product, 'title')) ?>">
                            </button>
                        <?php endif; ?>
                        <?php foreach ($gallery as $img): ?>
                            <button type="button" class="thumb-btn" data-img-src="<?= e(url($img['image_path'])) ?>">
                                <img src="<?= e(url($img['image_path'])) ?>" alt="<?= e(localized($img, 'alt_text') ?: localized($product, 'title')) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="product-info-col">
                <div class="detail-badges">
                    <a href="<?= e(url('/category/' . $product['category_slug'])) ?>" class="badge-chip">
                        <?= e(localized($product, 'category_name')) ?>
                    </a>
                    <?php if ($isPod): ?>
                        <span class="status-tag status-pod"><?= e(t('product.pod_label')) ?></span>
                    <?php elseif ($availableStock > 0): ?>
                        <span class="status-tag status-stock"><?= e(t('product.stock_left', ['count' => $availableStock])) ?></span>
                    <?php else: ?>
                        <span class="status-tag status-out"><?= e(t('home.out_of_stock')) ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="detail-title"><?= e(localized($product, 'title')) ?></h1>

                <div class="detail-price-box">
                    <strong class="detail-price"><?= e(money($effectivePrice)) ?></strong>
                    <?php if ($hasDiscount): ?>
                        <del class="detail-old-price"><?= e(money($product['regular_price'])) ?></del>
                        <span class="discount-pill"><?= e(t('product.discount_off', ['percent' => $discountPct])) ?></span>
                    <?php endif; ?>
                </div>

                <p class="detail-short-desc"><?= e(localized($product, 'short_desc')) ?></p>

                <?php if ($canBuy): ?>
                    <form action="<?= e(url('/cart/add')) ?>" method="post" class="add-cart-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
                        <input type="hidden" name="redirect_to" value="/cart">

                        <div class="qty-control-wrap">
                            <label for="detailQty"><?= e(t('product.quantity')) ?></label>
                            <div class="qty-stepper">
                                <button type="button" class="qty-dec" aria-label="Decrease">-</button>
                                <input type="number" id="detailQty" name="quantity" value="1" min="1" max="<?= e((string) ($isPod ? 50 : $availableStock)) ?>">
                                <button type="button" class="qty-inc" aria-label="Increase">+</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg">
                            <i data-lucide="shopping-bag" class="icon-md"></i>
                            <span><?= e(t('product.add_to_cart')) ?></span>
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-error"><?= e(t('cart.out_of_stock_msg')) ?></div>
                <?php endif; ?>

                <div class="physical-assurance">
                    <i data-lucide="book-check" class="icon-sm"></i>
                    <span><?= e(t('product.physical_note')) ?></span>
                </div>

                <div class="specs-card">
                    <h3><?= e(t('product.specifications')) ?></h3>
                    <dl class="specs-grid">
                        <div><dt><?= e(t('product.sku')) ?></dt><dd><?= e($product['sku']) ?></dd></div>
                        <div><dt><?= e(t('product.age_group')) ?></dt><dd><?= e(t('ages.' . $product['age_group'])) ?></dd></div>
                        <div><dt><?= e(t('product.page_count')) ?></dt><dd><?= e((string) $product['page_count']) ?> <?= e(t('home.pages')) ?></dd></div>
                        <div><dt><?= e(t('product.book_size')) ?></dt><dd><?= e($product['book_size']) ?></dd></div>
                        <div><dt><?= e(t('product.binding_type')) ?></dt><dd><?= e($product['binding_type']) ?></dd></div>
                        <div><dt><?= e(t('product.paper_type')) ?></dt><dd><?= e($product['paper_type']) ?></dd></div>
                        <div>
                            <dt><?= e(t('product.printing_style')) ?></dt>
                            <dd><?= e($product['printing_style'] === 'single_sided' ? t('product.single_sided') : t('product.double_sided')) ?></dd>
                        </div>
                        <div>
                            <dt><?= e(t('product.fulfillment')) ?></dt>
                            <dd><?= e($isPod ? t('product.pod_label') : t('product.own_stock_label')) ?></dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="description-panel">
            <h2><?= e(t('product.description')) ?></h2>
            <p><?= nl2br(e(localized($product, 'full_desc') ?: localized($product, 'short_desc'))) ?></p>
        </div>

        <?php if (!empty($relatedBooks)): ?>
            <div class="related-section">
                <div class="section-header">
                    <h2><?= e(t('product.related_books')) ?></h2>
                    <a href="<?= e(url('/category/' . $product['category_slug'])) ?>" class="section-link">
                        <span><?= e(t('home.view_all')) ?></span>
                        <i data-lucide="chevron-right" class="icon-sm"></i>
                    </a>
                </div>
                <div class="product-grid">
                    <?php foreach ($relatedBooks as $book): ?>
                        <?php require BASE_PATH . '/resources/views/partials/book-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
