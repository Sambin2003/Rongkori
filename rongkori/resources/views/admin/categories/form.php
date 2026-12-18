<?php
declare(strict_types=1);
$isEdit = $category !== null;
$actionUrl = $isEdit ? url('/admin/categories/edit/' . $category['id']) : url('/admin/categories/create');
?>

<div class="admin-card narrow-card">
    <div class="card-header-row">
        <h2><?= e($isEdit ? t('admin.edit_category') : t('admin.add_category')) ?></h2>
        <a href="<?= e(url('/admin/categories')) ?>" class="btn btn-secondary btn-sm">&larr; <?= e(t('admin.categories')) ?></a>
    </div>

    <form action="<?= e($actionUrl) ?>" method="post" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>
        <div class="form-grid-2">
            <div class="form-group">
                <label>Name (Bengali) *</label>
                <input type="text" name="name_bn" value="<?= e($category['name_bn'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Name (English) *</label>
                <input type="text" name="name_en" value="<?= e($category['name_en'] ?? '') ?>" required>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Slug (optional)</label>
                <input type="text" name="slug" value="<?= e($category['slug'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Sort Order</label>
                <input type="number" name="sort_order" value="<?= e((string) ($category['sort_order'] ?? 0)) ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Description (Bengali)</label>
                <textarea name="description_bn" rows="2"><?= e($category['description_bn'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Description (English)</label>
                <textarea name="description_en" rows="2"><?= e($category['description_en'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-group">
            <label>Category Image (JPG, PNG, WEBP)</label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($category['image_path'])): ?>
                <img src="<?= e(url($category['image_path'])) ?>" alt="" class="preview-thumb-lg">
            <?php endif; ?>
        </div>

        <div class="checkbox-row">
            <label><input type="checkbox" name="is_active" value="1" <?= !isset($category['is_active']) || $category['is_active'] ? 'checked' : '' ?>> Active</label>
        </div>

        <button type="submit" class="btn btn-primary"><?= e(t('admin.save')) ?></button>
    </form>
</div>
