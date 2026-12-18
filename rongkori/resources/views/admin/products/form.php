<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
$isEdit = $product !== null;
$actionUrl = $isEdit ? url('/admin/products/edit/' . $product['id']) : url('/admin/products/create');
?>

<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e($isEdit ? t('admin.edit_product') : t('admin.add_product')) ?></h2>
        <a href="<?= e(url('/admin/products')) ?>" class="btn btn-secondary btn-sm">&larr; <?= e(t('admin.products')) ?></a>
    </div>

    <form action="<?= e($actionUrl) ?>" method="post" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Title (Bengali) *</label>
                <input type="text" name="title_bn" value="<?= e($product['title_bn'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Title (English) *</label>
                <input type="text" name="title_en" value="<?= e($product['title_en'] ?? '') ?>" required>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label>SKU *</label>
                <input type="text" name="sku" value="<?= e($product['sku'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>URL Slug (optional)</label>
                <input type="text" name="slug" value="<?= e($product['slug'] ?? '') ?>" placeholder="auto-generated-from-english-title">
            </div>
            <div class="form-group">
                <label>Category *</label>
                <select name="category_id" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>" <?= ((int) ($product['category_id'] ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($lang === 'bn' ? $c['name_bn'] : $c['name_en']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Short Description (Bengali)</label>
                <textarea name="short_desc_bn" rows="2"><?= e($product['short_desc_bn'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Short Description (English)</label>
                <textarea name="short_desc_en" rows="2"><?= e($product['short_desc_en'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Full Description (Bengali)</label>
                <textarea name="full_desc_bn" rows="4"><?= e($product['full_desc_bn'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Full Description (English)</label>
                <textarea name="full_desc_en" rows="4"><?= e($product['full_desc_en'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-grid-4">
            <div class="form-group">
                <label>Age Group</label>
                <select name="age_group">
                    <?php foreach (['3-5', '6-8', '9-12', 'teens-adults'] as $age): ?>
                        <option value="<?= e($age) ?>" <?= ($product['age_group'] ?? '3-5') === $age ? 'selected' : '' ?>><?= e(t('ages.' . $age)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Page Count</label>
                <input type="number" name="page_count" min="4" value="<?= e((string) ($product['page_count'] ?? 32)) ?>">
            </div>
            <div class="form-group">
                <label>Book Size</label>
                <input type="text" name="book_size" value="<?= e($product['book_size'] ?? 'A4 (8.27 x 11.69 in)') ?>">
            </div>
            <div class="form-group">
                <label>Binding Type</label>
                <input type="text" name="binding_type" value="<?= e($product['binding_type'] ?? 'Saddle Stitch') ?>">
            </div>
        </div>

        <div class="form-grid-4">
            <div class="form-group">
                <label>Paper Type</label>
                <input type="text" name="paper_type" value="<?= e($product['paper_type'] ?? '160 GSM Offset') ?>">
            </div>
            <div class="form-group">
                <label>Printing Style</label>
                <select name="printing_style">
                    <option value="single_sided" <?= ($product['printing_style'] ?? 'single_sided') === 'single_sided' ? 'selected' : '' ?>>Single-Sided</option>
                    <option value="double_sided" <?= ($product['printing_style'] ?? '') === 'double_sided' ? 'selected' : '' ?>>Double-Sided</option>
                </select>
            </div>
            <div class="form-group">
                <label>Regular Price (৳) *</label>
                <input type="number" name="regular_price" step="0.01" min="1" value="<?= e((string) ($product['regular_price'] ?? '')) ?>" required>
            </div>
            <div class="form-group">
                <label>Discounted Price (৳)</label>
                <input type="number" name="discounted_price" step="0.01" min="0" value="<?= e((string) ($product['discounted_price'] ?? '')) ?>">
            </div>
        </div>

        <div class="form-grid-4">
            <div class="form-group">
                <label>Fulfillment Type</label>
                <select name="fulfillment_type">
                    <option value="own_stock" <?= ($product['fulfillment_type'] ?? 'own_stock') === 'own_stock' ? 'selected' : '' ?>>Own Stock</option>
                    <option value="pod" <?= ($product['fulfillment_type'] ?? '') === 'pod' ? 'selected' : '' ?>>Print-on-Demand (POD)</option>
                </select>
            </div>
            <?php if (!$isEdit): ?>
                <div class="form-group">
                    <label>Initial Stock Qty</label>
                    <input type="number" name="stock_quantity" min="0" value="25">
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label>Low Stock Threshold</label>
                <input type="number" name="low_stock_threshold" min="0" value="<?= e((string) ($product['low_stock_threshold'] ?? 5)) ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="published" <?= ($product['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="archived" <?= ($product['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>
        </div>

        <div class="checkbox-row">
            <label><input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>> Featured Book</label>
            <label><input type="checkbox" name="is_new_arrival" value="1" <?= !empty($product['is_new_arrival']) ? 'checked' : '' ?>> New Arrival</label>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Cover Image (JPG, PNG, WEBP — max 2MB)</label>
                <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($product['cover_image'])): ?>
                    <img src="<?= e(url($product['cover_image'])) ?>" alt="" class="preview-thumb-lg">
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Preview Gallery Images (Multiple allowed)</label>
                <input type="file" name="preview_images[]" accept="image/jpeg,image/png,image/webp" multiple>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>SEO Title (Bengali)</label>
                <input type="text" name="seo_title_bn" value="<?= e($product['seo_title_bn'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>SEO Title (English)</label>
                <input type="text" name="seo_title_en" value="<?= e($product['seo_title_en'] ?? '') ?>">
            </div>
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label>Meta Description (Bengali)</label>
                <input type="text" name="meta_desc_bn" value="<?= e($product['meta_desc_bn'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Meta Description (English)</label>
                <input type="text" name="meta_desc_en" value="<?= e($product['meta_desc_en'] ?? '') ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-primary"><?= e(t('admin.save')) ?></button>
    </form>

    <?php if (!empty($gallery)): ?>
        <div class="gallery-manage-section">
            <h3>Existing Preview Images</h3>
            <div class="gallery-manage-grid">
                <?php foreach ($gallery as $img): ?>
                    <div class="gallery-manage-item">
                        <img src="<?= e(url($img['image_path'])) ?>" alt="">
                        <form action="<?= e(url('/admin/products/delete-image/' . $img['id'])) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm"><?= e(t('admin.delete')) ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
