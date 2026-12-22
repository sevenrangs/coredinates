<?php
/**
 * API POST Tambah Objek Spasial (Wajib Login Admin + CSRF, simpan GeoJSON)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Metode tidak diizinkan. Gunakan POST.'], 405);
}

require_write_api();

$input = get_request_data();
$csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!verify_csrf(is_string($csrfToken) ? $csrfToken : null)) {
    send_json_response(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman dan coba lagi.'], 403);
}

try {
    $pdo = get_db();
    $hasGeojson = ensure_geojson_column($pdo);
    $validation = validate_objek_payload($pdo, $input);

    if (!$validation['valid']) {
        send_json_response([
            'success' => false,
            'message' => implode(' ', $validation['errors']),
            'errors'  => $validation['errors'],
        ], 422);
    }

    $d = $validation['data'];

    if ($hasGeojson) {
        $sql = '
            INSERT INTO objek_spasial
                (kategori_id, nama_objek, kecamatan, alamat, status_kepenuhan, jenis_olah, status_kondisi, keterangan, tipe_geometri, latitude, longitude, radius_meter, koordinat_json, geojson)
            VALUES
                (:kategori_id, :nama_objek, :kecamatan, :alamat, :status_kepenuhan, :jenis_olah, :status_kondisi, :keterangan, :tipe_geometri, :latitude, :longitude, :radius_meter, :koordinat_json, :geojson)
        ';
        $params = [
            ':kategori_id'      => $d['kategori_id'],
            ':nama_objek'       => $d['nama_objek'],
            ':kecamatan'        => $d['kecamatan'],
            ':alamat'           => $d['alamat'],
            ':status_kepenuhan' => $d['status_kepenuhan'],
            ':jenis_olah'       => $d['jenis_olah'],
            ':status_kondisi'   => $d['status_kondisi'],
            ':keterangan'       => $d['keterangan'],
            ':tipe_geometri'    => $d['tipe_geometri'],
            ':latitude'         => $d['latitude'],
            ':longitude'        => $d['longitude'],
            ':radius_meter'     => $d['radius_meter'],
            ':koordinat_json'   => $d['koordinat_json'],
            ':geojson'          => $d['geojson'],
        ];
    } else {
        $sql = '
            INSERT INTO objek_spasial
                (kategori_id, nama_objek, kecamatan, alamat, status_kepenuhan, jenis_olah, status_kondisi, keterangan, tipe_geometri, latitude, longitude, radius_meter, koordinat_json)
            VALUES
                (:kategori_id, :nama_objek, :kecamatan, :alamat, :status_kepenuhan, :jenis_olah, :status_kondisi, :keterangan, :tipe_geometri, :latitude, :longitude, :radius_meter, :koordinat_json)
        ';
        $params = [
            ':kategori_id'      => $d['kategori_id'],
            ':nama_objek'       => $d['nama_objek'],
            ':kecamatan'        => $d['kecamatan'],
            ':alamat'           => $d['alamat'],
            ':status_kepenuhan' => $d['status_kepenuhan'],
            ':jenis_olah'       => $d['jenis_olah'],
            ':status_kondisi'   => $d['status_kondisi'],
            ':keterangan'       => $d['keterangan'],
            ':tipe_geometri'    => $d['tipe_geometri'],
            ':latitude'         => $d['latitude'],
            ':longitude'        => $d['longitude'],
            ':radius_meter'     => $d['radius_meter'],
            ':koordinat_json'   => $d['koordinat_json'],
        ];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $newId  = (int)($driver === 'pgsql' ? $pdo->lastInsertId('objek_spasial_id_seq') : $pdo->lastInsertId());

    $fetchStmt = $pdo->prepare('
        SELECT
            o.*,
            k.nama_kategori,
            k.warna_hex,
            k.tipe_default
        FROM objek_spasial o
        INNER JOIN kategori k ON k.id = o.kategori_id
        WHERE o.id = ?
    ');
    $fetchStmt->execute([$newId]);
    $created = $fetchStmt->fetch();

    if ($created) {
        $created['id'] = (int)$created['id'];
        $created['kategori_id'] = (int)$created['kategori_id'];
        $created['latitude'] = $created['latitude'] !== null ? (float)$created['latitude'] : null;
        $created['longitude'] = $created['longitude'] !== null ? (float)$created['longitude'] : null;
        $created['radius_meter'] = $created['radius_meter'] !== null ? (float)$created['radius_meter'] : null;
        $created['koordinat'] = ($created['tipe_geometri'] === 'polygon' && !empty($created['koordinat_json']))
            ? json_decode($created['koordinat_json'], true)
            : null;
        $created['geojson'] = build_objek_geojson_feature($created);
    }

    send_json_response([
        'success' => true,
        'message' => 'Objek spasial berhasil disimpan ke database.',
        'data'    => $created,
    ], 201);
} catch (Throwable $e) {
    error_log('[API objek-create] ' . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Terjadi kesalahan saat menyimpan objek spasial.'
    ], 500);
}
