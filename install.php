<?php
/**
 * FMEA 系統初始化安裝程式
 * 訪問此頁面來建立資料庫
 */

require_once __DIR__ . '/config.php';

$message = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 初始化資料庫
        $db = getDb();
        
        // 插入範例資料（如果需要的話）
        $count = $db->query('SELECT COUNT(*) FROM fmea')->fetchColumn();
        
        if ($count == 0) {
            $stmt = $db->prepare("
                INSERT INTO fmea (create_date, machine_type, failure_mode, failure_effect, severity, occurrence, detection, cause, countermeasure, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                date('Y-m-d'),
                '範例機種A',
                '馬達異常振動',
                '影響產品品質，可能造成客訴',
                7, 4, 5,
                '軸承受損',
                '更換軸承並調整平衡',
                '追蹤中'
            ]);
            
            $message = '資料庫初始化成功！已建立 ' . ($db->query('SELECT COUNT(*) FROM fmea')->fetchColumn()) . ' 筆資料。';
        } else {
            $message = '資料庫已經存在，共有 ' . $count . ' 筆資料。';
        }
        
        // 建立一個示範用的已結案案例
        $closed = $db->query("SELECT COUNT(*) FROM fmea WHERE status = '已結案'")->fetchColumn();
        if ($closed == 0) {
            $stmt = $db->prepare("
                INSERT INTO fmea (create_date, machine_type, failure_mode, failure_effect, severity, occurrence, detection, cause, countermeasure, countermeasure_date, tracking, close_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                date('Y-m-d', strtotime('-30 days')),
                '範例機種B',
                '潤滑油滲漏',
                '設備保養困難',
                4, 2, 3,
                '密封件老化',
                '更換全部密封件',
                date('Y-m-d', strtotime('-20 days')),
                '更換完成，確認無滲漏',
                date('Y-m-d', strtotime('-10 days')),
                '已結案'
            ]);
            
            $message .= ' 已新增 1 筆範例已結案資料。';
        }
        
    } catch (Exception $e) {
        $error = true;
        $message = '初始化失敗: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FMEA 系統安裝</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; width: 90%; text-align: center; }
        h1 { color: #2c3e50; margin-bottom: 1rem; }
        p { color: #666; line-height: 1.6; margin-bottom: 1.5rem; }
        .message { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        button { background: #3498db; color: white; border: none; padding: 0.75rem 2rem; border-radius: 4px; font-size: 1rem; cursor: pointer; }
        button:hover { background: #2980b9; }
        a { color: #3498db; }
    </style>
</head>
<body>
    <div class="container">
        <h1>FMEA 維護系統</h1>
        
        <?php if ($message): ?>
        <div class="message <?php echo $error ? 'error' : 'success'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        
        <p>
            此系統用於維護 FMEA（失效模式與影響分析）記錄。<br>
            包含：失效模式、嚴重度(S)、發生率(O)、偵測率(D)、RPN 計算等功能。
        </p>
        
        <?php if (!file_exists(__DIR__ . '/fmea.db')): ?>
        <form method="post">
            <button type="submit">初始化資料庫</button>
        </form>
        <?php else: ?>
        <p>資料庫已就緒</p>
        <a href="index.php"><button type="button">前往 FMEA 系統</button></a>
        <?php endif; ?>
    </div>
</body>
</html>
