<?php
/**
 * Vercel Serverless Front-Controller Router - TPScoredinates
 * Memungkinkan seluruh halaman publik, halaman admin, dan endpoint API berjalan
 * dalam 1 Serverless Function di Vercel (kompatibel paket Hobby) tanpa mengubah
 * struktur monolitik untuk localhost XAMPP / Laragon.
 */

declare(strict_types=1);

// Buffer output agar cookie session & header redirect selalu terkirim bersih
ob_start();

$rootDir = dirname(__DIR__);
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path    = '/' . ltrim($rawPath, '/');

// Normalisasi /admin tanpa trailing slash agar path relatif (dashboard.php, ../assets) konsisten
if ($path === '/admin' || $path === '/admin/') {
    header('Location: /admin/dashboard.php', true, 302);
    exit;
}

// Daftar rute PHP resmi yang diizinkan (whitelist ketat mencegah path traversal)
$routes = [
    '/'                       => 'index.php',
    '/index.php'              => 'index.php',
    '/peta'                   => 'peta.php',
    '/peta.php'               => 'peta.php',
    '/fasilitas'              => 'fasilitas.php',
    '/fasilitas.php'          => 'fasilitas.php',
    '/kategori'               => 'kategori.php',
    '/kategori.php'           => 'kategori.php',
    '/login'                  => 'login.php',
    '/login.php'              => 'login.php',
    '/admin/index.php'        => 'admin/index.php',
    '/admin/dashboard.php'    => 'admin/dashboard.php',
    '/admin/peta.php'         => 'admin/peta.php',
    '/admin/fasilitas.php'    => 'admin/fasilitas.php',
    '/admin/kategori.php'     => 'admin/kategori.php',
    '/admin/profil.php'       => 'admin/profil.php',
    '/admin/logout.php'       => 'admin/logout.php',
    '/api/objek-list.php'     => 'api/objek-list.php',
    '/api/objek-create.php'   => 'api/objek-create.php',
    '/api/objek-update.php'   => 'api/objek-update.php',
    '/api/objek-delete.php'   => 'api/objek-delete.php',
    '/api/kategori-list.php'  => 'api/kategori-list.php',
    '/api/statistik.php'      => 'api/statistik.php',
];

if (!isset($routes[$path])) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>404 | TPScoredinates</title>';
    echo '<style>body{font-family:Inter,system-ui,sans-serif;background:#F8F7F1;color:#171717;padding:48px 20px;max-width:520px;margin:auto;}';
    echo '.box{background:#FFFFFF;border:2px solid #171717;padding:28px;border-radius:3px;box-shadow:4px 4px 0 #171717;}';
    echo 'a{display:inline-block;margin-top:14px;background:#F5D547;color:#171717;border:2px solid #171717;padding:8px 14px;text-decoration:none;font-weight:700;}</style></head><body>';
    echo '<div class="box"><h1>404 - Halaman Tidak Ditemukan</h1><p>Rute yang diminta tidak tersedia pada aplikasi TPScoredinates.</p><a href="/">Kembali ke Beranda</a></div></body></html>';
    exit;
}

$targetRel  = $routes[$path];
$targetFile = $rootDir . '/' . $targetRel;

$_SERVER['SCRIPT_NAME'] = '/' . $targetRel;
$_SERVER['PHP_SELF']    = '/' . $targetRel;

chdir(dirname($targetFile));
require $targetFile;
