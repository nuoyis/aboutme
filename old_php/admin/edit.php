<?php
require_once __DIR__ . '/_core.php';
admin_require_login();

$sections = admin_sections_load();
$isNew = isset($_GET['new']);
$slug = (string)($_GET['slug'] ?? '');
$section = $isNew ? null : admin_find_section($sections, $slug);

if (!$isNew && $section === null) {
    admin_flash('栏目不存在。', 'error');
    admin_redirect('sections.php');
}

$title = $section['title'] ?? '';
$content = $section ? admin_read_content($section['file']) : '';
$file = $section['file'] ?? ($slug !== '' ? $slug . '.md' : '');
$system = !empty($section['system']);
$visible = $section ? $section['visible'] : true;
$previewHtml = '';
$previewMode = isset($_GET['preview']);

if (!$previewMode && !empty($_SESSION['aboutme_draft'])) {
    $draft = $_SESSION['aboutme_draft'];
    unset($_SESSION['aboutme_draft']);
    $title = (string)($draft['title'] ?? $title);
    $content = (string)($draft['content'] ?? $content);
    $slug = (string)($draft['slug'] ?? $slug);
    $visible = !empty($draft['visible']);
    if ($isNew) {
        $file = $slug !== '' ? $slug . '.md' : '';
    }
}

if ($previewMode && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $content = (string)($_POST['content'] ?? '');
    $visible = !empty($_POST['visible']);
    $Parsedown = new \ParsedownToC();
    $previewHtml = $Parsedown->body($content);
}

admin_header($isNew ? '新增栏目' : '编辑栏目', 'sections.php');
?>
<div class="card">
    <div class="topbar" style="margin-bottom:12px;">
        <h2 style="margin:0;"><?= $isNew ? '新增栏目' : '编辑栏目' ?></h2>
        <a class="btn" href="sections.php">返回列表</a>
    </div>
    <?php if (!is_writable(admin_md_dir())): ?>
        <div class="alert alert-warning">内容目录不可写：<?= admin_h(admin_md_dir()) ?>，保存会失败。</div>
    <?php endif; ?>
    <?php if ($system): ?>
        <div class="alert alert-warning">「站点资讯」是系统栏目：右侧会先显示 IP/浏览器信息，再显示这里的 Markdown 内容。</div>
    <?php endif; ?>

    <?php if ($previewHtml !== ''): ?>
        <h3>预览</h3>
        <div class="preview"><?= $previewHtml ?></div>
        <hr style="border:0;border-top:1px solid #e2e8f0;margin:18px 0;">
    <?php endif; ?>

    <form class="form" method="post" action="save.php">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="orig_slug" value="<?= admin_h($section['slug'] ?? '') ?>">

        <div class="field">
            <label for="title">栏目名称（左侧导航显示）</label>
            <input id="title" type="text" name="title" value="<?= admin_h($title) ?>" maxlength="60" required>
        </div>

        <div class="field">
            <label for="slug">栏目标识（URL/文件使用，小写字母、数字、-、_）</label>
            <input id="slug" type="text" name="slug" value="<?= admin_h($slug) ?>" pattern="[a-zA-Z0-9_-]{1,32}" <?= $isNew ? 'required' : 'readonly' ?>>
            <div class="hint"><?= $isNew ? '保存后不可修改。' : '已有栏目不可修改标识。' ?> Markdown 文件：<code><?= admin_h($file ?: '保存后生成') ?></code></div>
        </div>

        <div class="field">
            <label for="content">右侧内容（Markdown）</label>
            <textarea id="content" name="content" placeholder="# 标题&#10;&#10;支持 Markdown：**加粗**、列表、链接、图片、代码块等"><?= admin_h($content) ?></textarea>
            <div class="hint">保存后前台立即生效；右侧内容会经过 Parsedown 渲染。</div>
        </div>

        <div class="field">
            <label><input type="checkbox" name="visible" value="1" <?= $visible ? 'checked' : '' ?>> 在前台显示</label>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">保存栏目</button>
            <button class="btn" type="submit" formaction="edit.php?<?= $isNew ? 'new=1' : 'slug=' . admin_h(urlencode($section['slug'])) ?>&amp;preview=1">预览 Markdown</button>
        </div>
    </form>
</div>
<?php admin_footer(); ?>