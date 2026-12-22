<?php
/**
 * API POST/DELETE Hapus Objek Spasial (Wajib Login Admin + CSRF)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'], true)) {
    send_json_response(['success' => false, 'message' => 'Metode tidak diizinkan. Gunakan POST atau DELETE.'], 405);
}

require_admin_api();

$input = get_request_data();
$csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!verify_csrf(is_string($csrfToken) ? $csrfToken : null)) {
    send_json_response(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman dan coba lagi.'], 403);
}

$id = filter_var($input['id'] ?? ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    send_json_response(['success' => false, 'message' => 'ID objek tidak valid.'], 422);
}

try {
    $pdo = get_db();

    $checkStmt = $pdo->prepare('SELECT id, nama_objek FROM objek_spasial WHERE id = ?');
    $checkStmt->execute([$id]);
    $existing = $checkStmt->fetch();

    if (!$existing) {
        send_json_response(['success' => false, 'message' => 'Objek spasial tidak ditemukan.'], 404);
    }

    $delStmt = $pdo->prepare('DELETE FROM objek_spasial WHERE id = ?');
    $delStmt->execute([$id]);

    send_json_response([
        'success' => true,
        'message' => 'Objek "' . $existing['nama_objek'] . '" berhasil dihapus dari database.',
        'deleted_id' => (int)$id,
    ]);
} catch (Throwable $e) {
    error_log('[API objek-delete] ' . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Gagal menghapus objek spasial.'
    ], 500);
}
