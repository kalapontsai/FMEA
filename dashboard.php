<?php
/**
 * FMEA Dashboard
 */
require_once __DIR__ . '/config.php';

$db = getDb();

$total         = $db->query("SELECT COUNT(*) FROM fmea")->fetchColumn();
$tracking      = $db->query("SELECT COUNT(*) FROM fmea WHERE status='追蹤中'")->fetchColumn();
$closed        = $db->query("SELECT COUNT(*) FROM fmea WHERE status='已結案'")->fetchColumn();
$highRisk      = $db->query("SELECT COUNT(*) FROM fmea WHERE severity * occurrence * detection >= 100")->fetchColumn();
$avgRpn        = $db->query("SELECT ROUND(AVG(severity * occurrence * detection),1) FROM fmea")->fetchColumn();
$improvedCount = $db->query("SELECT COUNT(*) FROM fmea WHERE improved_rpn IS NOT NULL")->fetchColumn();
$avgImpRpn     = $db->query("SELECT ROUND(AVG(improved_rpn),1) FROM fmea WHERE improved_rpn IS NOT NULL")->fetchColumn();

$rpnAll = $db->query("SELECT severity * occurrence * detection as rpn FROM fmea")->fetchAll(PDO::FETCH_COLUMN);
$r1=$r2=$r3=$r4=0;
foreach ($rpnAll as $v) {
    if ($v <= 50) $r1++;
    elseif ($v <= 100) $r2++;
    elseif ($v <= 200) $r3++;
    else $r4++;
}

$sevDist = $db->query("SELECT severity, COUNT(*) as cnt FROM fmea GROUP BY severity ORDER BY severity")->fetchAll();
$occDist = $db->query("SELECT occurrence, COUNT(*) as cnt FROM fmea GROUP BY occurrence ORDER BY occurrence")->fetchAll();
$detDist = $db->query("SELECT detection, COUNT(*) as cnt FROM fmea GROUP BY detection ORDER BY detection")->fetchAll();

$top10 = $db->query("
    SELECT f.*, m.name as machine_name, s.name as station_name,
           f.severity * f.occurrence * f.detection as rpn
    FROM fmea f
    LEFT JOIN machines m ON f.machine_id = m.id
    LEFT JOIN stations s ON f.station_id = s.id
    ORDER BY rpn DESC LIMIT 10
")->fetchAll();

$stationRpn = $db->query("
    SELECT s.name as station, COUNT(*) as cnt,
           ROUND(AVG(f.severity * f.occurrence * f.detection),1) as avg_rpn,
           SUM(CASE WHEN f.severity * f.occurrence * f.detection >= 100 THEN 1 ELSE 0 END) as high_cnt
    FROM fmea f LEFT JOIN stations s ON f.station_id = s.id
    WHERE f.station_id IS NOT NULL GROUP BY f.station_id ORDER BY avg_rpn DESC
")->fetchAll();

$stationStatus = $db->query("
    SELECT s.name as station,
           SUM(CASE WHEN f.status='追蹤中' THEN 1 ELSE 0 END) as tracking,
           SUM(CASE WHEN f.status='已結案' THEN 1 ELSE 0 END) as closed
    FROM fmea f LEFT JOIN stations s ON f.station_id = s.id
    WHERE f.station_id IS NOT NULL GROUP BY f.station_id
")->fetchAll();

$detType = $db->query("
    SELECT
        SUM(CASE WHEN detection >= 7 THEN 1 ELSE 0 END) as detect_heavy,
        SUM(CASE WHEN detection >= 4 AND detection <= 6 THEN 1 ELSE 0 END) as detect_mid,
        SUM(CASE WHEN detection <= 3 THEN 1 ELSE 0 END) as detect_light
    FROM fmea
")->fetch(PDO::FETCH_ASSOC);

$trendMonthly = $db->query("
    SELECT substr(create_date,1,7) as month, COUNT(*) as cnt,
           ROUND(AVG(severity * occurrence * detection),1) as avg_rpn
    FROM fmea GROUP BY month ORDER BY month
")->fetchAll();

$beforeAfter = $db->query("
    SELECT COUNT(*) as cnt,
           ROUND(AVG(severity * occurrence * detection),1) as avg_before,
           ROUND(AVG(improved_rpn),1) as avg_after,
           ROUND(AVG((severity * occurrence * detection) - improved_rpn),1) as avg_reduction
    FROM fmea WHERE improved_rpn IS NOT NULL
")->fetch(PDO::FETCH_ASSOC);

$cause5m1e = $db->query("SELECT cause FROM fmea WHERE cause != '' AND cause IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
$mmap = [
    'Man'=>['安裝','固定','加工','操作','人為','組立','貼附','充填','鎖','校正','調整','人力','人員'],
    'Machine'=>['機器','設備','工具','治具','刀具','壓縮機','風扇','馬達','感測器','管路','毛細管','蒸發器','冷凝器','幫浦','風機'],
    'Material'=>['材料','塑膠','橡膠','金屬','保麗龍','膠條','塗層','原料','塑料','發泡','添加劑'],
    'Method'=>['方法','製程','參數','設定','焊接','抽真空','冷媒','潤滑','黏合','流量','壓力','溫度','速度'],
    'Environment'=>['灰塵','溫度','濕度','UV','水氣','氣候','異物','污染'],
];
$counts5m = ['Man'=>0,'Machine'=>0,'Material'=>0,'Method'=>0,'Environment'=>0,'Other'=>0];
foreach ($cause5m1e as $cause) {
    $found = false;
    foreach ($mmap as $k => $kw) {
        foreach ($kw as $w) {
            if (mb_strpos($cause, $w) !== false) { $counts5m[$k]++; $found = true; break 2; }
        }
    }
    if (!$found) $counts5m['Other']++;
}
$total5m = array_sum($counts5m);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FMEA Dashboard</title>
<link rel="stylesheet" href="style.css?v=1775197574">
<!-- dashboard styles moved to style.css -->
</head>
<body>

<nav class="nav-sidebar">
    <div class="nav-sidebar-header">
        <h1>FMEA Dashboard</h1>
        <a href="index.php">← 回 FMEA</a>
        <a href="machines.php">機種管理</a>
        <a href="stations.php">工站維護</a>
    </div>
    <div class="nav-section-label">概覽</div>
    <a class="nav-item active" data-page="overview" onclick="showPage('overview')">總覽</a>
    <a class="nav-item" data-page="station" onclick="showPage('station')">工站分析</a>
    <a class="nav-item" data-page="trend" onclick="showPage('trend')">趨勢</a>
</nav>

<div class="main-content">
<div class="container">

<!-- ===== Overview ===== -->
<div class="page active" id="page-overview">
    <div class="page-header">
        <h1>風險總覽</h1>
        <p>所有機種 FMEA 風險指標</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">總筆數</div>
            <div class="stat-value text-primary"><?php echo $total; ?></div>
            <div class="stat-sub">FMEA 記錄</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">追蹤中</div>
            <div class="stat-value text-warning"><?php echo $tracking; ?></div>
            <div class="stat-sub">待改善</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">已結案</div>
            <div class="stat-value text-success"><?php echo $closed; ?></div>
            <div class="stat-sub">已完成</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">高風險</div>
            <div class="stat-value text-danger"><?php echo $highRisk; ?></div>
            <div class="stat-sub">RPN &ge; 100</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">平均 RPN</div>
            <div class="stat-value text-warning"><?php echo ($avgRpn !== null && $avgRpn !== false) ? $avgRpn : '-'; ?></div>
            <div class="stat-sub">S &times; O &times; D</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">已改善</div>
            <div class="stat-value text-success"><?php echo $improvedCount; ?></div>
            <div class="stat-sub">改善後均: <?php echo ($avgImpRpn !== null && $avgImpRpn !== false) ? $avgImpRpn : '-'; ?></div>
        </div>
    </div>

    <?php if ($total == 0): ?>
    <div class="card"><div class="card-body"><div class="table-empty">尚無 FMEA 資料，請先新增記錄。</div></div></div>
    <?php else: ?>

    <div class="section-title">RPN 分佈</div>
    <div class="card">
        <div class="card-body">
            <div class="bar-chart">
                <?php
                $pct = function($n) use ($total) { return $total > 0 ? round($n / $total * 100) : 0; };
                ?>
                <div class="bar-row">
                    <div class="bar-label">低 (1-50)</div>
                    <div class="bar-track"><div class="bar-fill bg-success" style="width:<?php echo $pct($r1); ?>%"></div></div>
                    <div class="bar-value"><?php echo $r1; ?></div>
                </div>
                <div class="bar-row">
                    <div class="bar-label">中 (51-100)</div>
                    <div class="bar-track"><div class="bar-fill bg-warning" style="width:<?php echo $pct($r2); ?>%"></div></div>
                    <div class="bar-value"><?php echo $r2; ?></div>
                </div>
                <div class="bar-row">
                    <div class="bar-label">高 (101-200)</div>
                    <div class="bar-track"><div class="bar-fill bg-warning" style="width:<?php echo $pct($r3); ?>%;opacity:0.7"></div></div>
                    <div class="bar-value"><?php echo $r3; ?></div>
                </div>
                <div class="bar-row">
                    <div class="bar-label">極高 (&gt;200)</div>
                    <div class="bar-track"><div class="bar-fill bg-danger" style="width:<?php echo $pct($r4); ?>%"></div></div>
                    <div class="bar-value"><?php echo $r4; ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3>S / O / D 分佈</h3></div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">
                    <div>
                        <div class="text-sm text-muted mb-2">嚴重度 (S)</div>
                        <?php foreach ($sevDist as $d): ?>
                        <div class="bar-row mb-2">
                            <div class="bar-label" style="width:28px">S<?php echo $d['severity']; ?></div>
                            <div class="bar-track"><div class="bar-fill bg-danger" style="width:<?php echo $pct($d['cnt']); ?>%"></div></div>
                            <div class="bar-value"><?php echo $d['cnt']; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <div class="text-sm text-muted mb-2">發生率 (O)</div>
                        <?php foreach ($occDist as $d): ?>
                        <div class="bar-row mb-2">
                            <div class="bar-label" style="width:28px">O<?php echo $d['occurrence']; ?></div>
                            <div class="bar-track"><div class="bar-fill bg-primary" style="width:<?php echo $pct($d['cnt']); ?>%"></div></div>
                            <div class="bar-value"><?php echo $d['cnt']; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <div class="text-sm text-muted mb-2">偵測率 (D)</div>
                        <?php foreach ($detDist as $d): ?>
                        <div class="bar-row mb-2">
                            <div class="bar-label" style="width:28px">D<?php echo $d['detection']; ?></div>
                            <div class="bar-track"><div class="bar-fill bg-success" style="width:<?php echo $pct($d['cnt']); ?>%"></div></div>
                            <div class="bar-value"><?php echo $d['cnt']; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>改善成效</h3></div>
            <div class="card-body">
                <?php if ($beforeAfter && $beforeAfter['cnt'] > 0): ?>
                <div style="display:grid;grid-template-columns:1fr auto 1fr;gap:1rem;align-items:center;text-align:center;">
                    <div>
                        <div style="font-size:2rem;font-weight:700;color:var(--danger)"><?php echo $beforeAfter['avg_before']; ?></div>
                        <div class="text-sm text-muted">改善前</div>
                    </div>
                    <div style="font-size:1.5rem;color:var(--danger)">&rarr;</div>
                    <div>
                        <div style="font-size:2rem;font-weight:700;color:var(--success)"><?php echo ($beforeAfter['avg_after'] !== null && $beforeAfter['avg_after'] !== false) ? $beforeAfter['avg_after'] : '-'; ?></div>
                        <div class="text-sm text-muted">改善後</div>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <span class="badge badge-success">平均降低 <?php echo ($beforeAfter['avg_reduction'] !== null && $beforeAfter['avg_reduction'] !== false) ? $beforeAfter['avg_reduction'] : '-'; ?> (<?php echo $beforeAfter['cnt']; ?> 筆)</span>
                </div>
                <?php else: ?>
                <div class="table-empty">尚無改善後資料</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="section-title">Top 10 高風險</div>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>ID</th><th>機種</th><th>工站</th><th>失效模式</th><th>S</th><th>O</th><th>D</th><th>RPN</th><th>狀態</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($top10 as $row):
                        $rpn = intval($row['rpn']);
                        if ($rpn >= 200) $cls = 'badge-danger';
                        elseif ($rpn >= 100) $cls = 'badge-warning';
                        else $cls = 'badge-success';
                        $statusCls = ($row['status'] === '已結案') ? 'badge-success' : 'badge-warning';
                        $stationName = isset($row['station_name']) ? htmlspecialchars($row['station_name']) : '-';
                        $machineName = isset($row['machine_name']) ? htmlspecialchars($row['machine_name']) : '-';
                    ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $machineName; ?></td>
                        <td class="cell-text"><?php echo $stationName; ?></td>
                        <td class="cell-text"><?php echo htmlspecialchars($row['failure_mode']); ?></td>
                        <td><?php echo $row['severity']; ?></td>
                        <td><?php echo $row['occurrence']; ?></td>
                        <td><?php echo $row['detection']; ?></td>
                        <td><span class="badge <?php echo $cls; ?>"><?php echo $rpn; ?></span></td>
                        <td><span class="badge <?php echo $statusCls; ?>"><?php echo $row['status']; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ===== Station ===== -->
<div class="page" id="page-station">
    <div class="page-header">
        <h1>工站分析</h1>
        <p>依工站檢視風險分佈</p>
    </div>

    <?php if (empty($stationRpn)): ?>
    <div class="card"><div class="card-body"><div class="table-empty">尚無工站資料</div></div></div>
    <?php else: ?>
    <div class="card">
        <div class="card-header"><h3>工站平均 RPN</h3></div>
        <div class="card-body">
            <div class="bar-chart">
                <?php
                $maxAvg = 0;
                foreach ($stationRpn as $s) {
                    $v = floatval($s['avg_rpn']);
                    if ($v > $maxAvg) $maxAvg = $v;
                }
                foreach ($stationRpn as $s):
                    $v = floatval($s['avg_rpn']);
                    $w = $maxAvg > 0 ? round($v / $maxAvg * 100) : 0;
                    if ($v >= 100) $cls = 'bg-danger';
                    elseif ($v >= 50) $cls = 'bg-warning';
                    else $cls = 'bg-success';
                ?>
                <div class="bar-row">
                    <div class="bar-label" title="<?php echo htmlspecialchars($s['station']); ?>"><?php echo htmlspecialchars($s['station']); ?></div>
                    <div class="bar-track"><div class="bar-fill <?php echo $cls; ?>" style="width:<?php echo $w; ?>%"></div></div>
                    <div class="bar-value"><?php echo $s['avg_rpn']; ?> (<?php echo $s['cnt']; ?>)</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3>工站 &times; 狀態</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>工站</th><th>追蹤中</th><th>已結案</th></tr></thead>
                    <tbody>
                        <?php foreach ($stationStatus as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['station']); ?></td>
                            <td><span class="badge badge-warning"><?php echo $s['tracking']; ?></span></td>
                            <td><span class="badge badge-success"><?php echo $s['closed']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Detection Type 分佈</h3></div>
            <div class="card-body">
                <div class="bar-chart">
                    <div class="bar-row">
                        <div class="bar-label">檢出型 (D&ge;7)</div>
                        <div class="bar-track"><div class="bar-fill bg-danger" style="width:<?php echo $pct($detType['detect_heavy']); ?>%"></div></div>
                        <div class="bar-value"><?php echo $detType['detect_heavy']; ?></div>
                    </div>
                    <div class="bar-row">
                        <div class="bar-label">混合型 (4-6)</div>
                        <div class="bar-track"><div class="bar-fill bg-warning" style="width:<?php echo $pct($detType['detect_mid']); ?>%"></div></div>
                        <div class="bar-value"><?php echo $detType['detect_mid']; ?></div>
                    </div>
                    <div class="bar-row">
                        <div class="bar-label">預防型 (D&le;3)</div>
                        <div class="bar-track"><div class="bar-fill bg-success" style="width:<?php echo $pct($detType['detect_light']); ?>%"></div></div>
                        <div class="bar-value"><?php echo $detType['detect_light']; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($total5m > 0): ?>
    <div class="section-title">5M1E 原因分類</div>
    <div class="card">
        <div class="card-body">
            <div class="bar-chart">
                <?php
                $max5m = max($counts5m);
                $colors5m = ['Man'=>'bg-primary','Machine'=>'bg-primary','Material'=>'bg-warning','Method'=>'bg-warning','Environment'=>'bg-success','Other'=>'bg-primary'];
                foreach ($counts5m as $k => $v):
                    if ($v == 0) continue;
                    $w = $max5m > 0 ? round($v / $max5m * 100) : 0;
                ?>
                <div class="bar-row">
                    <div class="bar-label"><?php echo $k; ?></div>
                    <div class="bar-track"><div class="bar-fill <?php echo $colors5m[$k]; ?>" style="width:<?php echo $w; ?>%"></div></div>
                    <div class="bar-value"><?php echo $v; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ===== Trend ===== -->
<div class="page" id="page-trend">
    <div class="page-header">
        <h1>趨勢分析</h1>
        <p>每月新增與 RPN 變化</p>
    </div>

    <?php if (empty($trendMonthly)): ?>
    <div class="card"><div class="card-body"><div class="table-empty">尚無趨勢資料</div></div></div>
    <?php else: ?>
    <div class="card">
        <div class="card-header"><h3>每月新增筆數</h3></div>
        <div class="card-body">
            <?php
            $maxCnt = 0;
            foreach ($trendMonthly as $m) {
                $v = intval($m['cnt']);
                if ($v > $maxCnt) $maxCnt = $v;
            }
            foreach ($trendMonthly as $m):
                $w = $maxCnt > 0 ? round(intval($m['cnt']) / $maxCnt * 100) : 0;
            ?>
            <div class="bar-row mb-3">
                <div class="bar-label" style="width:70px"><?php echo $m['month']; ?></div>
                <div class="bar-track"><div class="bar-fill bg-primary" style="width:<?php echo $w; ?>%"></div></div>
                <div class="bar-value"><?php echo $m['cnt']; ?> 筆</div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

</div>
</div>

<script>
function showPage(pageId) {
    var pages = document.querySelectorAll('.page');
    for (var i = 0; i < pages.length; i++) { pages[i].classList.remove('active'); }
    var navs = document.querySelectorAll('.nav-item');
    for (var i = 0; i < navs.length; i++) { navs[i].classList.remove('active'); }
    var t = document.getElementById('page-' + pageId);
    if (t) t.classList.add('active');
    for (var i = 0; i < navs.length; i++) {
        if (navs[i].getAttribute('data-page') === pageId) navs[i].classList.add('active');
    }
}
</script>

</body>
</html>
