<?php
declare(strict_types=1);
?>
<div class="admin-card">
    <h2><?= e(t('admin.pages')) ?></h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Slug</th>
                    <th>Title (BN)</th>
                    <th>Title (EN)</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pages as $pg): ?>
                    <tr>
                        <td><code>/page/<?= e($pg['slug']) ?></code></td>
                        <td><strong><?= e($pg['title_bn']) ?></strong></td>
                        <td><?= e($pg['title_en']) ?></td>
                        <td><span class="badge <?= $pg['is_published'] ? 'badge-sage' : 'badge-coral' ?>"><?= $pg['is_published'] ? 'Published' : 'Hidden' ?></span></td>
                        <td><small><?= e($pg['updated_at']) ?></small></td>
                        <td><a href="<?= e(url('/admin/pages/edit/' . $pg['id'])) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.edit')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
