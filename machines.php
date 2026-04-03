<?php
/**
 * 機種管理
 */
require_once __DIR__ . '/config.php';

$db = getDb();
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'add':
                $name = trim($_POST['machine_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                if ($name === '') throw new Exception('機種名稱不可為空');
                $db->prepare('INSERT INTO machines (name, description) VALUES (?, ?)')->execute([$name, $description]);
                $msg = "「{$name}」新增成功";
                break;
            case 'update':
                $id = intval($_POST['machine_id'] ?? 0);
                $name = trim($_POST['machine_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                if ($id === 0 || $name === '') throw new Exception('請填寫必填欄位');
                $db->prepare('UPDATE machines SET name = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$name, $description, $id]);
                $msg = '更新成功';
                break;
            case 'delete':
                $id = intval($_POST['machine_id'] ?? 0);
                $count = $db->query('SELECT COUNT(*) FROM fmea WHERE machine_id = ' . $id)->fetchColumn();
                if ($count > 0) throw new Exception("該機種已被 {$count} 筆 FMEA 記錄使用，無法刪除");
                $db->prepare('DELETE FROM machines WHERE id = ?')->execute([$id]);
                $msg = '刪除成功';
                break;
        }
    } catch (Exception $e) {
        $msg = $e->getMessage();
        $msgType = 'danger';
    }
}

$machines = getMachines();
foreach ($machines as &$m) {
    $m['fmea_count'] = $db->query('SELECT COUNT(*) FROM fmea WHERE machine_id = ' . intval($m['id']))->fetchColumn();
    $m['tracking_count'] = $db->query("SELECT COUNT(*) FROM fmea WHERE machine_id = " . intval($m['id']) . " AND status = '追蹤中'")->fetchColumn();
    $m['closed_count'] = $db->query("SELECT COUNT(*) FROM fmea WHERE machine_id = " . intval($m['id']) . " AND status = '已結案'")->fetchColumn();
    $m['high_risk_count'] = $db->query('SELECT COUNT(*) FROM fmea WHERE machine_id = ' . intval($m['id']) . ' AND severity * occurrence * detection >= 100')->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>機種管理 - FMEA</title>
<link rel="stylesheet" href="style.css?v=1775197574">
</head>
<body>
<div class="container">
    <div class="page-header">
        <div class="breadcrumb">
            <a href="index.php">FMEA</a>
            <span>/</span>
            <span>機種管理</span>
        </div>
        <h1>機種管理</h1>
        <p>管理所有機種資料</p>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3>新增機種</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="form-row">
                <input type="hidden" name="action" value="add">
                <div class="form-group" style="flex:2">
                    <label class="form-label">機種名稱 <span class="required">*</span></label>
                    <input type="text" name="machine_name" class="form-control" placeholder="例如：SR-C14Q" required>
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
            <h3>機種列表</h3>
            <span class="text-sm text-muted">共 <?= count($machines) ?> 筆</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>機種名稱</th>
                        <th>描述</th>
                        <th>FMEA</th>
                        <th>追蹤中</th>
                        <th>已結案</th>
                        <th>高風險</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($machines)): ?>
                    <tr><td colspan="8" class="table-empty">尚無機種資料</td></tr>
                    <?php else: ?>
                    <?php foreach ($machines as $m): ?>
                    <tr>
                        <td><?= $m['id'] ?></td>
                        <td class="fw-600"><?= htmlspecialchars($m['name']) ?></td>
                        <td class="cell-text text-muted"><?= htmlspecialchars($m['description'] ?: '-') ?></td>
                        <td><span class="badge badge-gray"><?= $m['fmea_count'] ?></span></td>
                        <td><span class="badge badge-warning"><?= $m['tracking_count'] ?></span></td>
                        <td><span class="badge badge-success"><?= $m['closed_count'] ?></span></td>
                        <td>
                            <?php if ($m['high_risk_count'] > 0): ?>
                            <span class="badge badge-danger"><?= $m['high_risk_count'] ?></span>
                            <?php else: ?>
                            <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="showEdit(<?= $m['id'] ?>, '<?= htmlspecialchars($m['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($m['description'] ?? '', ENT_QUOTES) ?>')">編輯</button>
                            <?php if ($m['fmea_count'] == 0): ?>
                            <form method="POST" style="display:inline" onsubmit="return confirm('確定刪除？')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="machine_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">刪除</button>
                            </form>
                            <?php else: ?>
                            <button class="btn btn-secondary btn-sm" disabled title="尚有 <?= $m['fmea_count'] ?> 筆記錄">刪除</button>
                            <?php endif; ?>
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
            <h2>編輯機種</h2>
            <button class="modal-close" onclick="closeEdit()">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="machine_id" id="editId">
                <div class="form-group">
                    <label class="form-label">機種名稱 <span class="required">*</span></label>
                    <input type="text" name="machine_name" id="editName" class="form-control" required>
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
function showEdit(id, name, desc) {
    document.getElementById('editId').value = id;
    document.getElementById('editName').value = name;
    document.getElementById('editDesc').value = desc || '';
    document.getElementById('editModal').classList.add('active');
    document.body.classList.add('modal-open');
    document.getElementById('editName').focus();
}
function closeEdit() {
    document.getElementById('editModal').classList.remove('active');
    document.body.classList.remove('modal-open');
}
</script>
</body>
</html>
