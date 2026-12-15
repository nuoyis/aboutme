<?php
require_once __DIR__ . '/_core.php';
admin_require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    admin_redirect('sections.php');
}

admin_check_csrf();

$origSlug = trim((string)($_POST['orig_slug'] ?? ''));
$slug = strtolower(trim((string)($_POST['slug'] ?? '')));
$title = trim((string)($_POST['title'] ?? ''));
$content = (string)($_POST['content'] ?? '');
$visible = !empty($_POST['visible']);

$errors = [];
if ($title === '' || mb_strlen($title) > 60) {
    $errors[] = '栏目名称不能为空，且不超过 60 个字符。';
}
if (strlen($content) > 512000) {
    $errors[] = 'Markdown 内容不能超过 500KB。';
}

$sections = admin_sections_load();
$existingIndex = -1;
if ($origSlug !== '') {
    foreach ($sections as $index => $section) {
        if ($section['slug'] === $origSlug) {
            $existingIndex = $index;
            $slug = $origSlug;
            break;
        }
    }
    if ($existingIndex < 0) {
        $errors[] = '原栏目不存在。';
    }
} elseif (!preg_match('/^[a-z0-9_-]{1,32}$/', $slug)) {
    $errors[] = '栏目标识只能使用小写字母、数字、-、_，长度 1-32。';
} elseif (admin_find_section($sections, $slug) !== null) {
    $errors[] = '栏目标识「' . $slug . '」已存在。';
}

if ($errors) {
    $_SESSION['aboutme_draft'] = ['title' => $title, 'content' => $content, 'slug' => $slug, 'visible' => $visible];
    admin_flash(implode(' ', $errors), 'error');
    admin_redirect($origSlug !== '' ? 'edit.php?slug=' . urlencode($origSlug) : 'edit.php?new=1');
}

$file = $slug . '.md';
if ($existingIndex >= 0) {
    $file = $sections[$existingIndex]['file'];
}

if (!admin_write_content($file, $content)) {
    $_SESSION['aboutme_draft'] = ['title' => $title, 'content' => $content, 'slug' => $slug, 'visible' => $visible];
    admin_flash('Markdown 文件写入失败，请检查 nuoyis-web-md/ 目录权限。', 'error');
    admin_redirect($existingIndex >= 0 ? 'edit.php?slug=' . urlencode($origSlug) : 'edit.php?new=1');
}

if ($existingIndex >= 0) {
    $sections[$existingIndex]['title'] = $title;
    $sections[$existingIndex]['visible'] = $visible;
} else {
    $sections[] = [
        'slug'    => $slug,
        'title'   => $title,
        'file'    => $file,
        'system'  => false,
        'visible' => $visible,
        'sort'    => 9999,
    ];
}

if (!admin_sections_save($sections)) {
    admin_flash('栏目配置保存失败，请检查 sections.json 权限。', 'error');
    admin_redirect($existingIndex >= 0 ? 'edit.php?slug=' . urlencode($origSlug) : 'edit.php?new=1');
}

unset($_SESSION['aboutme_draft']);
admin_flash('「' . $title . '」已保存。');
admin_redirect('edit.php?slug=' . urlencode($slug));