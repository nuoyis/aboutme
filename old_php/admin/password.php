<?php
require_once __DIR__ . '/_core.php';
admin_require_login();

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_check_csrf();
    $old = (string)($_POST['old_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['new_password_confirm'] ?? '');

    if (!admin_verify_password($old)) {
        $error = '当前密码不正确。';
    } elseif (strlen($new) < 8) {
        $error = '新密码至少 8 位。';
    } elseif (!hash_equals($new, $confirm)) {
        $error = '两次输入的新密码不一致。';
    } elseif (!admin_update_password($new)) {
        $error = '密码保存失败，请检查数据库。';
    } else {
        admin_flash('后台密码已更新。');
        admin_redirect('password.php');
    }
}

admin_header('修改密码', 'password.php');
?>
<div class="card" style="max-width:520px;">
    <h2>修改后台密码</h2>
    <p class="muted">修改的是数据库 <code>yudb</code> 表里的登录密码，保存为 bcrypt 哈希。</p>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= admin_h($error) ?></div>
    <?php endif; ?>
    <form class="form" method="post">
        <?= admin_csrf_field() ?>
        <div class="field">
            <label for="old_password">当前密码</label>
            <input id="old_password" type="password" name="old_password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="new_password">新密码（至少 8 位）</label>
            <input id="new_password" type="password" name="new_password" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="new_password_confirm">确认新密码</label>
            <input id="new_password_confirm" type="password" name="new_password_confirm" autocomplete="new-password" required>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存新密码</button>
        </div>
    </form>
</div>
<?php admin_footer(); ?>