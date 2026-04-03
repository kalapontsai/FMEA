-- FMEA 關聯式資料庫結構
-- 更新版本 2026-04-03

-- 工站資料表
CREATE TABLE IF NOT EXISTS stations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sort_id INTEGER DEFAULT 0,
    name TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 機種資料表（主表）
CREATE TABLE IF NOT EXISTS machines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- FMEA 主表（參照機種與工站資料表）
CREATE TABLE IF NOT EXISTS fmea (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    create_date DATE NOT NULL,
    machine_id INTEGER NOT NULL,
    station_id INTEGER,
    failure_mode TEXT NOT NULL,
    failure_effect TEXT,
    severity INTEGER DEFAULT 1 CHECK (severity >= 1 AND severity <= 10),
    occurrence INTEGER DEFAULT 1 CHECK (occurrence >= 1 AND occurrence <= 10),
    detection INTEGER DEFAULT 1 CHECK (detection >= 1 AND detection <= 10),
    improved_s INTEGER,
    improved_o INTEGER,
    improved_d INTEGER,
    improved_rpn INTEGER,
    cause TEXT,
    countermeasure TEXT,
    countermeasure_date DATE,
    tracking TEXT,
    close_date DATE,
    status TEXT DEFAULT '追蹤中' CHECK (status IN ('追蹤中', '已結案')),
    remark TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (machine_id) REFERENCES machines(id),
    FOREIGN KEY (station_id) REFERENCES stations(id)
);

-- 索引
CREATE INDEX IF NOT EXISTS idx_fmea_machine ON fmea(machine_id);
CREATE INDEX IF NOT EXISTS idx_fmea_station ON fmea(station_id);
CREATE INDEX IF NOT EXISTS idx_fmea_status ON fmea(status);
CREATE INDEX IF NOT EXISTS idx_fmea_create_date ON fmea(create_date);

-- 系統設定表
CREATE TABLE IF NOT EXISTS settings (
    key TEXT PRIMARY KEY,
    value TEXT
);

-- CRUD 操作日誌表
CREATE TABLE IF NOT EXISTS logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    log_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    action TEXT NOT NULL,
    target_table TEXT NOT NULL,
    target_id INTEGER,
    user_ip TEXT,
    details TEXT
);

-- 索引
CREATE INDEX IF NOT EXISTS idx_logs_time ON logs(log_time DESC);
CREATE INDEX IF NOT EXISTS idx_logs_table ON logs(target_table);
