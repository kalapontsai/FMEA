<?php
/**
 * FMEA API - 關聯式資料庫版本
 * 2026-04-03 更新：新增 station_id, improved_s/o/d/rpn, stations 端點
 */

require_once __DIR__ . '/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$db = getDb();
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/fmea/api.php', '', $path);


// 路由：/
if ($path === '' || $path === '/') {
    switch ($method) {
        case 'GET':
            $id = $_GET['id'] ?? null;
            
            if ($id) {
                // 單筆資料（含機種與工站名稱）
                $stmt = $db->prepare('
                    SELECT f.*, m.name as machine_name, s.name as station_name
                    FROM fmea f
                    LEFT JOIN machines m ON f.machine_id = m.id
                    LEFT JOIN stations s ON f.station_id = s.id
                    WHERE f.id = ?
                ');
                $stmt->execute([$id]);
                $row = $stmt->fetch();
                if ($row) {
                    $row['rpn'] = ($row['severity'] ?? 1) * ($row['occurrence'] ?? 1) * ($row['detection'] ?? 1);
                    $row['improved_rpn'] = ($row['improved_s'] ?? 0) > 0
                        ? $row['improved_s'] * $row['improved_o'] * $row['improved_d']
                        : null;
                }
                jsonResponse($row ?: ['error' => 'Not found'], $row ? 200 : 404);
            } else {
                // 所有資料（含 JOIN）
                $status = $_GET['status'] ?? null;
                $machineId = $_GET['machine_id'] ?? null;
                $stationId = $_GET['station_id'] ?? null;
                $sort = $_GET['sort'] ?? 'create_date';
                $dir = $_GET['dir'] ?? 'desc';
                
                // 允許的排序欄位
                $allowedSorts = ['id','create_date','machine_id','station_id','severity','occurrence','detection','status','rpn'];
                if (!in_array($sort, $allowedSorts)) $sort = 'create_date';
                $dir = in_array(strtolower($dir), ['asc','desc']) ? strtolower($dir) : 'desc';
                
                $sql = 'SELECT f.*, m.name as machine_name, s.name as station_name,
                        f.severity * f.occurrence * f.detection as rpn
                        FROM fmea f
                        LEFT JOIN machines m ON f.machine_id = m.id
                        LEFT JOIN stations s ON f.station_id = s.id
                        WHERE 1=1';
                $params = [];
                
                if ($status) {
                    $sql .= ' AND f.status = ?';
                    $params[] = $status;
                }
                if ($machineId) {
                    $sql .= ' AND f.machine_id = ?';
                    $params[] = $machineId;
                }
                if ($stationId) {
                    $sql .= ' AND f.station_id = ?';
                    $params[] = $stationId;
                }
                
                // 安全：rpn 排序時使用計算後的欄位別名
                if ($sort === 'rpn') {
                    $sql .= ' ORDER BY rpn ' . $dir . ', f.id DESC';
                } else {
                    $sql .= ' ORDER BY f.' . $sort . ' ' . $dir . ', f.id DESC';
                }
                
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt->fetchAll();
                
                // 計算 RPN
                foreach ($rows as &$row) {
                    $row['rpn'] = ($row['severity'] ?? 1) * ($row['occurrence'] ?? 1) * ($row['detection'] ?? 1);
                    $row['improved_rpn'] = ($row['improved_s'] ?? 0) > 0
                        ? $row['improved_s'] * $row['improved_o'] * $row['improved_d']
                        : null;
                }
                
                jsonResponse($rows);
            }
            break;
            
        case 'POST':
            requireMethod('POST');
            $data = getJsonInput();
            
            // 驗證必填欄位
            if (empty($data['machine_id']) || empty($data['failure_mode'])) {
                jsonResponse(['error' => '缺少必填欄位: 機種ID、失效模式'], 400);
            }
            
            // 檢查機種是否存在
            $machine = getMachine($data['machine_id']);
            if (!$machine) {
                jsonResponse(['error' => '指定的機種不存在'], 400);
            }
            
            // 檢查工站是否存在（如果有的話）
            if (!empty($data['station_id'])) {
                $station = $db->prepare('SELECT id FROM stations WHERE id = ?')->execute([$data['station_id']]);
                if (!$db->query('SELECT id FROM stations WHERE id = ' . intval($data['station_id']))->fetch()) {
                    jsonResponse(['error' => '指定的工站不存在'], 400);
                }
            }
            
            // 計算 improved_rpn
            $improvedRpn = null;
            if (!empty($data['improved_s']) && !empty($data['improved_o']) && !empty($data['improved_d'])) {
                $improvedRpn = intval($data['improved_s']) * intval($data['improved_o']) * intval($data['improved_d']);
            }
            
            $stmt = $db->prepare("
                INSERT INTO fmea (
                    create_date, machine_id, station_id, failure_mode, failure_effect,
                    severity, occurrence, detection,
                    improved_s, improved_o, improved_d, improved_rpn,
                    cause, countermeasure, countermeasure_date, tracking, status, remark
                ) VALUES (
                    :create_date, :machine_id, :station_id, :failure_mode, :failure_effect,
                    :severity, :occurrence, :detection,
                    :improved_s, :improved_o, :improved_d, :improved_rpn,
                    :cause, :countermeasure, :countermeasure_date, :tracking, :status, :remark
                )
            ");
            
            $stmt->execute([
                'create_date' => $data['create_date'] ?? date('Y-m-d'),
                'machine_id' => $data['machine_id'],
                'station_id' => $data['station_id'] ?? null,
                'failure_mode' => $data['failure_mode'],
                'failure_effect' => $data['failure_effect'] ?? '',
                'severity' => $data['severity'] ?? 1,
                'occurrence' => $data['occurrence'] ?? 1,
                'detection' => $data['detection'] ?? 1,
                'improved_s' => $data['improved_s'] ?? null,
                'improved_o' => $data['improved_o'] ?? null,
                'improved_d' => $data['improved_d'] ?? null,
                'improved_rpn' => $improvedRpn,
                'cause' => $data['cause'] ?? '',
                'countermeasure' => $data['countermeasure'] ?? '',
                'countermeasure_date' => $data['countermeasure_date'] ?? null,
                'tracking' => $data['tracking'] ?? '',
                'status' => $data['status'] ?? '追蹤中',
                'remark' => $data['remark'] ?? ''
            ]);
            
            $newId = $db->lastInsertId();
            writeLog('CREATE', 'fmea', $newId, ['machine_id' => $data['machine_id'], 'failure_mode' => $data['failure_mode']]);
            jsonResponse(['id' => $newId, 'message' => '新增成功']);
            break;
            
        case 'PUT':
            requireMethod('PUT');
            $data = getJsonInput();
            
            if (empty($data['id'])) {
                jsonResponse(['error' => '缺少 ID'], 400);
            }
            
            // 檢查機種是否存在（如果變更了）
            if (!empty($data['machine_id'])) {
                $machine = getMachine($data['machine_id']);
                if (!$machine) {
                    jsonResponse(['error' => '指定的機種不存在'], 400);
                }
            }
            
            // 檢查工站是否存在（如果有的話）
            if (!empty($data['station_id'])) {
                if (!$db->query('SELECT id FROM stations WHERE id = ' . intval($data['station_id']))->fetch()) {
                    jsonResponse(['error' => '指定的工站不存在'], 400);
                }
            }
            
            // 重新計算 improved_rpn
            if (isset($data['improved_s']) || isset($data['improved_o']) || isset($data['improved_d'])) {
                $data['improved_rpn'] = null;
            }
            
            $id = $data['id'];
            unset($data['id'], $data['created_at'], $data['updated_at'], $data['machine_name'], $data['station_name'], $data['rpn']);
            
            $fields = array_keys($data);
            $setClause = implode(', ', array_map(fn($f) => "$f = :$f", $fields));
            $data['id'] = $id;
            
            $stmt = $db->prepare("UPDATE fmea SET $setClause, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt->execute($data);
            
            writeLog('UPDATE', 'fmea', $id, $data);
            jsonResponse(['message' => '更新成功']);
            break;
            
        case 'DELETE':
            requireMethod('DELETE');
            $id = $_GET['id'] ?? null;
            
            if (!$id) {
                jsonResponse(['error' => '缺少 ID'], 400);
            }
            
            // 取得刪除前的資料
            $stmt = $db->prepare('SELECT * FROM fmea WHERE id = ?');
            $stmt->execute([$id]);
            $deleted = $stmt->fetch();
            
            $stmt = $db->prepare('DELETE FROM fmea WHERE id = ?');
            $stmt->execute([$id]);
            
            writeLog('DELETE', 'fmea', $id, $deleted);
            jsonResponse(['message' => '刪除成功']);
            break;
    }
}

// 遷移：新增 sort_id 欄位（已由 stations.php 處理，api.php 只確保讀取出排序）
// 本 block 已停用，確保 routes 正常運行

// 路由：/machines
elseif ($path === '/machines') {
    switch ($method) {
        case 'GET':
            $machines = getMachines();
            
            foreach ($machines as &$m) {
                $m['fmea_count'] = $db->query('SELECT COUNT(*) FROM fmea WHERE machine_id = ' . intval($m['id']))->fetchColumn();
                $m['tracking_count'] = $db->query("SELECT COUNT(*) FROM fmea WHERE machine_id = " . intval($m['id']) . " AND status = '追蹤中'")->fetchColumn();
                $m['closed_count'] = $db->query("SELECT COUNT(*) FROM fmea WHERE machine_id = " . intval($m['id']) . " AND status = '已結案'")->fetchColumn();
                $m['high_risk_count'] = $db->query('SELECT COUNT(*) FROM fmea WHERE machine_id = ' . intval($m['id']) . ' AND severity * occurrence * detection >= 100')->fetchColumn();
            }
            
            jsonResponse($machines);
            break;
            
        case 'POST':
            $data = getJsonInput();
            
            if (empty($data['name'])) {
                jsonResponse(['error' => '缺少機種名稱'], 400);
            }
            
            $name = trim($data['name']);
            
            try {
                $stmt = $db->prepare('INSERT INTO machines (name, description) VALUES (?, ?)');
                $stmt->execute([$name, $data['description'] ?? '']);
                $newId = $db->lastInsertId();
                writeLog('CREATE', 'machines', $newId, ['name' => $name]);
                jsonResponse(['id' => $newId, 'message' => '新增成功']);
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    jsonResponse(['error' => '機種名稱已存在'], 400);
                }
                throw $e;
            }
            break;
    }
}

// 路由：/machines/{id}
elseif (preg_match('#^/machines/(\d+)$#', $path, $matches)) {
    $id = (int)$matches[1];
    
    switch ($method) {
        case 'GET':
            $machine = getMachine($id);
            jsonResponse($machine ?: ['error' => 'Not found'], $machine ? 200 : 404);
            break;
            
        case 'PUT':
            $data = getJsonInput();
            
            if (!empty($data['name'])) {
                $name = trim($data['name']);
                $stmt = $db->prepare('UPDATE machines SET name = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $stmt->execute([$name, $id]);
            }
            
            if (array_key_exists('description', $data)) {
                $stmt = $db->prepare('UPDATE machines SET description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $stmt->execute([$data['description'], $id]);
            }
            
            writeLog('UPDATE', 'machines', $id, $data);
            jsonResponse(['message' => '更新成功']);
            break;
            
        case 'DELETE':
            $count = $db->query('SELECT COUNT(*) FROM fmea WHERE machine_id = ' . intval($id))->fetchColumn();
            if ($count > 0) {
                jsonResponse(['error' => "該機種已被 {$count} 筆記錄使用，無法刪除"], 400);
            }
            
            $stmt = $db->prepare('SELECT * FROM machines WHERE id = ?');
            $stmt->execute([$id]);
            $deleted = $stmt->fetch();
            
            $stmt = $db->prepare('DELETE FROM machines WHERE id = ?');
            $stmt->execute([$id]);
            
            writeLog('DELETE', 'machines', $id, $deleted);
            jsonResponse(['message' => '刪除成功']);
            break;
    }
}

// 路由：/stations
elseif ($path === '/stations') {
    switch ($method) {
        case 'GET':
            $stations = $db->query('SELECT * FROM stations ORDER BY sort_id ASC, name ASC')->fetchAll();
            
            foreach ($stations as &$s) {
                $s['fmea_count'] = $db->query('SELECT COUNT(*) FROM fmea WHERE station_id = ' . intval($s['id']))->fetchColumn();
            }
            
            jsonResponse($stations);
            break;
            
        case 'POST':
            $data = getJsonInput();
            
            if (empty($data['name'])) {
                jsonResponse(['error' => '缺少工站名稱'], 400);
            }
            
            $name = trim($data['name']);
            
            try {
                $db->beginTransaction();
                
                if (isset($data['sort_id']) && is_numeric($data['sort_id'])) {
                    // 插入模式：指定位置，現有 >= 該位置的往後遞延
                    $targetSortId = intval($data['sort_id']);
                    $max = $db->query('SELECT MAX(sort_id) FROM stations')->fetchColumn();
                    $max = ($max === null ? 0 : intval($max));
                    if ($targetSortId > $max) $targetSortId = $max + 1;
                    if ($targetSortId < 1) $targetSortId = 1;
                    
                    // 遞延：所有 sort_id >= target 的 +1
                    $db->prepare('UPDATE stations SET sort_id = sort_id + 1 WHERE sort_id >= ?')->execute([$targetSortId]);
                    $sortId = $targetSortId;
                } else {
                    // 附加模式：自動給 max+1
                    $max = $db->query('SELECT MAX(sort_id) FROM stations')->fetchColumn();
                    $sortId = ($max === null ? 0 : intval($max)) + 1;
                }
                
                $stmt = $db->prepare('INSERT INTO stations (sort_id, name, description) VALUES (?, ?, ?)');
                $stmt->execute([$sortId, $name, $data['description'] ?? '']);
                $newId = $db->lastInsertId();
                
                $db->commit();
                writeLog('CREATE', 'stations', $newId, ['name' => $name, 'sort_id' => $sortId]);
                jsonResponse(['id' => $newId, 'sort_id' => $sortId, 'message' => '新增成功（已插入於排序 #' . $sortId . '）']);
            } catch (PDOException $e) {
                $db->rollBack();
                if ($e->getCode() == 23000) {
                    jsonResponse(['error' => '工站名稱已存在'], 400);
                }
                throw $e;
            }
            break;
    }
}

// 路由：/stations/{id}
elseif (preg_match('#^/stations/(\d+)$#', $path, $matches)) {
    $id = (int)$matches[1];
    
    switch ($method) {
        case 'GET':
            $station = $db->prepare('SELECT * FROM stations WHERE id = ?')->execute([$id]);
            $station = $db->query('SELECT * FROM stations WHERE id = ' . $id)->fetch();
            jsonResponse($station ?: ['error' => 'Not found'], $station ? 200 : 404);
            break;
            
        case 'PUT':
            $data = getJsonInput();
            
            if (!empty($data['name'])) {
                $name = trim($data['name']);
                $stmt = $db->prepare('UPDATE stations SET name = ? WHERE id = ?');
                $stmt->execute([$name, $id]);
            }
            
            if (array_key_exists('description', $data)) {
                $stmt = $db->prepare('UPDATE stations SET description = ? WHERE id = ?');
                $stmt->execute([$data['description'], $id]);
            }
            
            if (isset($data['sort_id']) && is_numeric($data['sort_id'])) {
                $newSort = intval($data['sort_id']);
                // 取得目前所有 sort_id（含被更新的這筆）
                $all = $db->query('SELECT id, sort_id FROM stations ORDER BY sort_id ASC')->fetchAll();
                $map = [];
                foreach ($all as $row) $map[$row['id']] = $row['sort_id'];
                $map[$id] = $newSort;
                asort($map);
                $i = 1;
                foreach ($map as $sid => $old) {
                    $db->prepare("UPDATE stations SET sort_id = ? WHERE id = ?")->execute([$i, $sid]);
                    $i++;
                }
                writeLog('UPDATE', 'stations', $id, ['sort_id' => $newSort, 'renumbered' => true]);
                jsonResponse(['message' => '更新成功（已重新排序）']);
                break;
            }
            
            writeLog('UPDATE', 'stations', $id, $data);
            jsonResponse(['message' => '更新成功']);
            break;
            
        case 'DELETE':
            $count = $db->query('SELECT COUNT(*) FROM fmea WHERE station_id = ' . intval($id))->fetchColumn();
            if ($count > 0) {
                jsonResponse(['error' => "該工站已被 {$count} 筆記錄使用，無法刪除"], 400);
            }
            
            $stmt = $db->prepare('SELECT * FROM stations WHERE id = ?');
            $stmt->execute([$id]);
            $deleted = $stmt->fetch();
            
            $stmt = $db->prepare('DELETE FROM stations WHERE id = ?');
            $stmt->execute([$id]);
            
            writeLog('DELETE', 'stations', $id, $deleted);
            jsonResponse(['message' => '刪除成功']);
            break;
    }
}

// 路由：/stats
elseif ($path === '/stats') {
    $stats = [];
    
    $stats['total'] = $db->query('SELECT COUNT(*) FROM fmea')->fetchColumn();
    $stats['tracking'] = $db->query("SELECT COUNT(*) FROM fmea WHERE status = '追蹤中'")->fetchColumn();
    $stats['closed'] = $db->query("SELECT COUNT(*) FROM fmea WHERE status = '已結案'")->fetchColumn();
    $stats['highRisk'] = $db->query('SELECT COUNT(*) FROM fmea WHERE severity * occurrence * detection >= 100')->fetchColumn();
    $stats['machineCount'] = $db->query('SELECT COUNT(*) FROM machines')->fetchColumn();
    $stats['stationCount'] = $db->query('SELECT COUNT(*) FROM stations')->fetchColumn();
    
    $stmt = $db->query('
        SELECT m.id, m.name, COUNT(f.id) as cnt
        FROM machines m
        LEFT JOIN fmea f ON m.id = f.machine_id
        GROUP BY m.id
        ORDER BY cnt DESC
    ');
    $stats['byMachine'] = $stmt->fetchAll();
    
    jsonResponse($stats);
}

// 路由：/backup
elseif ($path === '/backup') {
    switch ($method) {
        case 'GET':
            $list = getBackupList();
            jsonResponse([
                'list' => $list,
                'keep_days' => BACKUP_KEEP_DAYS,
                'backup_dir' => BACKUP_DIR
            ]);
            break;
            
        case 'POST':
            $result = runBackup();
            jsonResponse($result);
            break;
    }
}

// 路由：/logs
elseif ($path === '/logs') {
    $targetTable = $_GET['table'] ?? null;
    $targetId = $_GET['id'] ?? null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    
    $sql = 'SELECT * FROM logs WHERE 1=1';
    $params = [];
    
    if ($targetTable) {
        $sql .= ' AND target_table = ?';
        $params[] = $targetTable;
    }
    if ($targetId) {
        $sql .= ' AND target_id = ?';
        $params[] = (int)$targetId;
    }
    
    $sql .= ' ORDER BY log_time DESC LIMIT ?';
    $params[] = $limit;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
    jsonResponse($logs);
}

jsonResponse(['error' => 'Not found'], 404);
