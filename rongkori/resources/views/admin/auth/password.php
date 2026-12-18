<?php
declare(strict_types=1);
?>
<div class="admin-card narrow-card">
    <h2><?= e(t('admin.change_password')) ?></h2>
    <form action="<?= e(url('/admin/password')) ?>" method="post" class="admin-form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="currPw"><?= e(t('admin.current_password')) ?></label>
            <input type="password" id="currPw" name="current_password" required>
        </div>
        <div class="form-group">
            <label for="newPw"><?= e(t('admin.new_password')) ?></label>
            <input type="password" id="newPw" name="new_password" required minlength="8">
        </div>
        <div class="form-group">
            <label for="confPw"><?= e(t('admin.confirm_password')) ?></label>
            <input type="password" id="confPw" name="confirm_password" required minlength="8">
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('admin.save')) ?></button>
    </form>
</div>
