<?php
/**
 * 工站維護
 */
require_once __DIR__ . '/config.php';

$db = getDb();
$msg = '';
$msgType = '';

// 單次遷移：新增 sort_id 欄位
static $migrated = false;
if (!$migrated) {
    $cols = $db->query("PRAGMA table_info(stations)")->fetchAll();
    $hasSortId = false;
    foreach ($cols as $col) {
        if ($col['name'] === 'sort_id') { $hasSortId = true; break; }
    }
    if (!$hasSortId) {
        $db->exec("ALTER TABLE stations ADD COLUMN sort_id INTEGER DEFAULT 0");
        $existing = $db->query("SELECT id FROM stations ORDER BY id ASC")->fetchAll();
        foreach ($existing as $i => $row) {
            $db->prepare("UPDATE stations SET sort_id = ? WHERE id = ?")->execute([$i + 1, $row['id']]);
        }
    }
    $migrated = true;
}

$sort = isset($_GET['sort']) && $_GET['sort'] === 'id' ? 'id' : 'sort_id';
$order = $sort === 'id' ? 'id ASC' : 'sort_id ASC';

// 刪除
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'delete') {
    $id = intval($_POST['id']);
    $count = $db->query("SELECT COUNT(*) FROM fmea WHERE station_id = $id")->fetchColumn();
    if ($count > 0) {
        $msg = "該工站已被 {$count} 筆記錄使用，無法刪除";
        $msgType = 'danger';
    } else {
        $db->prepare("DELETE FROM stations WHERE id = ?")->execute([$id]);
        // 刪除後重新補號（不留空號，依照 sort_id 順序，給予連續編號）
        $remaining = $db->query("SELECT id FROM stations ORDER BY sort_id ASC")->fetchAll();
        foreach ($remaining as $i => $row) {
            $db->prepare("UPDATE stations SET sort_id = ? WHERE id = ?")->execute([$i + 1, $row['id']]);
        }
        $msg = '已刪除（排序號已重新整理）';
        $msgType = 'success';
    }
}

// 新增
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description'] ?? '');
    $sortId = isset($_POST['sort_id']) && is_numeric($_POST['sort_id']) ? intval($_POST['sort_id']) : null;
    if ($name !== '') {
        try {
            if ($sortId === null) {
                $max = $db->query('SELECT MAX(sort_id) FROM stations')->fetchColumn();
                $sortId = ($max === null ? 0 : intval($max)) + 1;
                $db->prepare("INSERT INTO stations (sort_id, name, description) VALUES (?, ?, ?)")->execute([$sortId, $name, $description]);
                $msg = '已新增: ' . htmlspecialchars($name) . '（排序 #' . $sortId . '）';
            } else {
                // 插入模式：先遞延再插入
                $db->prepare("UPDATE stations SET sort_id = sort_id + 1 WHERE sort_id >= ?")->execute([$sortId]);
                $db->prepare("INSERT INTO stations (sort_id, name, description) VALUES (?, ?, ?)")->execute([$sortId, $name, $description]);
                $msg = '已插入: ' . htmlspecialchars($name) . '（排序 #' . $sortId . '，後續站點已遞延）';
            }
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = '新增失敗: ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

// 更新
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'update') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description'] ?? '');
    $sortIdRaw = isset($_POST['sort_id']) && is_numeric($_POST['sort_id']) ? intval($_POST['sort_id']) : null;
    if ($name !== '') {
        try {
            $db->prepare("UPDATE stations SET name = ?, description = ? WHERE id = ?")->execute([$name, $description, $id]);
            if ($sortIdRaw !== null) {
                $all = $db->query('SELECT id, sort_id FROM stations ORDER BY sort_id ASC')->fetchAll();
                $map = [];
                foreach ($all as $row) $map[$row['id']] = $row['sort_id'];
                $map[$id] = $sortIdRaw;
                asort($map);
                $i = 1;
                foreach ($map as $sid => $old) {
                    $db->prepare("UPDATE stations SET sort_id = ? WHERE id = ?")->execute([$i, $sid]);
                    $i++;
                }
                $msg = '已更新: ' . htmlspecialchars($name) . '（排序已重新整理）';
            } else {
                $msg = '已更新: ' . htmlspecialchars($name);
            }
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = '更新失敗: ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

$stations = $db->query("SELECT s.*, (SELECT COUNT(*) FROM fmea WHERE station_id = s.id) as fmea_count FROM stations s ORDER BY $order")->fetchAll();
$sortUrl = $sort === 'sort_id' ? '?sort=id' : '?sort=sort_id';
$sortLabel = $sort === 'sort_id' ? '依 ID' : '依排序';
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>工站維護 - FMEA</title>
<link rel="stylesheet" href="style.css?v=1775197574">
</head>
<body>
<div class="container">
    <div class="page-header">
        <div class="breadcrumb">
            <a href="index.php">FMEA</a>
            <span>/</span>
            <span>工站維護</span>
        </div>
        <h1>工站維護</h1>
        <p>管理所有工站資料</p>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3>新增工站</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="form-row">
                <input type="hidden" name="action" value="add">
                <div class="form-group" style="flex:0">
                    <label class="form-label">插入於排序</label>
                    <input type="number" name="sort_id" class="form-control" placeholder="末尾" min="1">
                    <small class="text-muted">留空則附加於末尾</small>
                </div>
                <div class="form-group" style="flex:2">
                    <label class="form-label">工站名稱 <span class="required">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="例如：外箱成型" required>
                </div>
                <div class="form-group" style="flex:3">
                    <label class="form-label">描述</label>
                    <input type="text" name="description" class="form-control" placeholder="選填">
                </div>
                <div class="form-group" style="flex:0;align-self:flex-end;">
                    <button type="submit" class="btn btn-primary">新增</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>工站列表</h3>
            <span class="text-sm text-muted">共 <?= count($stations) ?> 筆</span>
            <a href="<?= $sortUrl ?>" class="btn btn-ghost btn-sm"><?= $sortLabel ?>排序</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>排序</th>
                        <th>ID</th>
                        <th>工站名稱</th>
                        <th>描述</th>
                        <th>FMEA 筆數</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stations)): ?>
                    <tr>
                        <td colspan="5" class="table-empty">尚無工站資料</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($stations as $s): ?>
                    <tr>
                        <td><?= $s['sort_id'] ?></td>
                        <td><?= $s['id'] ?></td>
                        <td class="cell-text"><?= htmlspecialchars($s['name']) ?></td>
                        <td class="cell-text text-muted"><?= htmlspecialchars($s['description'] ?: '-') ?></td>
                        <td><?= $s['fmea_count'] ?></td>
                        <td class="actions">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="showEdit(<?= $s['id'] ?>, <?= $s['sort_id'] ?>, '<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($s['description'] ?? '', ENT_QUOTES) ?>')">編輯</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('確定刪除？')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">刪除</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 編輯 Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal" style="max-width:480px">
        <div class="modal-header">
            <h2>編輯工站</h2>
            <button class="modal-close" onclick="closeEdit()">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="editId">
                <div class="form-group">
                    <label class="form-label">排序</label>
                    <input type="number" name="sort_id" id="editSortId" class="form-control" min="1">
                    <small class="text-muted">修改後自動重新排序</small>
                </div>
                <div class="form-group">
                    <label class="form-label">工站名稱 <span class="required">*</span></label>
                    <input type="text" name="name" id="editName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">描述</label>
                    <input type="text" name="description" id="editDesc" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEdit()">取消</button>
                <button type="submit" class="btn btn-primary">儲存</button>
            </div>
        </form>
    </div>
</div>

<script>
function showEdit(id, sortId, name, desc) {
    document.getElementById('editId').value = id;
    document.getElementById('editSortId').value = sortId;
    document.getElementById('editName').value = name;
    document.getElementById('editDesc').value = desc || '';
    document.getElementById('editModal').classList.add('active');
    document.body.classList.add('modal-open');
    document.getElementById('editSortId').focus();
}
function closeEdit() {
    document.getElementById('editModal').classList.remove('active');
    document.body.classList.remove('modal-open');
}
</script>
</body>
</html>
