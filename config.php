<?php
/**
 * FMEA 維護系統 - 組態設定
 */

define('DB_PATH', __DIR__ . '/fmea.db');
define('DB_INIT_SQL', __DIR__ . '/init.sql');
define('BACKUP_DIR', __DIR__ . '/backup');
define('BACKUP_KEEP_DAYS', 7);

function getDb(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        if (!file_exists(DB_PATH)) {
            initDatabase();
        }
        
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        // 自動檢查並新增缺失的資料表
        ensureTables($pdo);
    }
    
    return $pdo;
}

/**
 * 確保必要的資料表存在（自動遷移）
 */
function ensureTables(PDO $db): void {
    // 檢查 logs 資料表
    $result = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='logs'");
    if (!$result->fetch()) {
        $db->exec('CREATE TABLE logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            log_time DATETIME DEFAULT CURRENT_TIMESTAMP,
            action TEXT NOT NULL,
            target_table TEXT NOT NULL,
            target_id INTEGER,
            user_ip TEXT,
            details TEXT
        )');
        $db->exec('CREATE INDEX idx_logs_time ON logs(log_time DESC)');
        $db->exec('CREATE INDEX idx_logs_table ON logs(target_table)');
    }
}

function initDatabase(): void {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = file_get_contents(DB_INIT_SQL);
    $db->exec($sql);
}

function jsonResponse(mixed $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requireMethod(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }
}

function getJsonInput(): array {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

/**
 * 取得所有機種清單
 */
function getMachines(): array {
    $db = getDb();
    return $db->query('SELECT * FROM machines ORDER BY name')->fetchAll();
}

/**
 * 取得單一機種
 */
function getMachine(int $id): ?array {
    $db = getDb();
    $stmt = $db->prepare('SELECT * FROM machines WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * 檢查機種是否已被使用
 */
function isMachineInUse(int $id): int {
    $db = getDb();
    $stmt = $db->prepare('SELECT COUNT(*) FROM fmea WHERE machine_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

/**
 * 寫入 CRUD 操作日誌
 */
function writeLog(string $action, string $targetTable, ?int $targetId = null, ?array $details = null): void {
    try {
        $db = getDb();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $db->prepare('INSERT INTO logs (action, target_table, target_id, user_ip, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$action, $targetTable, $targetId, $ip, $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null]);
    } catch (Exception $e) {
        // 日誌寫入失敗不影響主操作
        error_log('writeLog failed: ' . $e->getMessage());
    }
}

/**
 * 執行資料庫備份
 * - 檢查今日是否已有備份，若無則建立
 * - 刪除超過保留天數的舊備份
 */
function runBackup(): array {
    $result = ['created' => false, 'deleted' => [], 'error' => null];
    
    // 確保備份目錄存在
    if (!is_dir(BACKUP_DIR)) {
        mkdir(BACKUP_DIR, 0755, true);
    }
    
    $today = date('Ymd');
    $backupFile = BACKUP_DIR . '/fmea.sql.backup-' . $today;
    
    // 檢查今日備份
    if (!file_exists($backupFile)) {
        try {
            $db = getDb();
            
            // 產生 SQL 備份
            $backup = "-- FMEA 資料庫備份\n";
            $backup .= "-- 時間: " . date('Y-m-d H:i:s') . "\n\n";
            
            // 取得資料表結構
            $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
            
            while ($tableName = $tables->fetchColumn()) {
                // 取得建立表格語句
                $create = $db->query("SELECT sql FROM sqlite_master WHERE name = '$tableName'");
                $createSql = $create->fetchColumn();
                
                if ($createSql) {
                    $backup .= "\n-- \n-- 資料表結構: $tableName\n-- \n";
                    $backup .= "$createSql;\n\n";
                }
                
                // 取得資料
                $rows = $db->query("SELECT * FROM $tableName");
                $columns = [];
                
                // 取得欄位名稱 - 使用 PRAGMA 替代 getColumnMeta
                $pragma = $db->query("PRAGMA table_info($tableName)");
                while ($col = $pragma->fetch(PDO::FETCH_ASSOC)) {
                    $columns[] = $col['name'];
                }
                
                if (count($columns) > 0) {
                    $backup .= "-- $tableName 資料\n";
                    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                        $values = [];
                        foreach ($columns as $col) {
                            $val = $row[$col];
                            if ($val === null) {
                                $values[] = 'NULL';
                            } else {
                                $values[] = "'" . str_replace("'", "''", $val) . "'";
                            }
                        }
                        $backup .= "INSERT INTO $tableName (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $backup .= "\n";
                }
            }
            
            // 寫入備份檔案
            file_put_contents($backupFile, $backup);
            $result['created'] = true;
            $result['backup_file'] = $backupFile;
            
        } catch (Exception $e) {
            $result['error'] = '備份失敗: ' . $e->getMessage();
        }
    } else {
        $result['skipped'] = true;
        $result['message'] = '今日備份已存在';
    }
    
    // 刪除舊備份
    $cutoff = date('Ymd', strtotime('-' . BACKUP_KEEP_DAYS . ' days'));
    $files = glob(BACKUP_DIR . '/fmea.sql.backup-*');
    
    foreach ($files as $file) {
        $filename = basename($file);
        // 擷取日期部分: fmea.sql.backup-20260324
        if (preg_match('/backup-(\d{8})$/', $filename, $matches)) {
            $fileDate = $matches[1];
            if ($fileDate < $cutoff) {
                if (unlink($file)) {
                    $result['deleted'][] = $filename;
                }
            }
        }
    }
    
    return $result;
}

/**
 * 取得備份檔案列表
 */
function getBackupList(): array {
    if (!is_dir(BACKUP_DIR)) {
        return [];
    }
    
    $files = glob(BACKUP_DIR . '/fmea.sql.backup-*');
    $list = [];
    
    foreach ($files as $file) {
        $filename = basename($file);
        if (preg_match('/backup-(\d{4})(\d{2})(\d{2})$/', $filename, $matches)) {
            $list[] = [
                'filename' => $filename,
                'path' => $file,
                'date' => $matches[1] . '-' . $matches[2] . '-' . $matches[3],
                'size' => filesize($file),
                'modified' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }
    }
    
    // 按日期排序（新的在前）
    usort($list, fn($a, $b) => strcmp($b['date'], $a['date']));
    
    return $list;
}
