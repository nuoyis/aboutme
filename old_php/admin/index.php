<?php
require_once __DIR__ . '/_core.php';
admin_require_login();

function admin_scalar($db, string $sql, array $params = []): int
{
    try {
        $stmt = $db->query($sql, $params);
        return $stmt ? (int)$stmt->fetchColumn() : 0;
    } catch (Throwable $e) {
        return 0;
    }
}

$todayStart = date('Y-m-d 00:00:00');
$todayEnd   = date('Y-m-d 00:00:00', strtotime('+1 day'));
$yesterdayStart = date('Y-m-d 00:00:00', strtotime('-1 day'));
$weekStart  = date('Y-m-d 00:00:00', strtotime('-6 days'));
$monthStart = date('Y-m-d 00:00:00', strtotime('-29 days'));

$total     = admin_scalar($db, 'SELECT COUNT(*) FROM `yuip`');
$unique    = admin_scalar($db, 'SELECT COUNT(DISTINCT `ip`) FROM `yuip`');
$today     = admin_scalar($db, 'SELECT COUNT(*) FROM `yuip` WHERE `add_time` >= :start AND `add_time` < :end', [':start' => $todayStart, ':end' => $todayEnd]);
$yesterday = admin_scalar($db, 'SELECT COUNT(*) FROM `yuip` WHERE `add_time` >= :start AND `add_time` < :end', [':start' => $yesterdayStart, ':end' => $todayStart]);
$week      = admin_scalar($db, 'SELECT COUNT(*) FROM `yuip` WHERE `add_time` >= :start', [':start' => $weekStart]);
$month     = admin_scalar($db, 'SELECT COUNT(*) FROM `yuip` WHERE `add_time` >= :start', [':start' => $monthStart]);

$hourly = array_fill(0, 24, 0);
try {
    $stmt = $db->query(
        'SELECT HOUR(`add_time`) AS h, COUNT(*) AS c FROM `yuip` WHERE `add_time` >= :start AND `add_time` < :end GROUP BY HOUR(`add_time`)',
        [':start' => $todayStart, ':end' => $todayEnd]
    );
    foreach ($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [] as $row) {
        $hourly[(int)$row['h']] = (int)$row['c'];
    }
} catch (Throwable $e) {
    // 统计失败时保持全 0
}

try {
    $recentStmt = $db->query('SELECT `ip`, `froms`, `system`, `browser`, `pageview`, `add_time` FROM `yuip` ORDER BY `id` DESC LIMIT 15');
    $recent = $recentStmt ? $recentStmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $recent = [];
}

try {
    $pagesStmt = $db->query('SELECT `pageview`, COUNT(*) AS c FROM `yuip` GROUP BY `pageview` ORDER BY c DESC LIMIT 8');
    $topPages = $pagesStmt ? $pagesStmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $topPages = [];
}

$maxHourly = max(1, max($hourly));
admin_header('数据概览', 'index.php');
?>
<div class="grid">
    <div class="stat"><span>总访问</span><strong><?= admin_h($total) ?></strong></div>
    <div class="stat"><span>独立 IP</span><strong><?= admin_h($unique) ?></strong></div>
    <div class="stat"><span>今日访问</span><strong><?= admin_h($today) ?></strong><span class="muted">昨日 <?= admin_h($yesterday) ?></span></div>
    <div class="stat"><span>近 7 天</span><strong><?= admin_h($week) ?></strong><span class="muted">近 30 天 <?= admin_h($month) ?></span></div>
</div>

<div class="card">
    <h2>今日 24 小时访问</h2>
    <?php if (array_sum($hourly) === 0): ?>
        <p class="muted">今天还没有访客记录。</p>
    <?php else: ?>
        <div class="chart">
            <?php for ($hour = 0; $hour < 24; $hour++): ?>
                <?php $height = 4 + round($hourly[$hour] / $maxHourly * 100); ?>
                <div class="bar" title="<?= $hour ?> 点：<?= admin_h($hourly[$hour]) ?> 次">
                    <i style="height:<?= admin_h($height) ?>%"></i>
                    <span><?= $hour ?></span>
                </div>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>最近访问</h2>
    <?php if (!$recent): ?>
        <p class="muted">暂无访客记录。</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>时间</th><th>IP</th><th>归属地</th><th>系统 / 浏览器</th><th>页面</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $visit): ?>
                <tr>
                    <td><?= admin_h($visit['add_time'] ?? '') ?></td>
                    <td><?= admin_h($visit['ip'] ?? '') ?></td>
                    <td><?= admin_h($visit['froms'] ?? '') ?></td>
                    <td><?= admin_h(trim(($visit['system'] ?? '') . ' / ' . ($visit['browser'] ?? ''))) ?></td>
                    <td><?= admin_h($visit['pageview'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2>访问最多的页面</h2>
    <?php if (!$topPages): ?>
        <p class="muted">暂无数据。</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>页面</th><th>次数</th></tr></thead>
            <tbody>
            <?php foreach ($topPages as $page): ?>
                <tr>
                    <td><?= admin_h($page['pageview'] ?? '') ?></td>
                    <td><?= admin_h($page['c'] ?? 0) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>