<?php
declare(strict_types=1);
?>
<div class="admin-card">
    <div class="card-header-row">
        <h2><?= e(t('admin.customers')) ?></h2>
        <form action="<?= e(url('/admin/customers')) ?>" method="get" class="inline-search-form">
            <input type="search" name="q" value="<?= e($searchQ ?? '') ?>" placeholder="Name, mobile, or email...">
            <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('nav.search_btn')) ?></button>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>Total Orders</th>
                    <th>Total Spent</th>
                    <th><?= e(t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><strong><?= e($c['full_name']) ?></strong></td>
                        <td><?= e($c['mobile']) ?></td>
                        <td><?= e($c['email'] ?: '—') ?></td>
                        <td><?= e((string) $c['total_orders']) ?></td>
                        <td><strong><?= e(money($c['total_spent'])) ?></strong></td>
                        <td><a href="<?= e(url('/admin/customers/' . $c['id'])) ?>" class="btn btn-secondary btn-sm"><?= e(t('home.view_details')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
