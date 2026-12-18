<?php
declare(strict_types=1);
?>

<div class="admin-card">
    <div class="card-header-row">
        <div>
            <h2><?= e(t('admin.backups')) ?></h2>
            <p class="muted-text"><?= e(t('admin.backup_subtitle')) ?></p>
        </div>
        <form action="<?= e(url('/admin/backups/create')) ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary"><?= e(t('admin.create_backup_btn')) ?></button>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Filename</th>
                    <th>Size</th>
                    <th>Created</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($backups)): ?>
                    <tr><td colspan="4" class="muted-text"><?= e(t('admin.no_backups_yet')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($backups as $bk): ?>
                        <tr>
                            <td><code><?= e($bk['filename']) ?></code></td>
                            <td><?= e(number_format($bk['size_bytes'] / 1024, 1)) ?> KB</td>
                            <td><?= e($bk['created_at']) ?></td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/admin/backups/download/' . urlencode($bk['filename']))) ?>" class="btn btn-secondary btn-sm">Download (.sql)</a>
                                <form action="<?= e(url('/admin/backups/delete/' . urlencode($bk['filename']))) ?>" method="post" onsubmit="return confirm('Delete this backup snapshot?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm"><?= e(t('admin.delete')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
