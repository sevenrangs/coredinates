<?php
/**
 * Konfigurasi Koneksi Database - TPScoredinates
 * Kredensial bawaan localhost XAMPP / Laragon.
 * Ubah 4 variabel di bawah ini jika pengaturan MySQL di komputer Anda berbeda.
 * Saat di-deploy ke Vercel, environment variables (DATABASE_URL / DB_HOST) otomatis dibaca.
 */

$host   = getenv('DB_HOST') ?: "localhost";
$port   = getenv('DB_PORT') ?: "3306";
$user   = getenv('DB_USER') ?: "root";
$pass   = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : "";
$dbname = getenv('DB_NAME') ?: "db_tpscoredinates";

if (!defined('DB_HOST'))     define('DB_HOST', $host);
if (!defined('DB_PORT'))     define('DB_PORT', $port);
if (!defined('DB_USER'))     define('DB_USER', $user);
if (!defined('DB_PASS'))     define('DB_PASS', $pass);
if (!defined('DB_NAME'))     define('DB_NAME', $dbname);
if (!defined('DB_CHARSET'))  define('DB_CHARSET', 'utf8mb4');
if (!defined('DB_SQL_FILE')) define('DB_SQL_FILE', __DIR__ . '/../db_tpscoredinates.sql');
