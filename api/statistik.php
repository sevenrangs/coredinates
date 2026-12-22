<?php
/**
 * API GET Statistik Dinamis TPScoredinates (Publik / Read-Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Metode tidak diizinkan. Gunakan GET.'], 405);
}

try {
    $pdo = get_db();
    $stats = get_dashboard_statistics($pdo);

    send_json_response([
        'success' => true,
        'data'    => $stats,
    ]);
} catch (Throwable $e) {
    error_log('[API statistik] ' . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Gagal mengambil statistik.'
    ], 500);
}
