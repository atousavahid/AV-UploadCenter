<?php
require_once __DIR__ . '/config.php';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        if (DB_DRIVER === 'mysql') {
            $dsn = 'mysql:host=' . DB_MYSQL_HOST . ';port=' . DB_MYSQL_PORT . ';dbname=' . DB_MYSQL_NAME . ';charset=' . DB_MYSQL_CHARSET;
            $pdo = new PDO($dsn, DB_MYSQL_USER, DB_MYSQL_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } else {
            $isNew = !file_exists(DB_PATH);
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA foreign_keys = ON;');
        }
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        die('خطای سرور. لطفا بعدا تلاش کنید.');
    }

    init_schema($pdo);

    return $pdo;
}

function init_schema(PDO $pdo): void
{
    if (DB_DRIVER === 'mysql') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS uploads (
                id                 VARCHAR(32) PRIMARY KEY,
                original_name      VARCHAR(255) NOT NULL,
                stored_name        VARCHAR(255) NOT NULL,
                extension          VARCHAR(20) NOT NULL,
                mime_type          VARCHAR(150) NOT NULL,
                filesize           BIGINT NOT NULL,
                password_hash      VARCHAR(255) DEFAULT NULL,
                delete_token       VARCHAR(64) NOT NULL,
                uploader_ip        VARCHAR(45) NOT NULL,
                downloads          INT NOT NULL DEFAULT 0,
                max_downloads      INT DEFAULT NULL,
                password_attempts  INT NOT NULL DEFAULT 0,
                locked_until       DATETIME DEFAULT NULL,
                group_id           VARCHAR(32) DEFAULT NULL,
                reported           INT NOT NULL DEFAULT 0,
                blocked            INT NOT NULL DEFAULT 0,
                created_at         DATETIME NOT NULL,
                expires_at         DATETIME NOT NULL,
                INDEX idx_expires_at (expires_at),
                INDEX idx_delete_token (delete_token),
                INDEX idx_group_id (group_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS upload_log (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                ip          VARCHAR(45) NOT NULL,
                created_at  DATETIME NOT NULL,
                INDEX idx_log_ip_time (ip, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS reports (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                upload_id   VARCHAR(32) NOT NULL,
                reason      VARCHAR(500) NOT NULL,
                ip          VARCHAR(45) NOT NULL,
                status      VARCHAR(20) NOT NULL DEFAULT 'open',
                created_at  DATETIME NOT NULL,
                INDEX idx_report_upload (upload_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS uploads (
            id                 TEXT PRIMARY KEY,
            original_name      TEXT NOT NULL,
            stored_name        TEXT NOT NULL,
            extension          TEXT NOT NULL,
            mime_type          TEXT NOT NULL,
            filesize           INTEGER NOT NULL,
            password_hash      TEXT DEFAULT NULL,
            delete_token       TEXT NOT NULL,
            uploader_ip        TEXT NOT NULL,
            downloads          INTEGER NOT NULL DEFAULT 0,
            max_downloads      INTEGER DEFAULT NULL,
            password_attempts  INTEGER NOT NULL DEFAULT 0,
            locked_until       TEXT DEFAULT NULL,
            group_id           TEXT DEFAULT NULL,
            reported           INTEGER NOT NULL DEFAULT 0,
            blocked            INTEGER NOT NULL DEFAULT 0,
            created_at         TEXT NOT NULL,
            expires_at         TEXT NOT NULL
        );
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_expires_at ON uploads(expires_at);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_delete_token ON uploads(delete_token);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_group_id ON uploads(group_id);");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS upload_log (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            ip          TEXT NOT NULL,
            created_at  TEXT NOT NULL
        );
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_log_ip_time ON upload_log(ip, created_at);");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reports (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            upload_id   TEXT NOT NULL,
            reason      TEXT NOT NULL,
            ip          TEXT NOT NULL,
            status      TEXT NOT NULL DEFAULT 'open',
            created_at  TEXT NOT NULL
        );
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_report_upload ON reports(upload_id);");

    $cols = array_column($pdo->query("PRAGMA table_info(uploads)")->fetchAll(), 'name');
    $migrations = [
        'max_downloads' => "ALTER TABLE uploads ADD COLUMN max_downloads INTEGER DEFAULT NULL",
        'group_id'      => "ALTER TABLE uploads ADD COLUMN group_id TEXT DEFAULT NULL",
        'reported'      => "ALTER TABLE uploads ADD COLUMN reported INTEGER NOT NULL DEFAULT 0",
        'blocked'       => "ALTER TABLE uploads ADD COLUMN blocked INTEGER NOT NULL DEFAULT 0",
    ];
    foreach ($migrations as $col => $sql) {
        if (!in_array($col, $cols, true)) {
            $pdo->exec($sql);
        }
    }
}
