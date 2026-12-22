<?php
/**
 * Koneksi Database PDO & Auto-Setup SQL - TPScoredinates
 * Menggunakan konfigurasi dari config/koneksi.php (db_tpscoredinates.sql).
 */

declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

/**
 * Mengimpor skema & seed data awal dari DB_SQL_FILE (db_tpscoredinates.sql) secara aman.
 */
function import_initial_sql(PDO $pdoConn): void
{
    $sqlFile = DB_SQL_FILE;
    if (!is_file($sqlFile)) {
        throw new RuntimeException('File SQL tidak ditemukan: ' . $sqlFile);
    }

    $rawSql = file_get_contents($sqlFile);
    if ($rawSql === false || trim($rawSql) === '') {
        throw new RuntimeException('File SQL kosong atau tidak dapat dibaca.');
    }

    // Hapus baris komentar SQL (-- ...) lalu pecah per statement yang diakhiri ';'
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

    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') {
            continue;
        }
        // Lewati wrapper transaksi dari dump phpMyAdmin saat impor otomatis via PDO
        if (preg_match('/^(START\s+TRANSACTION|COMMIT)$/i', $stmt)) {
            continue;
        }
        $pdoConn->exec($stmt);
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

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Jika database sudah dibuat namun masih kosong (belum diimpor), impor otomatis dari db_tpscoredinates.sql
        $existingTables = $pdo->query("SHOW TABLES LIKE 'objek_spasial'")->fetchAll();
        if (empty($existingTables)) {
            import_initial_sql($pdo);
        }
    } catch (PDOException $e) {
        $errorInfoCode = (int)($e->errorInfo[1] ?? 0);

        // Error 1049: Unknown database -> buat database sesuai DB_NAME & impor db_tpscoredinates.sql otomatis
        if ($errorInfoCode === 1049 || stripos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $safeDbName = str_replace('`', '``', DB_NAME);
                $serverDsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
                $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
                $serverPdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $serverPdo->exec("USE `{$safeDbName}`");
                import_initial_sql($serverPdo);

                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                return $pdo;
            } catch (Throwable $bootstrapErr) {
                error_log('[TPScoredinates AUTO-SETUP ERROR] ' . $bootstrapErr->getMessage());
            }
        }

        error_log('[TPScoredinates DB ERROR] ' . $e->getMessage());

        $isApiRequest = (
            strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false ||
            stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        );

        if ($isApiRequest) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Ada masalah dengan database atau koneksi. Pastikan MySQL aktif dan database ' . DB_NAME . ' sudah siap.'
            ]);
            exit;
        }

        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan Database | TPScoredinates</title>';
        echo '<style>body{font-family:Inter,system-ui,sans-serif;background:#F8F7F1;color:#171717;padding:40px;max-width:640px;margin:auto;}';
        echo '.box{background:#FFFFFF;border:2px solid #171717;padding:24px;border-radius:3px;box-shadow:4px 4px 0 #171717;}';
        echo 'h1{margin-top:0;font-size:1.25rem;color:#171717;}code{background:#E8E7E0;border:1px solid #171717;padding:1px 5px;}</style></head><body>';
        echo '<div class="box"><h1>Ada Masalah dengan Database atau Koneksi</h1>';
        echo '<p>Aplikasi tidak dapat terhubung ke database <strong>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</strong>.</p>';
        echo '<p>Pastikan layanan MySQL/MariaDB di XAMPP/Laragon sudah berjalan, cek <code>config/koneksi.php</code>, dan impor file <code>db_tpscoredinates.sql</code> bila diperlukan.</p>';
        echo '</div></body></html>';
        exit;
    }

    return $pdo;
}
