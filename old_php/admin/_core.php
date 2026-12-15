<?php
/**
 * aboutme 后台公共入口：认证、CSRF、栏目文件读写、页面布局
 * 依赖 ../nuoyis_about/define.php 提供的 $db、$yudbconfig、Parsedown
 */
require_once dirname(__DIR__) . '/nuoyis_about/define.php';

const ABOUTME_DEFAULT_PASSWORD_HASH = 'ae8616940522000d3b27dc73aac8347c';

function admin_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function admin_md_dir(): string
{
    return dirname(__DIR__) . '/nuoyis_about/nuoyis-web-md';
}

function admin_sections_path(): string
{
    return admin_md_dir() . '/sections.json';
}

function admin_user(): array
{
    global $db;
    try {
        $row = $db->get('yudb', '*', ['id' => 1]);
        return is_array($row) ? $row : [];
    } catch (Throwable $e) {
        return [];
    }
}

function admin_is_default_password(): bool
{
    $user = admin_user();
    return hash_equals(ABOUTME_DEFAULT_PASSWORD_HASH, (string)($user['password'] ?? ''));
}

function admin_verify_credentials(string $username, string $password): bool
{
    $user = admin_user();
    $hash = (string)($user['password'] ?? '');
    if ($hash === '') {
        return false;
    }

    $storedUser = (string)($user['user'] ?? '');
    // 老版本 yudb.user 为空时只校验密码；新安装会设置用户名。
    if ($storedUser !== '' && !hash_equals($storedUser, $username)) {
        return false;
    }

    if (password_verify($password, $hash)) {
        return true;
    }
    // 兼容老版本的 md5 密码，登录成功后升级为 password_hash
    if (preg_match('/^[a-f0-9]{32}$/i', $hash) && hash_equals($hash, md5($password))) {
        admin_update_password($password);
        return true;
    }
    return false;
}

function admin_verify_password(string $password): bool
{
    $user = admin_user();
    return admin_verify_credentials((string)($user['user'] ?? ''), $password);
}

function admin_update_account(string $username, string $password): bool
{
    global $db;
    try {
        $db->update('yudb', [
            'user'     => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ], ['id' => 1]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function admin_update_password(string $password): bool
{
    $user = admin_user();
    return admin_update_account((string)($user['user'] ?? ''), $password);
}

function admin_login_user(): void
{
    session_regenerate_id(true);
    $_SESSION['aboutme_admin'] = true;
    $_SESSION['aboutme_admin_at'] = time();
}

function admin_logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function admin_is_logged_in(): bool
{
    return !empty($_SESSION['aboutme_admin']);
}

function admin_require_login(): void
{
    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_redirect(string $target): void
{
    header('Location: ' . $target);
    exit;
}

function admin_flash(string $message, string $type = 'success'): void
{
    $_SESSION['aboutme_flash'] = ['message' => $message, 'type' => $type];
}

function admin_take_flash(): ?array
{
    if (empty($_SESSION['aboutme_flash'])) {
        return null;
    }
    $flash = $_SESSION['aboutme_flash'];
    unset($_SESSION['aboutme_flash']);
    return $flash;
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['aboutme_csrf'])) {
        $_SESSION['aboutme_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['aboutme_csrf'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . admin_h(admin_csrf_token()) . '">';
}

function admin_check_csrf(): void
{
    $token = (string)($_POST['_csrf'] ?? '');
    if ($token === '' || !hash_equals(admin_csrf_token(), $token)) {
        http_response_code(400);
        exit('CSRF 校验失败，请返回重试。');
    }
}

function admin_sections_load(): array
{
    $file = admin_sections_path();
    if (!is_file($file)) {
        return [];
    }
    $data = json_decode((string)file_get_contents($file), true);
    if (!is_array($data)) {
        return [];
    }
    $sections = [];
    foreach ($data as $item) {
        if (!is_array($item)) {
            continue;
        }
        $slug = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['slug'] ?? ''));
        if ($slug === '') {
            continue;
        }
        $file = basename((string)($item['file'] ?? ($slug . '.md')));
        if (!preg_match('/^[a-zA-Z0-9_-]+\.md$/', $file)) {
            $file = $slug . '.md';
        }
        $sections[] = [
            'slug'    => $slug,
            'title'   => trim((string)($item['title'] ?? $slug)),
            'file'    => $file,
            'system'  => !empty($item['system']),
            'visible' => !isset($item['visible']) || (bool)$item['visible'],
            'sort'    => (int)($item['sort'] ?? 0),
        ];
    }
    usort($sections, function ($a, $b) {
        return $a['sort'] <=> $b['sort'];
    });
    return $sections;
}

function admin_sections_save(array $sections): bool
{
    $normalized = [];
    $index = 1;
    foreach ($sections as $section) {
        $section['sort'] = $index * 10;
        $normalized[] = $section;
        $index++;
    }
    $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        return false;
    }
    return @file_put_contents(admin_sections_path(), $json . "\n", LOCK_EX) !== false;
}

function admin_find_section(array $sections, string $slug): ?array
{
    foreach ($sections as $section) {
        if ($section['slug'] === $slug) {
            return $section;
        }
    }
    return null;
}

function admin_content_path(string $file): ?string
{
    $file = basename($file);
    if (!preg_match('/^[a-zA-Z0-9_-]+\.md$/', $file)) {
        return null;
    }
    return admin_md_dir() . '/' . $file;
}

function admin_read_content(string $file): string
{
    $path = admin_content_path($file);
    return ($path !== null && is_file($path)) ? (string)file_get_contents($path) : '';
}

function admin_write_content(string $file, string $content): bool
{
    $path = admin_content_path($file);
    if ($path === null) {
        return false;
    }
    return @file_put_contents($path, $content, LOCK_EX) !== false;
}

function admin_header(string $title, string $active = ''): void
{
    $nav = [
        'index.php'    => '数据概览',
        'sections.php' => '栏目管理',
        'password.php' => '修改密码',
    ];
    $flash = admin_take_flash();
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= admin_h($title) ?> · aboutme 后台</title>
<style>
:root {
    --ink: #0f172a; --muted: #64748b; --line: #e2e8f0;
    --bg: #f1f5f9; --card: #ffffff; --primary: #2563eb;
    --success: #059669; --danger: #dc2626; --warning: #d97706;
}
* { box-sizing: border-box; }
body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Microsoft YaHei", sans-serif; background: var(--bg); color: var(--ink); line-height: 1.6; }
a { color: var(--primary); }
.layout { display: flex; min-height: 100vh; }
.sidebar { width: 220px; flex: 0 0 220px; background: #0f172a; color: #cbd5e1; padding: 22px 14px; }
.brand { padding: 0 10px 18px; border-bottom: 1px solid rgba(255,255,255,.1); margin-bottom: 14px; }
.brand strong { display: block; color: #fff; font-size: 18px; letter-spacing: .5px; }
.brand span { font-size: 12px; color: #94a3b8; }
.nav a { display: block; padding: 10px 12px; border-radius: 8px; color: #cbd5e1; text-decoration: none; font-size: 14px; margin-bottom: 4px; }
.nav a:hover { background: #1e293b; color: #fff; }
.nav a.active { background: #1e293b; color: #fff; font-weight: 600; }
.nav .sep { height: 1px; background: rgba(255,255,255,.1); margin: 12px 4px; }
.main { flex: 1; padding: 26px 30px 40px; max-width: 1180px; }
.topbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
.topbar h1 { margin: 0; font-size: 22px; }
.topbar .user { color: var(--muted); font-size: 13px; }
.card { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 20px; margin-bottom: 18px; box-shadow: 0 8px 24px rgba(15,23,42,.04); }
.card h2 { margin: 0 0 12px; font-size: 17px; }
.muted { color: var(--muted); font-size: 13px; }
.grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
.stat { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
.stat span { display: block; color: var(--muted); font-size: 13px; }
.stat strong { display: block; font-size: 26px; line-height: 1.3; margin-top: 4px; }
.table { width: 100%; border-collapse: collapse; font-size: 13px; }
.table th, .table td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
.table th { color: var(--muted); font-weight: 600; white-space: nowrap; }
.table tr:last-child td { border-bottom: 0; }
.badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 12px; }
.badge-on { background: #ecfdf5; color: var(--success); }
.badge-off { background: #f1f5f9; color: var(--muted); }
.alert { border-radius: 10px; padding: 10px 12px; margin: 0 0 16px; font-size: 14px; border: 1px solid; }
.alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
.alert-error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.alert-warning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.btn { display: inline-flex; align-items: center; gap: 5px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; border-radius: 8px; padding: 7px 12px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; }
.btn:hover { background: #f1f5f9; }
.btn-primary { background: var(--primary); border-color: var(--primary); color: #fff; }
.btn-primary:hover { background: #1d4ed8; }
.btn-danger { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
.btn-sm { padding: 4px 9px; font-size: 12px; }
.row-actions { display: flex; gap: 6px; flex-wrap: wrap; }
.form .field { margin-bottom: 14px; }
.form label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
.form input[type=text], .form input[type=password], .form textarea, .form select {
    width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 9px 11px; font-size: 14px; font-family: inherit; background: #f8fafc; color: var(--ink);
}
.form textarea { min-height: 320px; resize: vertical; font-family: ui-monospace, SFMono-Regular, Consolas, "Liberation Mono", monospace; line-height: 1.55; }
.form input:focus, .form textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,.15); background: #fff; }
.form .hint { color: var(--muted); font-size: 12px; margin-top: 4px; }
.form-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
.chart { display: flex; align-items: flex-end; gap: 6px; height: 140px; padding-top: 10px; }
.chart .bar { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 5px; min-width: 0; }
.chart .bar i { display: block; width: 100%; max-width: 26px; background: linear-gradient(180deg, #60a5fa, #2563eb); border-radius: 4px 4px 0 0; min-height: 2px; }
.chart .bar span { font-size: 10px; color: var(--muted); }
.preview { border: 1px dashed #cbd5e1; border-radius: 10px; padding: 14px; background: #f8fafc; }
.preview h1, .preview h2, .preview h3 { margin: 10px 0 6px; }
.preview ul, .preview ol { margin: 6px 0 6px 20px; }
.preview pre { background: #0f172a; color: #e2e8f0; padding: 10px; border-radius: 8px; overflow: auto; }
.preview code { background: #e2e8f0; border-radius: 4px; padding: 1px 4px; }
@media (max-width: 900px) {
    .layout { display: block; }
    .sidebar { width: 100%; padding: 16px; }
    .nav a { display: inline-block; margin-right: 4px; }
    .nav .sep { display: none; }
    .main { padding: 18px 16px 30px; }
    .grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 560px) {
    .grid { grid-template-columns: 1fr; }
    .table { font-size: 12px; }
}
</style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">
            <strong>aboutme</strong>
            <span>内容与访问管理</span>
        </div>
        <nav class="nav">
            <?php foreach ($nav as $href => $label): ?>
                <a class="<?= $active === $href ? 'active' : '' ?>" href="<?= admin_h($href) ?>"><?= admin_h($label) ?></a>
            <?php endforeach; ?>
            <div class="sep"></div>
            <a href="../" target="_blank" rel="noopener">打开首页</a>
            <a href="logout.php">退出登录</a>
        </nav>
    </aside>
    <main class="main">
        <div class="topbar">
            <h1><?= admin_h($title) ?></h1>
            <span class="user">已登录</span>
        </div>
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= admin_h($flash['type'] ?? 'success') ?>"><?= admin_h($flash['message'] ?? '') ?></div>
        <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
</div>
</body>
</html>
    <?php
}