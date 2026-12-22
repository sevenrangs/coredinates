<?php
/**
 * API GET Daftar Objek Spasial (Publik / Read-Only, mendukung GeoJSON FeatureCollection)
 * Parameter filter opsional: id, kategori_id, tipe_geometri, q, format=geojson
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Metode tidak diizinkan. Gunakan GET.'], 405);
}

try {
    $pdo = get_db();

    $where = [];
    $params = [];

    if (!empty($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id) {
            $where[] = 'o.id = :id';
            $params[':id'] = $id;
        }
    }

    if (!empty($_GET['kategori_id'])) {
        $katId = filter_var($_GET['kategori_id'], FILTER_VALIDATE_INT);
        if ($katId) {
            $where[] = 'o.kategori_id = :kategori_id';
            $params[':kategori_id'] = $katId;
        }
    }

    if (!empty($_GET['tipe_geometri'])) {
        $tipe = trim((string)$_GET['tipe_geometri']);
        if (in_array($tipe, ['marker', 'circle', 'polygon'], true)) {
            $where[] = 'o.tipe_geometri = :tipe_geometri';
            $params[':tipe_geometri'] = $tipe;
        }
    }

    if (!empty($_GET['q'])) {
        $q = '%' . mb_strtolower(trim((string)$_GET['q']), 'UTF-8') . '%';
        $where[] = '(LOWER(o.nama_objek) LIKE :q1 OR LOWER(COALESCE(o.alamat, \'\')) LIKE :q2 OR LOWER(COALESCE(o.keterangan, \'\')) LIKE :q3)';
        $params[':q1'] = $q;
        $params[':q2'] = $q;
        $params[':q3'] = $q;
    }

    $sql = '
        SELECT
            o.id,
            o.kategori_id,
            k.nama_kategori,
            k.warna_hex,
            k.tipe_default,
            o.nama_objek,
            o.kecamatan,
            o.alamat,
            o.keterangan,
            o.tipe_geometri,
            o.latitude,
            o.longitude,
            o.radius_meter,
            o.koordinat_json,
            o.created_at,
            o.updated_at
        FROM objek_spasial o
        INNER JOIN kategori k ON k.id = o.kategori_id
    ';

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    // Urutkan polygon di bawah, circle di tengah, marker di atas agar mudah diklik (ANSI SQL)
    $sql .= " ORDER BY CASE o.tipe_geometri WHEN 'polygon' THEN 1 WHEN 'circle' THEN 2 WHEN 'marker' THEN 3 ELSE 4 END, o.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $data = [];
    $features = [];
    foreach ($rows as $row) {
        $row['id'] = (int)$row['id'];
        $row['kategori_id'] = (int)$row['kategori_id'];
        $row['latitude'] = $row['latitude'] !== null ? (float)$row['latitude'] : null;
        $row['longitude'] = $row['longitude'] !== null ? (float)$row['longitude'] : null;
        $row['radius_meter'] = $row['radius_meter'] !== null ? (float)$row['radius_meter'] : null;
        $row['koordinat'] = null;
        if ($row['tipe_geometri'] === 'polygon' && !empty($row['koordinat_json'])) {
            $decoded = json_decode($row['koordinat_json'], true);
            if (is_array($decoded)) {
                $row['koordinat'] = $decoded;
            }
        }

        $feature = build_objek_geojson_feature($row);
        $row['geojson'] = $feature;
        $data[] = $row;
        if ($feature !== null) {
            $features[] = $feature;
        }
    }

    // Format standar GeoJSON FeatureCollection (EPSG:4326)
    if (isset($_GET['format']) && strtolower((string)$_GET['format']) === 'geojson') {
        send_json_response([
            'type'     => 'FeatureCollection',
            'count'    => count($features),
            'features' => $features,
        ]);
    }

    send_json_response([
        'success' => true,
        'count'   => count($data),
        'data'    => $data,
        'geojson' => [
            'type'     => 'FeatureCollection',
            'features' => $features,
        ],
    ]);
} catch (Throwable $e) {
    error_log('[API objek-list] ' . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Gagal memuat data objek spasial.'
    ], 500);
}
