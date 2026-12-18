<?php
declare(strict_types=1);
$lang = $currentLang ?? current_lang();
?>

<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.categories')) ?></h2>
        <a href="<?= e(url('/admin/categories/create')) ?>" class="btn btn-primary btn-sm">+ <?= e(t('admin.add_category')) ?></a>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Name (BN)</th>
                    <th>Name (EN)</th>
                    <th>Slug</th>
                    <th>Books</th>
                    <th>Status</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= e((string) $cat['sort_order']) ?></td>
                        <td><strong><?= e($cat['name_bn']) ?></strong></td>
                        <td><?= e($cat['name_en']) ?></td>
                        <td><code><?= e($cat['slug']) ?></code></td>
                        <td><?= e((string) $cat['product_count']) ?></td>
                        <td><span class="badge <?= $cat['is_active'] ? 'badge-sage' : 'badge-coral' ?>"><?= $cat['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                        <td class="actions-cell">
                            <a href="<?= e(url('/admin/categories/edit/' . $cat['id'])) ?>" class="btn btn-secondary btn-sm"><?= e(t('admin.edit')) ?></a>
                            <form action="<?= e(url('/admin/categories/delete/' . $cat['id'])) ?>" method="post" onsubmit="return confirm('Delete category?');">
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
