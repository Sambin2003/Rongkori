<?php
declare(strict_types=1);
?>
<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.edit')) ?>: /page/<?= e($page['slug']) ?></h2>
        <a href="<?= e(url('/admin/pages')) ?>" class="btn btn-secondary btn-sm">&larr; <?= e(t('admin.pages')) ?></a>
    </div>

    <form action="<?= e(url('/admin/pages/edit/' . $page['id'])) ?>" method="post" class="admin-form">
        <?= csrf_field() ?>
        <div class="form-grid-2">
            <div class="form-group">
                <label>Title (Bengali) *</label>
                <input type="text" name="title_bn" value="<?= e($page['title_bn']) ?>" required>
            </div>
            <div class="form-group">
                <label>Title (English) *</label>
                <input type="text" name="title_en" value="<?= e($page['title_en']) ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>Content (Bengali — Basic HTML tags allowed)</label>
            <textarea name="content_bn" rows="7"><?= e($page['content_bn']) ?></textarea>
        </div>

        <div class="form-group">
            <label>Content (English — Basic HTML tags allowed)</label>
            <textarea name="content_en" rows="7"><?= e($page['content_en']) ?></textarea>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Meta Description (Bengali)</label>
                <input type="text" name="meta_desc_bn" value="<?= e($page['meta_desc_bn'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Meta Description (English)</label>
                <input type="text" name="meta_desc_en" value="<?= e($page['meta_desc_en'] ?? '') ?>">
            </div>
        </div>

        <div class="checkbox-row">
            <label><input type="checkbox" name="is_published" value="1" <?= $page['is_published'] ? 'checked' : '' ?>> Published</label>
        </div>

        <button type="submit" class="btn btn-primary"><?= e(t('admin.save')) ?></button>
    </form>
</div>
