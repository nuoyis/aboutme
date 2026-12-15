<?php
/**
 * Vue 版可选后端：返回站点栏目、Markdown 渲染结果与访客信息。
 * 前端配置未启用或请求失败时会回退到静态内容。
 */
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$configFile = dirname(__DIR__) . '/nuoyis_about/config.php';
$lockFile = dirname(__DIR__) . '/install/install.lock';
if (!is_file($configFile) || !is_file($lockFile)) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'not_installed', 'sections' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once dirname(__DIR__) . '/nuoyis_about/define.php';

try {
    $ipInfo = [
        'ip'      => $ip,
        'froms'   => $froms,
        'add_time'=> $time,
        'system'  => $os,
        'browser' => $broswer,
    ];

    $pageview = '/';
    if (isset($_GET['page']) && is_string($_GET['page'])) {
        $pageview = trim($_GET['page']);
    } elseif (!empty($_SERVER['HTTP_REFERER'])) {
        $pageview = (string)$_SERVER['HTTP_REFERER'];
    }
    $pageview = mb_substr($pageview, 0, 200);
    $sourceLink = mb_substr((string)($_SERVER['HTTP_REFERER'] ?? $url), 0, 1000);

    nuo_record_visit($db, [
        'ip'          => $ip,
        'froms'       => $froms,
        'add_time'    => $time,
        'system'      => $os,
        'browser'     => $broswer,
        'pageview'    => $pageview,
        'source_link' => $sourceLink,
    ]);

    $web = [];
    try {
        $row = $db->get('yudb', '*', ['id' => 1]);
        if (is_array($row)) {
            $web = $row;
        }
    } catch (Throwable $e) {
        // 配置读取失败时返回空站点信息，不影响栏目内容
    }

    $sections = nuo_load_site_sections($ipInfo, false);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'           => true,
        'source'       => 'php',
        'generated_at' => date('c'),
        'site'         => [
            'author'      => $web['authorname'] ?? '',
            'title'       => $web['title2'] ?? '',
            'keywords'    => $web['Keywords'] ?? '',
            'description' => $web['description'] ?? '',
        ],
        'visitor'      => $ipInfo,
        'sections'     => $sections,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'server_error', 'sections' => []], JSON_UNESCAPED_UNICODE);
}
