<?php
require_once __DIR__ . '/_core.php';
admin_require_login();

$sections = admin_sections_load();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_check_csrf();
    $action = (string)($_POST['action'] ?? '');
    $slug = (string)($_POST['slug'] ?? '');
    $index = -1;
    foreach ($sections as $key => $section) {
        if ($section['slug'] === $slug) {
            $index = $key;
            break;
        }
    }

    if ($index < 0) {
        admin_flash('栏目不存在。', 'error');
        admin_redirect('sections.php');
    }

    if ($action === 'toggle') {
        $sections[$index]['visible'] = !$sections[$index]['visible'];
        admin_sections_save($sections);
        admin_flash('已更新「' . $sections[$index]['title'] . '」的显示状态。');
    } elseif ($action === 'up' && $index > 0) {
        $tmp = $sections[$index - 1];
        $sections[$index - 1] = $sections[$index];
        $sections[$index] = $tmp;
        admin_sections_save($sections);
        admin_flash('已上移。');
    } elseif ($action === 'down' && $index < count($sections) - 1) {
        $tmp = $sections[$index + 1];
        $sections[$index + 1] = $sections[$index];
        $sections[$index] = $tmp;
        admin_sections_save($sections);
        admin_flash('已下移。');
    } elseif ($action === 'delete') {
        if (!empty($sections[$index]['system'])) {
            admin_flash('「站点资讯」是系统栏目，不能删除。', 'error');
        } else {
            $file = $sections[$index]['file'];
            $title = $sections[$index]['title'];
            array_splice($sections, $index, 1);
            if (admin_sections_save($sections)) {
                $path = admin_content_path($file);
                if ($path !== null && is_file($path)) {
                    @unlink($path);
                }
                admin_flash('已删除「' . $title . '」。');
            } else {
                admin_flash('保存栏目配置失败，请检查目录权限。', 'error');
            }
        }
    } else {
        admin_flash('未知操作。', 'error');
    }
    admin_redirect('sections.php');
}

admin_header('栏目管理', 'sections.php');
?>
<div class="card">
    <div class="topbar" style="margin-bottom:12px;">
        <h2 style="margin:0;">左侧栏目与右侧内容</h2>
        <a class="btn btn-primary" href="edit.php?new=1">新增栏目</a>
    </div>
    <p class="muted">左侧导航顺序即下表顺序；右侧内容按 Markdown 保存到 <code>nuoyis_about/nuoyis-web-md/</code>，保存后前台立即生效。</p>
    <?php if (!$sections): ?>
        <p class="muted">还没有栏目，点击右上角新增。</p>
    <?php else: ?>
        <table class="table">
            <thead>
            <tr><th>顺序</th><th>标题</th><th>标识</th><th>Markdown 文件</th><th>状态</th><th>操作</th></tr>
            </thead>
            <tbody>
            <?php foreach ($sections as $index => $section): ?>
                <tr>
                    <td><?= admin_h($index + 1) ?></td>
                    <td>
                        <a href="edit.php?slug=<?= admin_h(urlencode($section['slug'])) ?>"><?= admin_h($section['title']) ?></a>
                        <?php if (!empty($section['system'])): ?><span class="badge badge-off">系统</span><?php endif; ?>
                    </td>
                    <td><code><?= admin_h($section['slug']) ?></code></td>
                    <td><code><?= admin_h($section['file']) ?></code></td>
                    <td><span class="badge <?= $section['visible'] ? 'badge-on' : 'badge-off' ?>"><?= $section['visible'] ? '显示' : '隐藏' ?></span></td>
                    <td>
                        <div class="row-actions">
                            <form method="post" style="display:inline">
                                <?= admin_csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= admin_h($section['slug']) ?>">
                                <input type="hidden" name="action" value="up">
                                <button class="btn btn-sm" type="submit" <?= $index === 0 ? 'disabled' : '' ?>>上移</button>
                            </form>
                            <form method="post" style="display:inline">
                                <?= admin_csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= admin_h($section['slug']) ?>">
                                <input type="hidden" name="action" value="down">
                                <button class="btn btn-sm" type="submit" <?= $index === count($sections) - 1 ? 'disabled' : '' ?>>下移</button>
                            </form>
                            <form method="post" style="display:inline">
                                <?= admin_csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= admin_h($section['slug']) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="btn btn-sm" type="submit"><?= $section['visible'] ? '隐藏' : '显示' ?></button>
                            </form>
                            <?php if (empty($section['system'])): ?>
                                <form method="post" style="display:inline" onsubmit="return confirm('删除栏目及其 Markdown 文件？');">
                                    <?= admin_csrf_field() ?>
                                    <input type="hidden" name="slug" value="<?= admin_h($section['slug']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>