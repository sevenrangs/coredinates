<?php
/**
 * API GET Daftar Kategori Fasilitas (Publik / Read-Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Metode tidak diizinkan. Gunakan GET.'], 405);
}

try {
    $pdo = get_db();
    $categories = get_all_categories($pdo);
    foreach ($categories as &$cat) {
        $cat['id'] = (int)$cat['id'];
        $cat['jumlah_objek'] = (int)$cat['jumlah_objek'];
    }
    unset($cat);

    send_json_response([
        'success' => true,
        'count'   => count($categories),
        'data'    => $categories,
    ]);
} catch (Throwable $e) {
    error_log('[API kategori-list] ' . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Gagal memuat daftar kategori.'
    ], 500);
}
