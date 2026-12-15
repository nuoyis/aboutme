<?php
require_once __DIR__ . '/_core.php';

if (admin_is_logged_in()) {
    admin_redirect('index.php');
}

$error = '';
$setupMode = admin_is_default_password();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_check_csrf();
    $action = (string)($_POST['action'] ?? 'login');

    if ($action === 'setup') {
        if (!admin_is_default_password()) {
            $error = '密码已经被设置过，请直接登录。';
        } else {
            $username = trim((string)($_POST['username'] ?? 'admin'));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['password_confirm'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_.-]{1,32}$/', $username)) {
                $error = '后台用户名只能使用字母、数字、点、下划线、短横线，长度 1-32。';
            } elseif (strlen($password) < 8) {
                $error = '后台密码至少 8 位。';
            } elseif (!hash_equals($password, $confirm)) {
                $error = '两次输入的密码不一致。';
            } elseif (!admin_update_account($username, $password)) {
                $error = '密码保存失败，请检查数据库是否可写。';
            } else {
                admin_login_user();
                admin_flash('后台账号「' . $username . '」已设置，欢迎回来。', 'success');
                admin_redirect('index.php');
            }
        }
    } else {
        $fails = $_SESSION['aboutme_login_fails'] ?? ['count' => 0, 'until' => 0];
        $wait = max(0, (int)($fails['until'] ?? 0) - time());
        if ($wait > 0) {
            $error = '尝试次数过多，请 ' . $wait . ' 秒后再试。';
        } else {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if (admin_verify_credentials($username, $password)) {
                unset($_SESSION['aboutme_login_fails']);
                admin_login_user();
                admin_redirect('index.php');
            } else {
                $count = (int)($fails['count'] ?? 0) + 1;
                $until = 0;
                if ($count >= 5) {
                    $count = 0;
                    $until = time() + 300;
                }
                $_SESSION['aboutme_login_fails'] = ['count' => $count, 'until' => $until];
                $error = $until > 0 ? '密码错误次数过多，已锁定 5 分钟。' : '密码错误，请重试。';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>登录 · aboutme 后台</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
    padding: 24px; background: radial-gradient(circle at top left, #1e3a8a 0, #0f172a 45%, #020617 100%);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Microsoft YaHei", sans-serif; color: #0f172a;
}
.card { width: 100%; max-width: 420px; background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 24px 70px rgba(2,6,23,.45); }
h1 { margin: 0 0 6px; font-size: 22px; }
p.sub { margin: 0 0 18px; color: #64748b; font-size: 13px; }
.alert { border-radius: 9px; padding: 10px 12px; margin-bottom: 14px; font-size: 13px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: #f8fafc; margin-bottom: 12px; }
input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.15); background: #fff; }
button { width: 100%; padding: 11px 16px; border: 0; border-radius: 9px; background: #2563eb; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
button:hover { background: #1d4ed8; }
.foot { margin-top: 14px; font-size: 12px; color: #64748b; text-align: center; }
.foot a { color: #2563eb; text-decoration: none; }
.note { font-size: 12px; color: #92400e; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 9px 11px; margin-bottom: 14px; }
</style>
</head>
<body>
<div class="card">
    <h1><?= $setupMode ? '首次设置后台账号' : '登录后台' ?></h1>
    <p class="sub"><?= $setupMode ? '检测到默认密码，请先设置后台用户名与密码。' : '输入后台账号密码后管理访问数据与栏目内容。' ?></p>

    <?php if ($error !== ''): ?>
        <div class="alert"><?= admin_h($error) ?></div>
    <?php endif; ?>

    <?php if ($setupMode): ?>
        <div class="note">默认密码尚未修改，任何访问者都可能抢先设置。部署完成后请立即完成这一步。</div>
        <form method="post">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="setup">
            <label for="username">后台用户名</label>
            <input id="username" type="text" name="username" value="admin" pattern="[A-Za-z0-9_.-]{1,32}" required>
            <label for="password">新密码（至少 8 位）</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <label for="password_confirm">确认新密码</label>
            <input id="password_confirm" type="password" name="password_confirm" autocomplete="new-password" required>
            <button type="submit">设置账号并登录</button>
        </form>
    <?php else: ?>
        <form method="post">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <label for="username">后台用户名</label>
            <input id="username" type="text" name="username" value="admin" autocomplete="username" required autofocus>
            <label for="password">后台密码</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button type="submit">登录</button>
        </form>
    <?php endif; ?>

    <p class="foot"><a href="../">返回首页</a></p>
</div>
</body>
</html>