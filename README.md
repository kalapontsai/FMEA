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

## 安裝

```bash
# 複製到 Web 目錄
cp -r fmea /var/www/html/

# 給寫入權限
chmod 666 fmea/fmea.db
chmod 777 fmea/backup

# 訪問安裝頁
http://your-server/fmea/install.php
```

## 主要頁面

| 頁面 | 說明 |
|------|------|
| `index.php` | FMEA 主頁（列表 + 新增/編輯 Tab Modal） |
| `dashboard.php` | Dashboard 分析（總覽/工站分析/趨勢） |
| `machines.php` | 機種管理（CRUD + FMEA 統計） |
| `stations.php` | 工站維護（名稱排序 + 編輯功能） |
| `backup.php` | 備份管理（檢視/建立/還原） |
| `rpn.php` | RPN 說明 |

## API 端點

| 方法 | 路徑 | 說明 |
|------|------|------|
| GET | `/fmea/api.php` | 所有記錄（支援 sort/dir/status/machine_id/station_id） |
| GET | `/fmea/api.php?id=X` | 單筆記錄 |
| POST | `/fmea/api.php` | 新增 |
| PUT | `/fmea/api.php` | 更新 |
| DELETE | `/fmea/api.php?id=X` | 刪除 |
| GET/POST | `/fmea/api.php/machines` | 機種 CRUD |
| GET/POST | `/fmea/api.php/stations` | 工站 CRUD |
| GET | `/fmea/api.php/stats` | 統計資料 |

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
