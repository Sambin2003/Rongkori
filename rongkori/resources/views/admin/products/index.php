<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>

<div class="admin-card">
    <div class="card-header-row">
        <form action="<?= e(url('/admin/products')) ?>" method="get" class="inline-search-form">
            <input type="search" name="q" value="<?= e($searchQ ?? '') ?>" placeholder="<?= e(t('nav.search_placeholder')) ?>">
            <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('nav.search_btn')) ?></button>
        </form>
        <a href="<?= e(url('/admin/products/create')) ?>" class="btn btn-primary btn-sm">+ <?= e(t('admin.add_product')) ?></a>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th><?= e($lang === 'bn' ? 'বইয়ের নাম' : 'Title') ?></th>
                    <th><?= e(t('shop.category')) ?></th>
                    <th><?= e($lang === 'bn' ? 'মূল্য' : 'Price') ?></th>
                    <th><?= e($lang === 'bn' ? 'ধরন / স্টক' : 'Fulfillment / Stock') ?></th>
                    <th><?= e(t('admin.status')) ?></th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><code><?= e($p['sku']) ?></code></td>
                        <td>
                            <div class="table-product-cell">
                                <?php if (!empty($p['cover_image'])): ?>
                                    <img src="<?= e(url($p['cover_image'])) ?>" alt="" class="table-thumb">
                                <?php endif; ?>
                                <div>
                                    <strong><?= e(localized($p, 'title')) ?></strong>
                                    <?php if ($p['is_featured']): ?><span class="badge badge-amber">Featured</span><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= e($lang === 'bn' ? $p['cat_bn'] : $p['cat_en']) ?></td>
                        <td>
                            <?= e(money($p['discounted_price'] ?: $p['regular_price'])) ?>
                            <?php if (!empty($p['discounted_price'])): ?>
                                <small class="muted-text"><del><?= e(money($p['regular_price'])) ?></del></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['fulfillment_type'] === 'pod'): ?>
                                <span class="badge badge-amber">POD</span>
                            <?php else: ?>
                                <span class="badge <?= (int) $p['stock_quantity'] <= (int) $p['low_stock_threshold'] ? 'badge-coral' : 'badge-sage' ?>">
                                    Stock: <?= e((string) $p['stock_quantity']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge"><?= e($p['status']) ?></span></td>
                        <td class="actions-cell">
                            <a href="<?= e(url('/admin/products/edit/' . $p['id'])) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.edit')) ?></a>
                            <form action="<?= e(url('/admin/products/delete/' . $p['id'])) ?>" method="post" onsubmit="return confirm('Archive this product?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-sm"><?= e(t('admin.delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
