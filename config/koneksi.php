<?php
/**
 * Konfigurasi Koneksi Database - TPScoredinates
 * Kredensial bawaan localhost XAMPP / Laragon.
 * Ubah 4 variabel di bawah ini jika pengaturan MySQL di komputer Anda berbeda.
 */

$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "db_tpscoredinates";

if (!defined('DB_HOST'))     define('DB_HOST', $host);
if (!defined('DB_USER'))     define('DB_USER', $user);
if (!defined('DB_PASS'))     define('DB_PASS', $pass);
if (!defined('DB_NAME'))     define('DB_NAME', $dbname);
if (!defined('DB_CHARSET'))  define('DB_CHARSET', 'utf8mb4');
if (!defined('DB_SQL_FILE')) define('DB_SQL_FILE', __DIR__ . '/../db_tpscoredinates.sql');
