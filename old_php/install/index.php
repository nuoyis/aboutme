<?php
/**
 * aboutme 安装向导
 * - 自包含 UI，不依赖外部 CDN
 * - 数据库连接统一走 vendor/medoo（与站点运行环境一致）
 * - 支持非 3306 端口
 */
@header('Content-Type: text/html; charset=UTF-8');
@set_time_limit(0);
@ini_set('memory_limit', '256M');

$configFile = __DIR__ . '/../nuoyis_about/config.php';
$lockFile = __DIR__ . '/install.lock';
$vendorFile = __DIR__ . '/../vendor/medoo/Medoo.php';

$installed = file_exists($lockFile);
$do = $installed ? '0' : (string)($_GET['do'] ?? '0');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

$form = [
    'dbhost' => '127.0.0.1',
    'dbport' => '3306',
    'dbuser' => '',
    'dbpwd'  => '',
    'dbname' => '',
];
if (file_exists($configFile)) {
    include $configFile;
    if (isset($yudbconfig) && is_array($yudbconfig)) {
        foreach ($form as $key => $value) {
            if (isset($yudbconfig[$key]) && $yudbconfig[$key] !== '') {
                $form[$key] = (string)$yudbconfig[$key];
            }
        }
    }
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function nuo_medoo(array $cfg)
{
    if (!class_exists('PDO') || !extension_loaded('pdo_mysql')) {
        throw new RuntimeException('未启用 pdo_mysql 扩展，无法连接 MySQL/MariaDB');
    }
    $lib = __DIR__ . '/../vendor/medoo/Medoo.php';
    if (!file_exists($lib)) {
        throw new RuntimeException('缺少 vendor/medoo/Medoo.php，请重新拉取仓库');
    }
    require_once $lib;

    $options = [
        'type'     => 'mysql',
        'host'     => $cfg['dbhost'] ?? '',
        'database' => $cfg['dbname'] ?? '',
        'username' => $cfg['dbuser'] ?? '',
        'password' => $cfg['dbpwd'] ?? '',
        'charset'  => 'utf8mb4',
        'error'    => PDO::ERRMODE_EXCEPTION,
    ];
    if (!empty($cfg['dbport'])) {
        $options['port'] = (int)$cfg['dbport'];
    }
    return new \Medoo\Medoo($options);
}

function nuo_table_exists($db, string $table): bool
{
    try {
        $stmt = $db->query('SHOW TABLES LIKE ' . $db->quote($table));
        return $stmt && $stmt->fetch(PDO::FETCH_NUM) !== false;
    } catch (Throwable $e) {
        return false;
    }
}

function nuo_db_error(Throwable $e): array
{
    $driverCode = ($e instanceof PDOException && isset($e->errorInfo[1]))
        ? $e->errorInfo[1]
        : $e->getCode();

    // Medoo 连接失败时会 new PDOException($message)，errorInfo 会丢失，从消息里补 [1045] 这类错误码
    if (empty($driverCode) || (string)$driverCode === '0') {
        if (preg_match('/\[(\d{3,5})\]/', $e->getMessage(), $match)) {
            $driverCode = (int)$match[1];
        }
    }

    return ['code' => $driverCode, 'message' => $e->getMessage()];
}

function nuo_import_sql($db, string $file, int &$ok, int &$fail, array &$errors): void
{
    $ok = 0;
    $fail = 0;
    if (!file_exists($file)) {
        $fail++;
        $errors[] = basename($file) . ' 不存在';
        return;
    }
    $fh = fopen($file, 'rb');
    if ($fh === false) {
        $fail++;
        $errors[] = basename($file) . ' 无法读取';
        return;
    }
    $buffer = '';
    while (($line = fgets($fh)) !== false) {
        $buffer .= $line;
        if (substr(rtrim($line), -1) !== ';') {
            continue;
        }
        $statement = trim($buffer);
        $buffer = '';
        if ($statement === '') {
            continue;
        }
        try {
            $db->query($statement);
            $ok++;
        } catch (Throwable $e) {
            $fail++;
            if (count($errors) < 10) {
                $errors[] = $e->getMessage();
            }
        }
    }
    fclose($fh);
}

function render_db_form(array $form, array $errors = []): void
{
    if ($errors) {
        echo '<div class="alert alert-error"><strong>配置未通过：</strong><ul>';
        foreach ($errors as $error) {
            echo '<li>' . h($error) . '</li>';
        }
        echo '</ul></div>';
    }
    ?>
    <form method="post" action="?do=3" class="form">
        <div class="grid">
            <label class="field">
                <span>数据库地址</span>
                <input type="text" name="db_host" value="<?= h($form['dbhost']) ?>" placeholder="127.0.0.1" required>
            </label>
            <label class="field">
                <span>端口</span>
                <input type="number" name="db_port" value="<?= h($form['dbport']) ?>" min="1" max="65535" placeholder="3306" required>
            </label>
            <label class="field">
                <span>用户名</span>
                <input type="text" name="db_user" value="<?= h($form['dbuser']) ?>" placeholder="aboutme" required>
            </label>
            <label class="field">
                <span>密码</span>
                <input type="password" name="db_pwd" value="" placeholder="数据库密码" autocomplete="new-password" required>
            </label>
            <label class="field field-wide">
                <span>数据库名</span>
                <input type="text" name="db_name" value="<?= h($form['dbname']) ?>" placeholder="aboutme" required>
            </label>
        </div>
        <div class="actions">
            <a class="btn btn-ghost" href="?do=1">上一步</a>
            <button class="btn btn-primary" type="submit">保存并检测连接</button>
        </div>
        <?php if (file_exists(__DIR__ . '/../nuoyis_about/config.php')): ?>
            <p class="hint">已有 config.php？可以 <a href="?do=3&amp;jump=1">跳过填写直接检测</a>。</p>
        <?php endif; ?>
    </form>
    <?php
}

$step = $installed ? 4 : (in_array($do, ['0', '1'], true) ? 1 : ($do === '2' ? 2 : (in_array($do, ['3', '4'], true) ? 3 : 4)));
$pageTitle = 'aboutme 安装向导';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?></title>
<style>
:root {
    color-scheme: light;
    --bg: #0f172a;
    --card: #ffffff;
    --text: #1f2937;
    --muted: #6b7280;
    --line: #e5e7eb;
    --primary: #2563eb;
    --primary-dark: #1d4ed8;
    --success: #059669;
    --danger: #dc2626;
    --warning: #d97706;
}
* { box-sizing: border-box; }
body {
    margin: 0;
    min-height: 100vh;
    padding: 32px 16px 48px;
    background: radial-gradient(circle at top left, #1e3a8a 0, var(--bg) 45%, #020617 100%);
    color: var(--text);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Microsoft YaHei", Roboto, sans-serif;
    line-height: 1.6;
}
.shell { width: 100%; max-width: 860px; margin: 0 auto; }
.brand { color: #e2e8f0; margin-bottom: 22px; }
.brand h1 { margin: 0 0 6px; font-size: 26px; letter-spacing: .5px; }
.brand p { margin: 0; color: #94a3b8; font-size: 14px; }
.steps {
    display: flex; gap: 8px; list-style: none; padding: 0; margin: 0 0 18px;
    counter-reset: step;
}
.steps li {
    flex: 1; padding: 9px 10px; border-radius: 10px; background: rgba(255,255,255,.08);
    color: #cbd5e1; font-size: 13px; text-align: center; border: 1px solid rgba(255,255,255,.08);
}
.steps li::before { counter-increment: step; content: counter(step) ". "; opacity: .7; }
.steps li.active { background: #dbeafe; color: #1e3a8a; border-color: #bfdbfe; font-weight: 600; }
.steps li.done { background: rgba(5,150,105,.18); color: #6ee7b7; border-color: rgba(5,150,105,.35); }
.card {
    background: var(--card); border-radius: 18px; padding: 28px;
    box-shadow: 0 24px 70px rgba(2, 6, 23, .45); border: 1px solid rgba(148,163,184,.18);
}
.card h2 { margin: 0 0 14px; font-size: 21px; }
.card h3 { margin: 22px 0 8px; font-size: 16px; }
.card p { margin: 8px 0; color: #374151; }
.muted { color: var(--muted); font-size: 14px; }
.alert { border-radius: 12px; padding: 12px 14px; margin: 14px 0; font-size: 14px; border: 1px solid; }
.alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
.alert-error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
.alert-warning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.alert ul { margin: 6px 0 0; padding-left: 20px; }
.table { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 14px; }
.table th, .table td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
.table th { color: var(--muted); font-weight: 600; }
.badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; }
.badge-ok { background: #ecfdf5; color: var(--success); }
.badge-bad { background: #fef2f2; color: var(--danger); }
.badge-warn { background: #fffbeb; color: var(--warning); }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.field { display: flex; flex-direction: column; gap: 5px; font-size: 14px; }
.field-wide { grid-column: 1 / -1; }
.field span { color: #374151; font-weight: 600; }
input {
    width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 9px;
    font-size: 14px; color: var(--text); background: #f8fafc; outline: none;
}
input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,.15); background: #fff; }
.actions { display: flex; justify-content: space-between; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 10px 18px; border-radius: 9px; border: 1px solid transparent;
    font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer;
    transition: background .15s, border-color .15s, color .15s;
}
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { background: var(--primary-dark); }
.btn-ghost { background: #f8fafc; color: #334155; border-color: #cbd5e1; }
.btn-ghost:hover { background: #f1f5f9; }
.btn-danger { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
.hint { color: var(--muted); font-size: 13px; margin-top: 14px; }
.hint a, .card a { color: var(--primary); }
code { background: #f1f5f9; border-radius: 5px; padding: 1px 5px; font-size: 13px; }
.footer { color: #64748b; text-align: center; font-size: 12px; margin-top: 18px; }
@media (max-width: 620px) {
    body { padding-top: 18px; }
    .card { padding: 20px; }
    .grid { grid-template-columns: 1fr; }
    .steps { flex-wrap: wrap; }
    .steps li { flex: 1 1 45%; }
}
</style>
</head>
<body>
<main class="shell">
    <header class="brand">
        <h1>aboutme 安装向导</h1>
        <p>诺依阁的个人介绍 · PHP <?= h(PHP_VERSION) ?> · 自包含安装程序</p>
    </header>

    <ol class="steps">
        <li class="<?= $step === 1 ? 'active' : ($step > 1 ? 'done' : '') ?>">环境检查</li>
        <li class="<?= $step === 2 ? 'active' : ($step > 2 ? 'done' : '') ?>">数据库配置</li>
        <li class="<?= $step === 3 ? 'active' : ($step > 3 ? 'done' : '') ?>">导入数据</li>
        <li class="<?= $step === 4 ? 'active' : '' ?>">完成</li>
    </ol>

    <section class="card">
        <?php if ($installed && $do === '0'): ?>
            <h2>已经安装过了</h2>
            <div class="alert alert-warning">
                检测到 <code>install/install.lock</code>。如需重新安装，请先删除该文件。
            </div>
            <p>你可以直接访问站点，或进入登录页。</p>
            <div class="actions">
                <a class="btn btn-primary" href="../">进入首页</a>
                <a class="btn btn-ghost" href="../login/">登录页</a>
            </div>

        <?php elseif ($do === '0'): ?>
            <h2>开始之前</h2>
            <p>这个向导会完成四件事：检查运行环境、保存数据库配置、创建数据表、导入 IP 归属地库。</p>
            <h3>你需要准备</h3>
            <ul>
                <li>PHP 8.0+（推荐 8.3+），启用 <code>pdo_mysql</code>、<code>mbstring</code></li>
                <li>一个可用的 MySQL 5.7+ / 8.x 或 MariaDB 数据库</li>
                <li><code>nuoyis_about/</code> 与 <code>install/</code> 目录可写</li>
            </ul>
            <p class="muted">安装会导入约 34MB 的 IP 归属地库，耗时通常几秒到几十秒，请勿中途关闭页面。</p>
            <div class="actions">
                <span></span>
                <a class="btn btn-primary" href="?do=1">开始检查环境</a>
            </div>

        <?php elseif ($do === '1'): ?>
            <?php
            $checks = [
                ['PHP 版本', PHP_VERSION, version_compare(PHP_VERSION, '8.0.0', '>='), '需要 8.0+，推荐 8.3+'],
                ['pdo_mysql 扩展', extension_loaded('pdo_mysql') ? '已启用' : '未启用', extension_loaded('pdo_mysql'), '用于连接 MySQL/MariaDB'],
                ['mbstring 扩展', extension_loaded('mbstring') ? '已启用' : '未启用', extension_loaded('mbstring'), 'Parsedown 渲染中文需要'],
                ['Medoo 依赖', file_exists($vendorFile) ? '已找到' : '缺失', file_exists($vendorFile), 'vendor/medoo/Medoo.php'],
                ['配置目录可写', is_writable(__DIR__ . '/../nuoyis_about') ? '可写' : '不可写', is_writable(__DIR__ . '/../nuoyis_about'), '安装器要写入 config.php'],
                ['内容目录可写', is_writable(__DIR__ . '/../nuoyis_about/nuoyis-web-md') ? '可写' : '不可写', is_writable(__DIR__ . '/../nuoyis_about/nuoyis-web-md'), '后台编辑栏目要写入 Markdown'],
                ['安装目录可写', is_writable(__DIR__) ? '可写' : '不可写', is_writable(__DIR__), '安装完成要写入 install.lock'],
            ];
            $canContinue = true;
            foreach ($checks as $check) {
                if (!$check[2]) {
                    $canContinue = false;
                }
            }
            ?>
            <h2>环境检查</h2>
            <table class="table">
                <thead><tr><th>项目</th><th>当前</th><th>说明</th><th>状态</th></tr></thead>
                <tbody>
                <?php foreach ($checks as $check): ?>
                    <tr>
                        <td><?= h($check[0]) ?></td>
                        <td><?= h($check[1]) ?></td>
                        <td class="muted"><?= h($check[3]) ?></td>
                        <td><span class="badge <?= $check[2] ? 'badge-ok' : 'badge-bad' ?>"><?= $check[2] ? '通过' : '需处理' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (!$canContinue): ?>
                <div class="alert alert-error">有未通过的项目，请先处理后再继续。</div>
            <?php endif; ?>
            <div class="actions">
                <a class="btn btn-ghost" href="?do=0">返回</a>
                <?php if ($canContinue): ?>
                    <a class="btn btn-primary" href="?do=2">下一步：填写数据库</a>
                <?php endif; ?>
            </div>

        <?php elseif ($do === '2'): ?>
            <h2>数据库配置</h2>
            <p class="muted">填写数据库连接信息，保存后会立即测试连接；配置写入 <code>nuoyis_about/config.php</code>。</p>
            <?php render_db_form($form); ?>

        <?php elseif ($do === '3'): ?>
            <h2>保存并检测连接</h2>
            <?php
            $errors = [];
            $formErrors = [];
            $connected = false;
            $saved = false;
            $hasTables = false;
            $justJump = isset($_GET['jump']);

            if ($isPost) {
                $form = [
                    'dbhost' => trim((string)($_POST['db_host'] ?? '')),
                    'dbport' => trim((string)($_POST['db_port'] ?? '3306')),
                    'dbuser' => trim((string)($_POST['db_user'] ?? '')),
                    'dbpwd'  => (string)($_POST['db_pwd'] ?? ''),
                    'dbname' => trim((string)($_POST['db_name'] ?? '')),
                ];
                foreach ($form as $key => $value) {
                    if ($value === '') {
                        $formErrors[] = '请填写所有数据库字段';
                        break;
                    }
                }
                if (!ctype_digit($form['dbport']) || (int)$form['dbport'] < 1 || (int)$form['dbport'] > 65535) {
                    $formErrors[] = '端口必须是 1-65535 的数字';
                }
            } elseif (!$justJump) {
                $formErrors[] = '请先填写数据库配置';
            }

            if (!$formErrors) {
                try {
                    $con = nuo_medoo($form);
                    $connected = true;
                } catch (Throwable $e) {
                    $errors[] = nuo_db_error($e);
                }
            }

            if ($connected && $isPost) {
                $configContent = "<?php\n// aboutme 数据库配置（由安装器生成）\n\$yudbconfig = " . var_export($form, true) . ";\n";
                if (@file_put_contents($configFile, $configContent) === false) {
                    $errors[] = ['code' => 'write', 'message' => '写入 config.php 失败，请检查 nuoyis_about/ 目录权限'];
                } else {
                    $saved = true;
                    $hasTables = nuo_table_exists($con, 'yuip');
                }
            }

            if ($justJump && $connected) {
                $saved = true;
                $hasTables = nuo_table_exists($con, 'yuip');
            }
            ?>

            <?php if ($formErrors): ?>
                <?php render_db_form($form, $formErrors); ?>

            <?php elseif ($errors): ?>
                <?php $error = $errors[0]; ?>
                <div class="alert alert-error">
                    <strong>连接数据库失败</strong><br>
                    错误码：<?= h($error['code']) ?><br>
                    <?= h($error['message']) ?>
                    <?php if ((string)$error['code'] === '2002'): ?><br>提示：数据库地址或端口不正确。<?php endif; ?>
                    <?php if ((string)$error['code'] === '1045'): ?><br>提示：用户名或密码不正确。<?php endif; ?>
                    <?php if ((string)$error['code'] === '1049'): ?><br>提示：数据库不存在，请先创建数据库。<?php endif; ?>
                </div>
                <?php render_db_form($form, []); ?>

            <?php elseif ($saved): ?>
                <div class="alert alert-success">数据库连接成功，配置已保存到 <code>nuoyis_about/config.php</code>。</div>
                <?php if ($hasTables): ?>
                    <div class="alert alert-warning">检测到 <code>yuip</code> 表已存在，系统可能已经安装过。</div>
                    <div class="actions">
                        <a class="btn btn-ghost" href="?do=6">跳过安装</a>
                        <a class="btn btn-danger" href="?do=4" onclick="return confirm('全新安装会清空现有数据表，确定继续？')">强制全新安装</a>
                    </div>
                <?php else: ?>
                    <p>下一步将创建数据表，并导入 IP 归属地库。</p>
                    <div class="actions">
                        <a class="btn btn-ghost" href="?do=2">修改配置</a>
                        <a class="btn btn-primary" href="?do=4">创建数据表</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($do === '4'): ?>
            <h2>创建数据表并导入数据</h2>
            <?php
            if (!file_exists($configFile)) {
                echo '<div class="alert alert-error">还没有 config.php，请先完成数据库配置。</div>';
                echo '<div class="actions"><a class="btn btn-primary" href="?do=2">去填写</a></div>';
            } else {
                include $configFile;
                $importError = null;
                try {
                    $con = nuo_medoo($yudbconfig);
                } catch (Throwable $e) {
                    $importError = nuo_db_error($e);
                }

                if ($importError !== null) {
                    echo '<div class="alert alert-error">连接数据库失败：' . h($importError['message']) . '</div>';
                    echo '<div class="actions"><a class="btn btn-ghost" href="?do=2">返回修改配置</a></div>';
                } else {
                    $results = [];
                    $totalOk = 0;
                    $totalFail = 0;
                    $allErrors = [];
                    foreach ([
                        'install.sql' => __DIR__ . '/install.sql',
                        'xwipadress.sql' => __DIR__ . '/../xwipadress.sql',
                    ] as $label => $file) {
                        $ok = 0;
                        $fail = 0;
                        $fileErrors = [];
                        nuo_import_sql($con, $file, $ok, $fail, $fileErrors);
                        $results[] = ['label' => $label, 'ok' => $ok, 'fail' => $fail, 'errors' => $fileErrors];
                        $totalOk += $ok;
                        $totalFail += $fail;
                        $allErrors = array_merge($allErrors, $fileErrors);
                    }
                    ?>
                    <table class="table">
                        <thead><tr><th>数据包</th><th>成功</th><th>失败</th></tr></thead>
                        <tbody>
                        <?php foreach ($results as $result): ?>
                            <tr>
                                <td><?= h($result['label']) ?></td>
                                <td><?= h($result['ok']) ?></td>
                                <td><?= h($result['fail']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($totalFail === 0): ?>
                        <div class="alert alert-success">全部导入成功：共 <?= h($totalOk) ?> 句 SQL。</div>
                        <div class="actions">
                            <span></span>
                            <a class="btn btn-primary" href="?do=5">下一步：完成安装</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-error">
                            导入完成，但有 <?= h($totalFail) ?> 句失败。<br>
                            请检查数据库权限、MySQL 版本或错误信息后重试。
                        </div>
                        <?php if ($allErrors): ?>
                            <pre class="hint" style="white-space:pre-wrap;max-height:220px;overflow:auto;"><?= h(implode("\n", $allErrors)) ?></pre>
                        <?php endif; ?>
                        <div class="actions">
                            <a class="btn btn-ghost" href="?do=2">返回配置</a>
                            <a class="btn btn-primary" href="?do=4">重试导入</a>
                        </div>
                    <?php endif; ?>
                    <?php
                }
            }
            ?>

        <?php elseif ($do === '5' || $do === '6'): ?>
            <h2>设置后台账号并完成安装</h2>
            <?php
            $ready = false;
            $lockError = '';
            if (!file_exists($configFile)) {
                $lockError = '还没有 config.php，请先完成数据库配置。';
            } else {
                include $configFile;
                try {
                    $lockDb = nuo_medoo($yudbconfig);
                    $ready = nuo_table_exists($lockDb, 'yuip') && nuo_table_exists($lockDb, 'zdclose');
                    if (!$ready) {
                        $lockError = '数据表不完整，请先执行一次「创建数据表」。';
                    }
                } catch (Throwable $e) {
                    $lockError = '连接数据库失败：' . $e->getMessage();
                }
            }

            if (!$ready) {
                echo '<div class="alert alert-error">' . h($lockError) . '</div>';
                echo '<div class="actions"><a class="btn btn-primary" href="?do=4">去创建数据表</a></div>';
            } else {
                $adminUser = 'admin';
                $adminError = '';
                $finished = false;

                if ($isPost && ($_POST['action'] ?? '') === 'admin') {
                    $adminUser = trim((string)($_POST['admin_user'] ?? ''));
                    $adminPwd = (string)($_POST['admin_pwd'] ?? '');
                    $adminConfirm = (string)($_POST['admin_pwd_confirm'] ?? '');
                    if (!preg_match('/^[A-Za-z0-9_.-]{1,32}$/', $adminUser)) {
                        $adminError = '后台用户名只能使用字母、数字、点、下划线、短横线，长度 1-32。';
                    } elseif (strlen($adminPwd) < 8) {
                        $adminError = '后台密码至少 8 位。';
                    } elseif (!hash_equals($adminPwd, $adminConfirm)) {
                        $adminError = '两次输入的后台密码不一致。';
                    } else {
                        try {
                            $lockDb->update('yudb', [
                                'user'     => $adminUser,
                                'password' => password_hash($adminPwd, PASSWORD_DEFAULT),
                            ], ['id' => 1]);
                            $finished = true;
                        } catch (Throwable $e) {
                            $adminError = '写入后台账号失败：' . $e->getMessage();
                        }
                    }
                }

                if ($finished) {
                    $lockOk = @file_put_contents($lockFile, '安装锁') !== false;
                    if (!$lockOk) {
                        echo '<div class="alert alert-warning">后台账号已设置，但 install.lock 写入失败，请手动在 install/ 目录新建 install.lock 文件。</div>';
                    } else {
                        echo '<div class="alert alert-success">后台账号「' . h($adminUser) . '」已设置，install/install.lock 已写入，安装完成。</div>';
                    }
                    ?>
                    <p>现在可以登录后台管理访问数据与栏目内容。</p>
                    <div class="actions">
                        <a class="btn btn-ghost" href="../">进入首页</a>
                        <a class="btn btn-primary" href="../admin/">进入后台</a>
                    </div>
                    <p class="hint">建议删除或重命名 <code>install/</code> 目录，避免被再次访问。</p>
                    <?php
                } else {
                    if ($adminError !== '') {
                        echo '<div class="alert alert-error">' . h($adminError) . '</div>';
                    }
                    ?>
                    <div class="alert alert-warning">
                        安装最后一步必须设置后台账号和密码；不完成这一步不会写入 <code>install.lock</code>，站点仍处于未安装状态。
                    </div>
                    <form method="post" action="?do=<?= h($do) ?>" class="form">
                        <div class="grid">
                            <label class="field">
                                <span>后台用户名</span>
                                <input type="text" name="admin_user" value="<?= h($adminUser) ?>" pattern="[A-Za-z0-9_.-]{1,32}" required>
                            </label>
                            <label class="field">
                                <span>后台密码（至少 8 位）</span>
                                <input type="password" name="admin_pwd" autocomplete="new-password" required>
                            </label>
                            <label class="field field-wide">
                                <span>确认后台密码</span>
                                <input type="password" name="admin_pwd_confirm" autocomplete="new-password" required>
                            </label>
                        </div>
                        <input type="hidden" name="action" value="admin">
                        <div class="actions">
                            <a class="btn btn-ghost" href="?do=4">上一步</a>
                            <button class="btn btn-primary" type="submit">保存账号并完成安装</button>
                        </div>
                    </form>
                    <?php
                }
            }
            ?>

        <?php else: ?>
            <h2>未知步骤</h2>
            <p>参数不正确，请从第一步重新开始。</p>
            <div class="actions"><a class="btn btn-primary" href="?do=1">重新开始</a></div>
        <?php endif; ?>
    </section>

    <p class="footer">aboutme installer · 数据仅写入你自己的数据库</p>
</main>
</body>
</html>
