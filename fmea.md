# FMEA 維護系統

失效模式與影響分析（Failure Mode and Effects Analysis）維護管理系統。

## 功能特色

- **關聯式資料庫**：SQLite，機種 / 工站 / FMEA 三層分離
- **RPN 自動計算**：S x O x D 自動計算，即時顯示
- **改善後 RPN**：支援記錄改善前後對比，追蹤風險降幅
- **Tab 式資料輸入**：Bootstrap 5 表單體驗，Tab 切換操作流暢
- **高風險標示**：RPN >= 100 紅色 / >= 50 黃色 / < 50 綠色
- **自動備份**：每次開啟首頁自動建立當日備份，保留 7 天
- **Dashboard 分析**：RPN 分佈、S/O/D 分佈、改善成效、5M1E 分類
- **多欄排序**：支援 ID、日期、機種、工站、RPN、狀態欄位排序
- **工站排序ID**：工站有獨立 sort_id（與資料關聯的 id 分離），新增/刪除/調整時自動補號，不影響 FMEA 關聯

## 資料庫結構

### 資料表：machines（機種）

| 欄位 | 類型 | 說明 |
|------|------|------|
| id | INTEGER | 主鍵 |
| name | TEXT | 機種名稱（唯一） |
| description | TEXT | 描述 |
| created_at | DATETIME | 建立時間 |
| updated_at | DATETIME | 更新時間 |

### 資料表：stations（工站）

| 欄位 | 類型 | 說明 |
|------|------|------|
| id | INTEGER | 主鍵（關聯用，不動） |
| sort_id | INTEGER | 排序ID（顯示順序，可自由調整） |
| name | TEXT | 工站名稱（唯一） |
| description | TEXT | 描述 |
| created_at | DATETIME | 建立時間 |

### 資料表：fmea（FMEA 主表）

| 欄位 | 類型 | 說明 |
|------|------|------|
| id | INTEGER | 主鍵 |
| create_date | DATE | 建立日期 |
| machine_id | INTEGER | 外鍵 → machines.id |
| station_id | INTEGER | 外鍵 → stations.id（可 null） |
| failure_mode | TEXT | 失效模式（問題） |
| failure_effect | TEXT | 失效影響 |
| severity | INTEGER | 嚴重度 S (1-10) |
| occurrence | INTEGER | 發生率 O (1-10) |
| detection | INTEGER | 偵測率 D (1-10) |
| improved_s | INTEGER | 改善後 S（選填） |
| improved_o | INTEGER | 改善後 O（選填） |
| improved_d | INTEGER | 改善後 D（選填） |
| improved_rpn | INTEGER | 改善後 RPN（自動計算） |
| cause | TEXT | 失效原因 |
| countermeasure | TEXT | 改善對策 |
| countermeasure_date | DATE | 改善日期 |
| tracking | TEXT | 結果追蹤 |
| close_date | DATE | 結案日期 |
| status | TEXT | 追蹤中 / 已結案 |
| remark | TEXT | 備註 |
| created_at | DATETIME | 建立時間 |
| updated_at | DATETIME | 更新時間 |

### ER 圖

```
machines (1) ─────< (N) fmea
stations  (1) ─────< (N) fmea
```

## 檔案結構

```
/fmea/
├── index.php          # FMEA 主頁（列表 + 新增/編輯 Tab Modal）
├── dashboard.php      # Dashboard 分析頁（含總覽/工站分析/趨勢）
├── machines.php       # 機種管理
├── stations.php       # 工站維護
├── api.php            # REST API
├── config.php         # 組態設定、備份函式
├── init.sql           # 資料庫初始化 SQL
├── install.php        # 安裝頁
├── backup.php         # 備份管理
├── rpn.php           # RPN 說明
├── style.css         # 統一樣式（Design Tokens + Bootstrap 5 + Tailwind 版型）
├── fmea.db           # SQLite 資料庫
└── backup/
    ├── backup_YYYYMMDD_before_reset.md  # 重置前資料備份
    └── fmea.sql.backup-YYYYMMDD       # 每日自動 SQL 備份
```

## 安裝

```bash
# 1. 複製到 Web 目錄
cp -r fmea /var/www/html/

# 2. 給寫入權限
chmod 666 fmea/fmea.db
chmod 777 fmea/backup

# 3. 訪問
http://your-server/fmea/install.php
```

## API 端點

### FMEA 記錄

| 方法 | 路徑 | 說明 |
|------|------|------|
| GET | `/fmea/api.php` | 取得所有記錄（支援 `?sort=&dir=&status=&machine_id=&station_id=`） |
| GET | `/fmea/api.php?id=X` | 單筆記錄 |
| POST | `/fmea/api.php` | 新增 |
| PUT | `/fmea/api.php` | 更新（id 必填） |
| DELETE | `/fmea/api.php?id=X` | 刪除 |

### 機種

| 方法 | 路徑 |
|------|------|
| GET | `/fmea/api.php/machines` |
| POST | `/fmea/api.php/machines` |
| PUT | `/fmea/api.php/machines/X` |
| DELETE | `/fmea/api.php/machines/X` |

### 工站

| 方法 | 路徑 |
|------|------|
| GET | `/fmea/api.php/stations` |
| POST | `/fmea/api.php/stations` |
| PUT | `/fmea/api.php/stations/X` |
| DELETE | `/fmea/api.php/stations/X` |

### 統計

| 方法 | 路徑 |
|------|------|
| GET | `/fmea/api.php/stats` |
| GET | `/fmea/api.php/backup` |
| POST | `/fmea/api.php/backup` |

## RPN 風險等級

| RPN | 等級 | 顏色 |
|-----|------|------|
| 1-49 | 低 | 綠 |
| 50-99 | 中 | 黃 |
| 100-199 | 高 | 橙 |
| 200+ | 極高 | 紅 |

## 需求環境

- PHP 7.4+（PDO + SQLite 擴充）
- Web 伺服器（Apache/Nginx）
- 寫入權限：`fmea.db`、`backup/`、`style.css`
