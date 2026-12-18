<?php
declare(strict_types=1);
?>

<div class="admin-card">
    <h2><?= e(t('admin.add_partner')) ?></h2>
    <form action="<?= e(url('/admin/printing-partners')) ?>" method="post" class="admin-form">
        <?= csrf_field() ?>
        <div class="form-grid-3">
            <div class="form-group">
                <label>Partner / Press Name *</label>
                <input type="text" name="name" required maxlength="150" placeholder="Dhaka Color Press">
            </div>
            <div class="form-group">
                <label>Contact Person</label>
                <input type="text" name="contact_person" maxlength="120">
            </div>
            <div class="form-group">
                <label>Mobile *</label>
                <input type="text" name="mobile" required maxlength="25" placeholder="018XXXXXXXX">
            </div>
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label>Press Address</label>
                <input type="text" name="address" maxlength="255">
            </div>
            <div class="form-group">
                <label>Capabilities / Notes</label>
                <input type="text" name="notes" maxlength="255" placeholder="160 GSM offset, saddle stitch, POD turnaround">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('admin.save')) ?></button>
    </form>
</div>

<div class="admin-card">
    <h2><?= e(t('admin.printing_partners')) ?></h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Address &amp; Notes</th>
                    <th>POD Jobs</th>
                    <th><?= e(t('admin.status')) ?></th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($partners as $pt): ?>
                    <tr>
                        <td><strong><?= e($pt['name']) ?></strong></td>
                        <td>
                            <div><?= e($pt['contact_person'] ?: '—') ?></div>
                            <small class="muted-text"><?= e($pt['mobile']) ?></small>
                        </td>
                        <td>
                            <div><?= e($pt['address'] ?: '—') ?></div>
                            <?php if (!empty($pt['notes'])): ?><small class="muted-text"><?= e($pt['notes']) ?></small><?php endif; ?>
                        </td>
                        <td><?= e((string) $pt['total_jobs']) ?></td>
                        <td>
                            <span class="badge <?= $pt['is_active'] ? 'badge-sage' : 'badge-coral' ?>">
                                <?= $pt['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td>
                            <form action="<?= e(url('/admin/printing-partners/' . $pt['id'] . '/toggle')) ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-secondary btn-sm">Toggle</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
