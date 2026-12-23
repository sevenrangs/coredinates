<?php
/**
 * Koneksi Database PDO & Auto-Setup SQL - TPScoredinates
 * - Localhost (XAMPP/Laragon): MySQL menggunakan config/koneksi.php + auto-import db_tpscoredinates.sql.
 * - Cloud / Vercel: Otomatis mendukung PostgreSQL (DATABASE_URL / POSTGRES_URL),
 *   Cloud MySQL (DB_HOST), atau SQLite sementara di /tmp agar langsung berjalan online.
 */

declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

/**
 * Memecah file db_tpscoredinates.sql menjadi daftar statement SQL bersih.
 */
function parse_sql_statements(string $sqlFile): array
{
    if (!is_file($sqlFile)) {
        throw new RuntimeException('File SQL tidak ditemukan: ' . $sqlFile);
    }

    $rawSql = file_get_contents($sqlFile);
    if ($rawSql === false || trim($rawSql) === '') {
        throw new RuntimeException('File SQL kosong atau tidak dapat dibaca.');
    }

    $lines = preg_split('/\R/', $rawSql) ?: [];
    $cleanLines = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $cleanLines[] = $line;
    }

    $cleanSql = implode("\n", $cleanLines);
    $statements = preg_split('/;\s*(?:\R|$)/', $cleanSql) ?: [];

    $result = [];
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') {
            continue;
        }
        if (preg_match('/^(START\s+TRANSACTION|COMMIT)$/i', $stmt)) {
            continue;
        }
        $result[] = $stmt;
    }
    return $result;
}

/**
 * Mengimpor skema & seed data awal untuk MySQL/MariaDB dari DB_SQL_FILE.
 */
function import_initial_sql(PDO $pdoConn): void
{
    foreach (parse_sql_statements(DB_SQL_FILE) as $stmt) {
        $pdoConn->exec($stmt);
    }
}

/**
 * Mengimpor hanya statement INSERT (seed data) dari db_tpscoredinates.sql
 * ke PostgreSQL atau SQLite agar sumber data awal tetap satu file.
 */
function import_seed_inserts(PDO $pdoConn, string $driver): void
{
    foreach (parse_sql_statements(DB_SQL_FILE) as $stmt) {
        if (!preg_match('/^INSERT\s+INTO\s+/i', $stmt)) {
            continue;
        }
        // Hilangkan backtick MySQL agar valid di PostgreSQL & SQLite
        $portableSql = str_replace('`', '', $stmt);
        $pdoConn->exec($portableSql);
    }

    if ($driver === 'pgsql') {
        $pdoConn->exec("SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE((SELECT MAX(id) FROM users), 1))");
        $pdoConn->exec("SELECT setval(pg_get_serial_sequence('kategori', 'id'), COALESCE((SELECT MAX(id) FROM kategori), 1))");
        $pdoConn->exec("SELECT setval(pg_get_serial_sequence('objek_spasial', 'id'), COALESCE((SELECT MAX(id) FROM objek_spasial), 1))");
    }
}

/**
 * Inisialisasi skema PostgreSQL + seed data dari db_tpscoredinates.sql.
 */
function init_pgsql_schema(PDO $pdo): void
{
    $exists = $pdo->query("SELECT to_regclass('public.objek_spasial')")->fetchColumn();
    if ($exists) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'admin',
            nama_lengkap VARCHAR(100) NOT NULL,
            nim VARCHAR(30) NOT NULL,
            prodi VARCHAR(100) NOT NULL,
            foto VARCHAR(255) DEFAULT NULL,
            bio TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS kategori (
            id SERIAL PRIMARY KEY,
            nama_kategori VARCHAR(100) NOT NULL UNIQUE,
            tipe_default VARCHAR(20) NOT NULL DEFAULT 'marker',
            warna_hex VARCHAR(7) NOT NULL DEFAULT '#2855d9',
            deskripsi TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS objek_spasial (
            id SERIAL PRIMARY KEY,
            kategori_id INT NOT NULL REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            nama_objek VARCHAR(150) NOT NULL,
            kecamatan VARCHAR(60) NOT NULL,
            alamat TEXT DEFAULT NULL,
            status_kepenuhan VARCHAR(30) NOT NULL DEFAULT 'normal',
            jenis_olah VARCHAR(30) NOT NULL DEFAULT 'tidak_diketahui',
            status_kondisi VARCHAR(50) DEFAULT NULL,
            keterangan TEXT DEFAULT NULL,
            tipe_geometri VARCHAR(20) NOT NULL,
            latitude DOUBLE PRECISION DEFAULT NULL,
            longitude DOUBLE PRECISION DEFAULT NULL,
            radius_meter DOUBLE PRECISION DEFAULT NULL,
            koordinat_json TEXT DEFAULT NULL,
            geojson TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    import_seed_inserts($pdo, 'pgsql');
}

/**
 * Inisialisasi skema SQLite (fallback instan di Vercel jika belum ada DATABASE_URL/DB_HOST).
 */
function init_sqlite_schema(PDO $pdo): void
{
    $pdo->exec('PRAGMA foreign_keys = ON');
    $exists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='objek_spasial'")->fetchColumn();
    if ($exists) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'admin',
            nama_lengkap VARCHAR(100) NOT NULL,
            nim VARCHAR(30) NOT NULL,
            prodi VARCHAR(100) NOT NULL,
            foto VARCHAR(255) DEFAULT NULL,
            bio TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS kategori (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_kategori VARCHAR(100) NOT NULL UNIQUE,
            tipe_default VARCHAR(20) NOT NULL DEFAULT 'marker',
            warna_hex VARCHAR(7) NOT NULL DEFAULT '#2855d9',
            deskripsi TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS objek_spasial (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kategori_id INTEGER NOT NULL REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            nama_objek VARCHAR(150) NOT NULL,
            kecamatan VARCHAR(60) NOT NULL,
            alamat TEXT DEFAULT NULL,
            status_kepenuhan VARCHAR(30) NOT NULL DEFAULT 'normal',
            jenis_olah VARCHAR(30) NOT NULL DEFAULT 'tidak_diketahui',
            status_kondisi VARCHAR(50) DEFAULT NULL,
            keterangan TEXT DEFAULT NULL,
            tipe_geometri VARCHAR(20) NOT NULL,
            latitude REAL DEFAULT NULL,
            longitude REAL DEFAULT NULL,
            radius_meter REAL DEFAULT NULL,
            koordinat_json TEXT DEFAULT NULL,
            geojson TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    import_seed_inserts($pdo, 'sqlite');
}

/**
 * Memastikan kolom `role` pada tabel `users` dan akun pengujian `general` (read-only) tersedia.
 */
function ensure_users_role_and_general_account(PDO $pdo): void
{
    static $synced = false;
    if ($synced) {
        return;
    }
    $synced = true;

    try {
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $hasRole = false;

        if ($driver === 'mysql') {
            $cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetchAll();
            $hasRole = !empty($cols);
            if (!$hasRole) {
                $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER password_hash");
            }
        } elseif ($driver === 'pgsql') {
            $stmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'users' AND column_name = 'role'");
            $hasRole = (bool)$stmt->fetchColumn();
            if (!$hasRole) {
                $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'");
            }
        } elseif ($driver === 'sqlite') {
            $cols = $pdo->query('PRAGMA table_info(users)')->fetchAll();
            foreach ($cols as $c) {
                if (($c['name'] ?? '') === 'role') {
                    $hasRole = true;
                    break;
                }
            }
            if (!$hasRole) {
                $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'");
            }
        }

        // Sinkronisasi hash password admin dari environment variable (production Vercel)
        $envAdminHash = getenv('ADMIN_PASSWORD_HASH');
        if (is_string($envAdminHash) && $envAdminHash !== '' && preg_match('/^\$(2[aby]|argon2)/', $envAdminHash)) {
            $curAdmin = $pdo->prepare('SELECT id, password_hash FROM users WHERE username = ? LIMIT 1');
            $curAdmin->execute(['admin']);
            $adminRow = $curAdmin->fetch();
            if ($adminRow && ($adminRow['password_hash'] ?? '') !== $envAdminHash) {
                $updAdmin = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $updAdmin->execute([$envAdminHash, (int)$adminRow['id']]);
            }
        }

        // Pastikan akun pengujian read-only `general` tersedia
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $check->execute(['general']);
        if (!$check->fetch()) {
            $ins = $pdo->prepare('
                INSERT INTO users (username, password_hash, role, nama_lengkap, nim, prodi, foto, bio)
                VALUES (?, ?, ?, ?, ?, ?, NULL, ?)
            ');
            $ins->execute([
                'general',
                '$2y$10$6QzgU/mcUv.p9pK6/kvNLeBIPOxJq9UC4V0s476vZ5vhR.5cb5SgW',
                'viewer',
                'Akun Pengujian (General)',
                '-',
                'Mode Baca Saja (Read-Only)',
                'Akun pengujian TPScoredinates dengan hak akses baca saja (tidak dapat melakukan operasi CRUD).',
            ]);
        }
    } catch (Throwable $e) {
        error_log('[ensure_users_role_and_general_account] ' . $e->getMessage());
    }
}

/**
 * Mengembalikan instance PDO tunggal (singleton).
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // 1. Mode Cloud PostgreSQL (Vercel Marketplace: Neon / Prisma Postgres / Supabase)
    $pgUrl = getenv('DATABASE_URL') ?: (getenv('POSTGRES_URL') ?: '');
    if ($pgUrl !== '' && (str_starts_with($pgUrl, 'postgres://') || str_starts_with($pgUrl, 'postgresql://'))) {
        try {
            $parts = parse_url($pgUrl);
            $pgHost = $parts['host'] ?? 'localhost';
            $pgPort = $parts['port'] ?? 5432;
            $pgDb   = ltrim((string)($parts['path'] ?? ''), '/');
            $pgUser = isset($parts['user']) ? rawurldecode($parts['user']) : '';
            $pgPass = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';
            $sslMode = 'require';
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $qParams);
                if (!empty($qParams['sslmode'])) {
                    $sslMode = (string)$qParams['sslmode'];
                }
            }
            $pgDsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $pgHost, (int)$pgPort, $pgDb, $sslMode);
            $pdo = new PDO($pgDsn, $pgUser, $pgPass, $options);
            init_pgsql_schema($pdo);
            ensure_users_role_and_general_account($pdo);
            return $pdo;
        } catch (Throwable $e) {
            error_log('[TPScoredinates PGSQL ERROR] ' . $e->getMessage());
            render_db_error('Gagal terhubung ke database PostgreSQL cloud.');
        }
    }

    // 2. Mode Instan Serverless Vercel (jika belum ada DB_HOST / DATABASE_URL)
    $isVercel = getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false;
    $hasExternalMysql = getenv('DB_HOST') !== false && getenv('DB_HOST') !== '' && getenv('DB_HOST') !== 'localhost';
    if ($isVercel && !$hasExternalMysql) {
        try {
            $sqlitePath = sys_get_temp_dir() . '/tpscoredinates.sqlite';
            $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
            init_sqlite_schema($pdo);
            ensure_users_role_and_general_account($pdo);
            return $pdo;
        } catch (Throwable $e) {
            error_log('[TPScoredinates SQLITE ERROR] ' . $e->getMessage());
            render_db_error('Gagal menginisialisasi database sementara di Vercel.');
        }
    }

    // 3. Mode MySQL / MariaDB (Localhost XAMPP/Laragon & Cloud MySQL)
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    if (getenv('DB_SSL') === '1' || getenv('DB_SSL') === 'true') {
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        $existingTables = $pdo->query("SHOW TABLES LIKE 'objek_spasial'")->fetchAll();
        if (empty($existingTables)) {
            import_initial_sql($pdo);
        }
        ensure_users_role_and_general_account($pdo);
    } catch (PDOException $e) {
        $errorInfoCode = (int)($e->errorInfo[1] ?? 0);

        // Error 1049: Unknown database -> buat database sesuai DB_NAME & impor db_tpscoredinates.sql otomatis
        if ($errorInfoCode === 1049 || stripos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $safeDbName = str_replace('`', '``', DB_NAME);
                $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
                $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
                $serverPdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $serverPdo->exec("USE `{$safeDbName}`");
                import_initial_sql($serverPdo);

                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                ensure_users_role_and_general_account($pdo);
                return $pdo;
            } catch (Throwable $bootstrapErr) {
                error_log('[TPScoredinates AUTO-SETUP ERROR] ' . $bootstrapErr->getMessage());
            }
        }

        error_log('[TPScoredinates DB ERROR] ' . $e->getMessage());
        render_db_error('Aplikasi tidak dapat terhubung ke database ' . DB_NAME . '.');
    }

    return $pdo;
}

/**
 * Menampilkan respons kesalahan koneksi database secara rapi (JSON untuk API, HTML untuk halaman).
 */
function render_db_error(string $detail): void
{
    $isApiRequest = (
        strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false ||
        stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
    );

    if ($isApiRequest) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Ada masalah dengan database atau koneksi. ' . $detail,
        ]);
        exit;
    }

    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan Database | TPScoredinates</title>';
    echo '<style>body{font-family:Inter,system-ui,sans-serif;background:#F8F7F1;color:#171717;padding:40px;max-width:640px;margin:auto;}';
    echo '.box{background:#FFFFFF;border:2px solid #171717;padding:24px;border-radius:3px;box-shadow:4px 4px 0 #171717;}';
    echo 'h1{margin-top:0;font-size:1.25rem;color:#171717;}code{background:#E8E7E0;border:1px solid #171717;padding:1px 5px;}</style></head><body>';
    echo '<div class="box"><h1>Ada Masalah dengan Database atau Koneksi</h1>';
    echo '<p>' . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Pastikan layanan MySQL/MariaDB di XAMPP/Laragon sudah berjalan, cek <code>config/koneksi.php</code>, dan impor file <code>db_tpscoredinates.sql</code> bila diperlukan.</p>';
    echo '</div></body></html>';
    exit;
}
