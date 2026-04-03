<?php
/**
 * FMEA 維護系統 - 備份管理頁面
 */

require_once __DIR__ . '/config.php';

$message = '';
$messageType = 'success';

// 執行手動備份
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'manual_backup') {
    $result = runBackup();
    if ($result['error']) {
        $message = $result['error'];
        $messageType = 'error';
    } else if ($result['created']) {
        $message = '備份已建立：' . basename($result['backup_file']);
    } else {
        $message = $result['message'] ?? '今日備份已存在';
    }
}

// 執行刪除備份
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_backup') {
    $filename = basename($_POST['filename'] ?? '');
    $filepath = BACKUP_DIR . '/' . $filename;
    
    if (file_exists($filepath)) {
        if (unlink($filepath)) {
            $message = '已刪除：' . $filename;
        } else {
            $message = '刪除失敗';
            $messageType = 'error';
        }
    }
}

// 取得備份列表
$backupList = getBackupList();
$today = date('Y-m-d');
$hasTodayBackup = false;
foreach ($backupList as $b) {
    if ($b['date'] === $today) {
        $hasTodayBackup = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>備份管理 - FMEA 系統</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; font-size: 14px; }
        
        .header { background: #2c3e50; color: white; padding: 0.75rem 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; }
        .header h1 { font-size: 1.25rem; }
        .header a { color: white; text-decoration: none; background: #3498db; padding: 0.4rem 0.75rem; border-radius: 4px; font-size: 0.9rem; }
        
        .main { padding: 1rem; max-width: 1000px; margin: 0 auto; }
        
        .card { background: white; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card h2 { color: #2c3e50; margin-bottom: 0.75rem; font-size: 1rem; border-bottom: 2px solid #3498db; padding-bottom: 0.5rem; }
        
        .message { padding: 0.75rem; border-radius: 4px; margin-bottom: 0.75rem; font-size: 0.9rem; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        
        .info-box { background: #e7f3ff; padding: 0.75rem; border-radius: 4px; margin-bottom: 0.75rem; font-size: 0.9rem; }
        .info-box strong { color: #0056b3; }
        
        .backup-status { display: flex; gap: 0.75rem; margin-bottom: 0.75rem; flex-wrap: wrap; }
        .status-item { background: #f8f9fa; padding: 0.75rem; border-radius: 4px; flex: 1; min-width: 140px; text-align: center; }
        .status-item .label { font-size: 0.8rem; color: #666; }
        .status-item .value { font-size: 1.25rem; font-weight: bold; color: #2c3e50; }
        .status-item.today .value { color: #28a745; }
        .status-item.old .value { color: #dc3545; }
        
        button { padding: 0.4rem 0.75rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 0.9rem; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.8rem; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 0.75rem; font-size: 0.85rem; }
        th, td { padding: 0.5rem; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #34495e; color: white; white-space: nowrap; }
        tr:hover { background: #f8f9fa; }
        tr.today { background: #d4edda; }
        
        .badge { padding: 0.15rem 0.4rem; border-radius: 4px; font-size: 0.75rem; }
        .badge.today { background: #28a745; color: white; }
        .badge.old { background: #dc3545; color: white; }
        
        .empty { text-align: center; padding: 1.5rem; color: #999; }
        
        .actions { display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 0.75rem; flex-wrap: wrap; }
        
        /* Responsive - Mobile */
        @media (max-width: 768px) {
            body { font-size: 13px; }
            .header { padding: 0.5rem 0.75rem; }
            .header h1 { font-size: 1.1rem; }
            .main { padding: 0.5rem; }
            .card { padding: 0.75rem; margin-bottom: 0.75rem; }
            .backup-status { flex-direction: column; }
            .status-item { min-width: auto; }
            table { display: block; overflow-x: auto; white-space: nowrap; }
            .actions { flex-direction: column; }
            .actions button { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>備份管理</h1>
        <a href="index.php">返回 FMEA 系統</a>
    </div>
    
    <div class="main">
        <?php if ($message): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        
        <!-- 狀態概覽 -->
        <div class="card">
            <h2>備份狀態</h2>
            <div class="backup-status">
                <div class="status-item">
                    <div class="label">保留天數</div>
                    <div class="value"><?php echo BACKUP_KEEP_DAYS; ?> 天</div>
                </div>
                <div class="status-item <?php echo $hasTodayBackup ? 'today' : 'old'; ?>">
                    <div class="label">今日備份</div>
                    <div class="value"><?php echo $hasTodayBackup ? '已建立' : '未建立'; ?></div>
                </div>
                <div class="status-item">
                    <div class="label">備份總數</div>
                    <div class="value"><?php echo count($backupList); ?> 筆</div>
                </div>
            </div>
            
            <div class="info-box">
                <strong>自動備份：</strong>每次開啟 FMEA 主頁時，系統會自動檢查並建立今日備份（若尚未建立），並刪除超過 <?php echo BACKUP_KEEP_DAYS; ?> 天的舊備份。<br>
                <strong>備份位置：</strong><?php echo BACKUP_DIR; ?>
            </div>
            
            <form method="post">
                <input type="hidden" name="action" value="manual_backup">
                <div class="actions">
                    <button type="submit" class="btn-primary">立即備份</button>
                </div>
            </form>
        </div>
        
        <!-- 備份列表 -->
        <div class="card">
            <h2>備份檔案列表</h2>
            
            <?php if (empty($backupList)): ?>
            <div class="empty">尚無備份檔案</div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>檔案名稱</th>
                        <th>大小</th>
                        <th>建立時間</th>
                        <th>狀態</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($backupList as $b): 
                        $isToday = $b['date'] === $today;
                    ?>
                    <tr class="<?php echo $isToday ? 'today' : ''; ?>">
                        <td><strong><?php echo $b['date']; ?></strong></td>
                        <td><code><?php echo htmlspecialchars($b['filename']); ?></code></td>
                        <td><?php echo number_format($b['size']); ?> 位元組</td>
                        <td><?php echo $b['modified']; ?></td>
                        <td>
                            <?php if ($isToday): ?>
                            <span class="badge today">今日</span>
                            <?php else: ?>
                            <span class="badge old"><?php echo (strtotime($today) - strtotime($b['date'])) / 86400; ?> 天前</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="delete_backup">
                                <input type="hidden" name="filename" value="<?php echo htmlspecialchars($b['filename']); ?>">
                                <button type="submit" class="btn-danger btn-sm" onclick="return confirm('確定要刪除這個備份嗎？')">刪除</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
