<?php
/**
 * 資料庫清理腳本 - 移除重複的機種資料
 */

require_once __DIR__ . '/config.php';

$db = getDb();
$message = '';
$errors = [];

echo "<!DOCTYPE html>";
echo "<html><head><meta charset='UTF-8'><title>資料庫清理</title>";
echo "<style>body{font-family:sans-serif;padding:2rem;max-width:800px;margin:0 auto;}";
echo ".ok{color:green;}.error{color:red;}.info{background:#e7f3ff;padding:1rem;margin:1rem 0;border-radius:4px;}";
echo "table{border-collapse:collapse;width:100%;}th,td{border:1px solid #ddd;padding:0.5rem;text-align:left;}";
echo "button{padding:0.5rem 1rem;background:#dc3545;color:white;border:none;border-radius:4px;cursor:pointer;}";
echo "</style></head><body>";
echo "<h1>資料庫清理</h1>";

// 檢查重複
echo "<h2>1. 檢查 machines 表格</h2>";
$dupCheck = $db->query("
    SELECT name, COUNT(*) as cnt, GROUP_CONCAT(id) as ids 
    FROM machines 
    GROUP BY name 
    HAVING COUNT(*) > 1
")->fetchAll();

if (empty($dupCheck)) {
    echo "<p class='ok'>沒有發現重複的機種名稱</p>";
} else {
    echo "<p class='error'>發現重複資料：</p>";
    echo "<table><tr><th>名稱</th><th>數量</th><th>ID清單</th></tr>";
    foreach ($dupCheck as $d) {
        echo "<tr><td>{$d['name']}</td><td>{$d['cnt']}</td><td>{$d['ids']}</td></tr>";
    }
    echo "</table>";
}

// 檢查所有 machines
echo "<h2>2. 所有機種資料</h2>";
$machines = $db->query("SELECT * FROM machines ORDER BY id")->fetchAll();
echo "<table><tr><th>ID</th><th>名稱</th><th>描述</th><th>FMEA筆數</th></tr>";
foreach ($machines as $m) {
    $cnt = $db->prepare("SELECT COUNT(*) FROM fmea WHERE machine_id = ?")->execute([$m['id']]);
    $cnt = $db->query("SELECT COUNT(*) FROM fmea WHERE machine_id = " . $db->quote($m['id']))->fetchColumn();
    echo "<tr><td>{$m['id']}</td><td>{$m['name']}</td><td>{$m['description']}</td><td>{$cnt}</td></tr>";
}
echo "</table>";

// 執行清理
if (isset($_POST['cleanup'])) {
    echo "<h2>3. 清理結果</h2>";
    
    try {
        $db->beginTransaction();
        
        // 找出重複的機種（保留 ID 最小的那筆）
        $duplicates = $db->query("
            SELECT name, MIN(id) as keep_id, GROUP_CONCAT(id) as all_ids
            FROM machines 
            GROUP BY name 
            HAVING COUNT(*) > 1
        ")->fetchAll();
        
        foreach ($duplicates as $dup) {
            $ids = explode(',', $dup['all_ids']);
            $keep = $dup['keep_id'];
            $delete = array_filter($ids, fn($id) => $id != $keep);
            
            foreach ($delete as $del_id) {
                // 檢查是否有 FMEA 關聯
                $fmeaCount = $db->prepare("SELECT COUNT(*) FROM fmea WHERE machine_id = ?")->execute([$del_id]);
                $fmeaCount = $db->query("SELECT COUNT(*) FROM fmea WHERE machine_id = " . $db->quote($del_id))->fetchColumn();
                
                if ($fmeaCount > 0) {
                    // 有關聯的 FMEA，需要轉移或刪除
                    echo "<p class='info'>ID {$del_id} ({$dup['name']}) 有 {$fmeaCount} 筆記錄，將更新為保留 ID {$keep}</p>";
                    
                    // 將關聯的 FMEA 轉移到保留的 ID
                    $db->prepare("UPDATE fmea SET machine_id = ? WHERE machine_id = ?")->execute([$keep, $del_id]);
                }
                
                // 刪除重複的記錄
                $db->prepare("DELETE FROM machines WHERE id = ?")->execute([$del_id]);
                echo "<p class='ok'>已刪除重複：ID {$del_id} ({$dup['name']})</p>";
            }
        }
        
        $db->commit();
        echo "<p class='ok'>清理完成！</p>";
        
    } catch (Exception $e) {
        $db->rollBack();
        echo "<p class='error'>清理失敗：" . $e->getMessage() . "</p>";
    }
}

// 清理按鈕
echo "<h2>4. 執行清理</h2>";
echo "<form method='post'><button type='submit' name='cleanup'>移除重複資料</button></form>";

echo "<hr><p><a href='index.php'>返回 FMEA 系統</a></p>";
echo "</body></html>";
