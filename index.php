<?php
/**
 * FMEA 維護系統 - 主頁面
 */
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FMEA 維護系統</title>
<link rel="stylesheet" href="style.css?v=1775197574">
<!-- page-specific styles moved to style.css -->
</head>
<body>

<div class="header-bar">
    <div class="header-bar-inner">
        <h1>FMEA 維護系統</h1>
        <div class="header-links">
            <a href="index.php">FMEA</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="machines.php">機種管理</a>
            <a href="stations.php">工站維護</a>
            <a href="backup.php">備份管理</a>
            <a href="rpn.php" target="_blank">RPN 說明</a>
        </div>
    </div>
    <div class="header-stats" id="stats"></div>
</div>

<div class="container">
    <div class="toolbar">
        <select id="filterStatus" class="toolbar-select">
            <option value="">全部狀態</option>
            <option value="追蹤中">追蹤中</option>
            <option value="已結案">已結案</option>
        </select>
        <select id="filterMachine" class="toolbar-select">
            <option value="">全部機種</option>
        </select>
        <select id="filterStation" class="toolbar-select">
            <option value="">全部工站</option>
        </select>
        <button class="btn btn-primary" onclick="openModal()">+ 新增 FMEA</button>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table" id="fmeaTable">
                <thead>
                    <tr>
                        <th class="sortable" data-sort="id" onclick="sortBy('id')">ID <span class="sort-icon"></span></th>
                        <th class="sortable" data-sort="create_date" onclick="sortBy('create_date')">日期 <span class="sort-icon"></span></th>
                        <th class="sortable" data-sort="machine_id" onclick="sortBy('machine_id')">機種 <span class="sort-icon"></span></th>
                        <th class="sortable" data-sort="station_id" onclick="sortBy('station_id')">工站 <span class="sort-icon"></span></th>
                        <th>失效模式</th>
                        <th>失效影響</th>
                        <th>失效原因</th>
                        <th>S</th>
                        <th>O</th>
                        <th>D</th>
                        <th class="sortable" data-sort="rpn" onclick="sortBy('rpn')">RPN <span class="sort-icon"></span></th>
                        <th>改善後</th>
                        <th>改善對策</th>
                        <th>改善日期</th>
                        <th>結果追蹤</th>
                        <th>結案日期</th>
                        <th class="sortable" data-sort="status" onclick="sortBy('status')">狀態 <span class="sort-icon"></span></th>
                        <th>備註</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="tableBody"></tbody>
            </table>
        </div>
        <div class="table-empty hidden" id="emptyMsg">尚無資料，點擊上方「+ 新增 FMEA」開始</div>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modal">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modalTitle">新增 FMEA</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>

        <!-- Tab Nav -->
        <input type="hidden" id="fmeaId">
        <div class="modal-tabs" id="modalTabs">
            <button class="modal-tab active" data-step="1" onclick="showStep(1)">基本資料</button>
            <button class="modal-tab" data-step="2" onclick="showStep(2)">風險評估</button>
            <button class="modal-tab" data-step="3" onclick="showStep(3)">改善追蹤</button>
            <button class="modal-tab" data-step="4" onclick="showStep(4)">其他</button>
        </div>

        <form id="fmeaForm" onsubmit="saveFmea(event)">
            <div class="modal-body">
                <!-- Step 1: 基本資料 -->
                <div class="modal-step active" id="step1">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">日期 <span class="required">*</span></label>
                            <input type="date" id="createDate" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">機種 <span class="required">*</span></label>
                            <select id="machineId" class="form-select" required></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">工站</label>
                            <select id="stationId" class="form-select">
                                <option value="">未指定</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">失效模式 (問題) <span class="required">*</span></label>
                        <input type="text" id="failureMode" class="form-control" placeholder="什麼失效了？" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">失效影響</label>
                        <textarea id="failureEffect" class="form-control" placeholder="失效造成了什麼影響？" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">失效原因</label>
                        <input type="text" id="cause" class="form-control" placeholder="導致失效的根本原因">
                    </div>
                </div>

                <!-- Step 2: 風險評估 -->
                <div class="modal-step" id="step2">
                    <div class="grid-3">
                        <div class="form-group">
                            <label class="form-label">嚴重度 (S) 1-10</label>
                            <input type="number" id="severity" class="form-control" min="1" max="10" value="1" onchange="calcRpn()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">發生率 (O) 1-10</label>
                            <input type="number" id="occurrence" class="form-control" min="1" max="10" value="1" onchange="calcRpn()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">偵測率 (D) 1-10</label>
                            <input type="number" id="detection" class="form-control" min="1" max="10" value="1" onchange="calcRpn()">
                        </div>
                    </div>
                    <div class="form-row align-end">
                        <div class="form-group">
                            <div class="rpn-box">
                                <div class="rpn-label">風險優先指數 (RPN)</div>
                                <div class="rpn-value text-danger" id="rpnValue">1</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: 改善追蹤 -->
                <div class="modal-step" id="step3">
                    <div class="form-group">
                        <label class="form-label">改善對策</label>
                        <textarea id="countermeasure" class="form-control" placeholder="計畫採取的改善措施" rows="2"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">改善日期</label>
                            <input type="date" id="countermeasureDate" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">結案日期</label>
                            <input type="date" id="closeDate" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">狀態</label>
                            <select id="status" class="form-select" onchange="onStatusChange()">
                                <option value="追蹤中">追蹤中</option>
                                <option value="已結案">已結案</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">結果追蹤</label>
                        <textarea id="tracking" class="form-control" placeholder="改善後的追蹤結果" rows="2"></textarea>
                    </div>
                    <div class="section-title mt-half">改善後評估（選填）</div>
                    <div class="grid-3">
                        <div class="form-group">
                            <label class="form-label">改善後 S</label>
                            <input type="number" id="improvedS" class="form-control" min="1" max="10" placeholder="1-10" onchange="calcImprovedRpn()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">改善後 O</label>
                            <input type="number" id="improvedO" class="form-control" min="1" max="10" placeholder="1-10" onchange="calcImprovedRpn()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">改善後 D</label>
                            <input type="number" id="improvedD" class="form-control" min="1" max="10" placeholder="1-10" onchange="calcImprovedRpn()">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="rpn-box" style="background:var(--primary-light);">
                            <div class="rpn-label">改善後 RPN</div>
                            <div class="rpn-value text-success" id="improvedRpnValue">-</div>
                        </div>
                    </div>
                </div>

                <!-- Step 4: 其他 -->
                <div class="modal-step" id="step4">
                    <div class="form-group">
                        <label class="form-label">備註</label>
                        <input type="text" id="remark" class="form-control" placeholder="其他備註">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="prevBtn" class="hidden" onclick="prevStep()">上一步</button>
                <button type="button" class="btn btn-secondary" id="nextBtn" onclick="nextStep()">下一步</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">取消</button>
                <button type="submit" class="btn btn-primary">儲存</button>
            </div>
        </form>
    </div>
</div>

<script>
const API = '/fmea/api.php';
let currentStep = 1;
let currentEditId = null;
let machines = [];
let stations = [];
let currentSort = 'create_date';
let currentSortDir = 'desc';

async function loadMachines() {
    try {
        const res = await fetch(API + '/machines?t=' + Date.now());
        const data = await res.json();
        machines = Array.isArray(data) ? data : [];
        const opts = machines.map(m => `<option value="${m.id}">${esc(m.name)}</option>`).join('');
        document.getElementById('machineId').innerHTML = opts;
    } catch (e) { console.error(e); }
}

async function loadStations() {
    try {
        const res = await fetch(API + '/stations?t=' + Date.now());
        const data = await res.json();
        stations = Array.isArray(data) ? data : [];
        const opts = stations.map(s => `<option value="${s.id}">[${s.sort_id}] ${esc(s.name)}</option>`).join('');
        document.getElementById('stationId').innerHTML = '<option value="">未指定</option>' + opts;
        // 同步 toolbar 篩選
        const filterOpts = stations.map(s => `<option value="${s.id}">[${s.sort_id}] ${esc(s.name)}</option>`).join('');
        document.getElementById('filterStation').innerHTML = '<option value="">全部工站</option>' + filterOpts;
    } catch (e) { console.error(e); }
}

async function loadStats() {
    try {
        const res = await fetch(API + '/stats');
        const s = await res.json();
        document.getElementById('stats').innerHTML = `
            <div class="stat-item"><span class="stat-value">${s.total||0}</span><span class="stat-label">總筆數</span></div>
            <div class="stat-item"><span class="stat-value text-warning-stat">${s.tracking||0}</span><span class="stat-label">追蹤中</span></div>
            <div class="stat-item"><span class="stat-value text-success-stat">${s.closed||0}</span><span class="stat-label">已結案</span></div>
            <div class="stat-item"><span class="stat-value danger">${s.highRisk||0}</span><span class="stat-label">高風險</span></div>
            <div class="stat-item"><span class="stat-value text-info-stat">${s.machineCount||0}</span><span class="stat-label">機種</span></div>
            <div class="stat-item"><span class="stat-value text-info-stat">${s.stationCount||0}</span><span class="stat-label">工站</span></div>
        `;
        // toolbar 機種篩選
        if (machines.length) {
            const filterOpts = machines.map(m => `<option value="${m.id}">${esc(m.name)}</option>`).join('');
            document.getElementById('filterMachine').innerHTML = '<option value="">全部機種</option>' + filterOpts;
        }
    } catch (e) { console.error(e); }
}

async function loadData() {
    const params = new URLSearchParams();
    const status = document.getElementById('filterStatus').value;
    const machineId = document.getElementById('filterMachine').value;
    const stationId = document.getElementById('filterStation').value;
    if (status) params.set('status', status);
    if (machineId) params.set('machine_id', machineId);
    if (stationId) params.set('station_id', stationId);
    params.set('sort', currentSort);
    params.set('dir', currentSortDir);
    const url = API + '?' + params.toString();
    const res = await fetch(url);
    const data = await res.json();
    renderTable(data);
    updateSortIcons();
}


function sortBy(field) {
    if (currentSort === field) {
        currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
    } else {
        currentSort = field;
        currentSortDir = 'desc';
    }
    loadData();
}

function updateSortIcons() {
    document.querySelectorAll('th.sortable').forEach(th => {
        const icon = th.querySelector('.sort-icon');
        if (!icon) return;
        if (th.dataset.sort === currentSort) {
            icon.textContent = currentSortDir === 'asc' ? ' ▲' : ' ▼';
            th.classList.add('sort-active');
        } else {
            icon.textContent = '';
            th.classList.remove('sort-active');
        }
    });
}

function renderTable(data) {
    const tbody = document.getElementById('tableBody');
    const empty = document.getElementById('emptyMsg');
    if (!data || !data.length) {
        tbody.innerHTML = '';
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';
    tbody.innerHTML = data.map(row => {
        const rpn = row.rpn;
        const cls = rpn >= 200 ? 'rpn-critical' : rpn >= 100 ? 'rpn-high' : rpn >= 50 ? 'rpn-medium' : 'rpn-low';
        const isHigh = rpn >= 100;
        const impRpn = row.improved_rpn;
        return `<tr class="${isHigh ? 'high-risk' : ''}">
            <td>${row.id}</td>
            <td>${row.create_date||'-'}</td>
            <td>${esc(row.machine_name||'-')}</td>
            <td class="cell-text">${esc(row.station_name||'-')}</td>
            <td class="cell-text">${esc(row.failure_mode)}</td>
            <td class="cell-text">${esc(row.failure_effect||'-')}</td>
            <td class="cell-text">${esc(row.cause||'-')}</td>
            <td>${row.severity}</td>
            <td>${row.occurrence}</td>
            <td>${row.detection}</td>
            <td><span class="rpn-badge ${cls}">${rpn}</span></td>
            <td>${impRpn ? `<span class="rpn-badge rpn-low">${impRpn}</span>` : '-'}</td>
            <td class="cell-text">${esc(row.countermeasure||'-')}</td>
            <td>${row.countermeasure_date||'-'}</td>
            <td class="cell-text">${esc(row.tracking||'-')}</td>
            <td>${row.close_date||'-'}</td>
            <td><span class="status-badge ${row.status==='已結案'?'status-closed':'status-tracking'}">${row.status}</span></td>
            <td class="cell-text">${esc(row.remark||'-')}</td>
            <td class="actions">
                <button class="btn btn-secondary btn-sm" onclick="editFmea(${row.id})">編輯</button>
                <button class="btn btn-danger btn-sm" onclick="deleteFmea(${row.id})">刪除</button>
            </td>
        </tr>`;
    }).join('');
}

function esc(text) {
    if (text === null || text === undefined) return '';
    const d = document.createElement('div');
    d.textContent = String(text);
    return d.innerHTML;
}

function calcRpn() {
    const s = parseInt(document.getElementById('severity').value) || 1;
    const o = parseInt(document.getElementById('occurrence').value) || 1;
    const d = parseInt(document.getElementById('detection').value) || 1;
    const v = s * o * d;
    const el = document.getElementById('rpnValue');
    el.textContent = v;
    el.className = 'rpn-value ' + (v >= 200 ? 'text-danger' : v >= 100 ? 'text-danger' : v >= 50 ? 'text-warning' : 'text-success');
}

function calcImprovedRpn() {
    const s = parseInt(document.getElementById('improvedS').value) || 0;
    const o = parseInt(document.getElementById('improvedO').value) || 0;
    const d = parseInt(document.getElementById('improvedD').value) || 0;
    const el = document.getElementById('improvedRpnValue');
    if (s > 0 && o > 0 && d > 0) {
        el.textContent = s * o * d;
    } else {
        el.textContent = '-';
    }
}

function onStatusChange() {
    const status = document.getElementById('status').value;
    if (status === '已結案') {
        // 檢查所有必填欄位（除備註外）
        const fields = {
            '日期': document.getElementById('createDate').value,
            '機種': document.getElementById('machineId').value,
            '失效模式': document.getElementById('failureMode').value,
            '失效影響': document.getElementById('failureEffect').value,
            '失效原因': document.getElementById('cause').value,
            '嚴重度(S)': document.getElementById('severity').value,
            '發生率(O)': document.getElementById('occurrence').value,
            '偵測率(D)': document.getElementById('detection').value,
            '改善後S': document.getElementById('improvedS').value,
            '改善後O': document.getElementById('improvedO').value,
            '改善後D': document.getElementById('improvedD').value,
            '改善對策': document.getElementById('countermeasure').value,
            '結果追蹤': document.getElementById('tracking').value
        };
        const empty = Object.entries(fields).filter(([k, v]) => !v).map(([k]) => k);
        if (empty.length > 0) {
            alert('已結案前請先填寫以下欄位：' + empty.join('、'));
            document.getElementById('status').value = '追蹤中';
            showStep(1);
            // 中文欄位名 -> field ID 對照
            const nameToId = {
                '日期': 'createDate', '機種': 'machineId', '失效模式': 'failureMode',
                '失效影響': 'failureEffect', '失效原因': 'cause',
                '嚴重度(S)': 'severity', '發生率(O)': 'occurrence', '偵測率(D)': 'detection',
                '改善後S': 'improvedS', '改善後O': 'improvedO', '改善後D': 'improvedD',
                '改善對策': 'countermeasure', '結果追蹤': 'tracking'
            };
            for (const name of empty) {
                const id = nameToId[name];
                if (id) { document.getElementById(id).focus(); break; }
            }
            return;
        }
    }
}

function showStep(n) {
    currentStep = n;
    document.querySelectorAll('.modal-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
    document.getElementById('step' + n).classList.add('active');
    document.querySelector('.modal-tab[data-step="' + n + '"]').classList.add('active');
    document.getElementById('prevBtn').style.display = n > 1 ? 'inline-flex' : 'none';
    document.getElementById('nextBtn').textContent = n < 4 ? '下一步' : '確認';
    document.querySelector('.modal-body').scrollTop = 0;
}

function nextStep() {
    if (currentStep < 4) showStep(currentStep + 1);
}
function prevStep() {
    if (currentStep > 1) showStep(currentStep - 1);
}

function openModal() {
    currentEditId = null;
    currentStep = 1;
    document.getElementById('modalTitle').textContent = '新增 FMEA';
    document.getElementById('fmeaForm').reset();
    document.getElementById('createDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('rpnValue').textContent = '1';
    document.getElementById('rpnValue').className = 'rpn-value text-success';
    document.getElementById('improvedRpnValue').textContent = '-';
    document.getElementById('modal').classList.add('active');
    document.body.classList.add('modal-open');
    showStep(1);
}

function closeModal() {
    document.getElementById('modal').classList.remove('active');
    document.body.classList.remove('modal-open');
    currentEditId = null;
    currentStep = 1;
}

async function editFmea(id) {
    const res = await fetch(API + '?id=' + id);
    const row = await res.json();
    currentEditId = id;
    document.getElementById('modalTitle').textContent = '編輯 FMEA';
    document.getElementById('fmeaId').value = id;
    document.getElementById('createDate').value = row.create_date || '';
    document.getElementById('machineId').value = row.machine_id || '';
    document.getElementById('stationId').value = row.station_id || '';
    document.getElementById('failureMode').value = row.failure_mode || '';
    document.getElementById('failureEffect').value = row.failure_effect || '';
    document.getElementById('severity').value = row.severity || 1;
    document.getElementById('occurrence').value = row.occurrence || 1;
    document.getElementById('detection').value = row.detection || 1;
    document.getElementById('improvedS').value = row.improved_s || '';
    document.getElementById('improvedO').value = row.improved_o || '';
    document.getElementById('improvedD').value = row.improved_d || '';
    document.getElementById('cause').value = row.cause || '';
    document.getElementById('countermeasure').value = row.countermeasure || '';
    document.getElementById('countermeasureDate').value = row.countermeasure_date || '';
    document.getElementById('tracking').value = row.tracking || '';
    document.getElementById('closeDate').value = row.close_date || '';
    document.getElementById('status').value = row.status || '追蹤中';
    document.getElementById('remark').value = row.remark || '';
    calcRpn();
    calcImprovedRpn();
    currentStep = 1;
    showStep(1);
    document.getElementById('modal').classList.add('active');
    document.body.classList.add('modal-open');
}

async function saveFmea(e) {
    e.preventDefault();
    const improvedS = parseInt(document.getElementById('improvedS').value) || null;
    const improvedO = parseInt(document.getElementById('improvedO').value) || null;
    const improvedD = parseInt(document.getElementById('improvedD').value) || null;
    const status = document.getElementById('status').value;
    if (status === '已結案') {
        const fields = {
            '日期': document.getElementById('createDate').value,
            '機種': document.getElementById('machineId').value,
            '失效模式': document.getElementById('failureMode').value,
            '失效影響': document.getElementById('failureEffect').value,
            '失效原因': document.getElementById('cause').value,
            '嚴重度(S)': document.getElementById('severity').value,
            '發生率(O)': document.getElementById('occurrence').value,
            '偵測率(D)': document.getElementById('detection').value,
            '改善後S': document.getElementById('improvedS').value,
            '改善後O': document.getElementById('improvedO').value,
            '改善後D': document.getElementById('improvedD').value,
            '改善對策': document.getElementById('countermeasure').value,
            '結果追蹤': document.getElementById('tracking').value
        };
        const empty = Object.entries(fields).filter(([k, v]) => !v).map(([k]) => k);
        if (empty.length > 0) {
            alert('已結案前請先填寫以下欄位：' + empty.join('、'));
            document.getElementById('status').value = '追蹤中';
            showStep(1);
            return;
        }
    }
    const stationId = document.getElementById('stationId').value;

    const data = {
        create_date: document.getElementById('createDate').value,
        machine_id: parseInt(document.getElementById('machineId').value),
        station_id: stationId ? parseInt(stationId) : null,
        failure_mode: document.getElementById('failureMode').value,
        failure_effect: document.getElementById('failureEffect').value,
        severity: parseInt(document.getElementById('severity').value),
        occurrence: parseInt(document.getElementById('occurrence').value),
        detection: parseInt(document.getElementById('detection').value),
        improved_s: improvedS,
        improved_o: improvedO,
        improved_d: improvedD,
        cause: document.getElementById('cause').value,
        countermeasure: document.getElementById('countermeasure').value,
        countermeasure_date: document.getElementById('countermeasureDate').value || null,
        tracking: document.getElementById('tracking').value,
        close_date: document.getElementById('closeDate').value || null,
        status: document.getElementById('status').value,
        remark: document.getElementById('remark').value
    };
    if (currentEditId) data.id = currentEditId;

    const res = await fetch(API, {
        method: currentEditId ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const result = await res.json();
    if (result.error) { alert(result.error); return; }
    closeModal();
    loadData();
    loadStats();
}

async function deleteFmea(id) {
    if (!confirm('確定要刪除這筆資料嗎？')) return;
    await fetch(API + '?id=' + id, { method: 'DELETE' });
    loadData();
    loadStats();
}

document.getElementById('filterStatus').addEventListener('change', loadData);
document.getElementById('filterMachine').addEventListener('change', loadData);
document.getElementById('filterStation').addEventListener('change', loadData);

// Init
(async function() {
    await Promise.all([loadMachines(), loadStations()]);
    await loadStats();
    await loadData();
    updateSortIcons();
})();
</script>
</body>
</html>
