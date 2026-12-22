<?php
/**
 * API POST/PUT Perbarui Objek Spasial (Atribut dan/atau Geometri + GeoJSON)
 * Wajib Login Admin + CSRF
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'], true)) {
    send_json_response(['success' => false, 'message' => 'Metode tidak diizinkan. Gunakan POST atau PUT.'], 405);
}

require_write_api();

$input = get_request_data();
$csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!verify_csrf(is_string($csrfToken) ? $csrfToken : null)) {
    send_json_response(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman dan coba lagi.'], 403);
}

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    send_json_response(['success' => false, 'message' => 'ID objek tidak valid.'], 422);
}

try {
    $pdo = get_db();
    $hasGeojson = ensure_geojson_column($pdo);

    $existingStmt = $pdo->prepare('SELECT * FROM objek_spasial WHERE id = ?');
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();

    if (!$existing) {
        send_json_response(['success' => false, 'message' => 'Objek spasial tidak ditemukan.'], 404);
    }

    $geometryOnly = !empty($input['geometry_only']);

    if ($geometryOnly) {
        // Mode khusus edit geometri dari Leaflet-Geoman (drag/edit/cut)
        $tipe = $existing['tipe_geometri'];
        $latitude = $existing['latitude'] !== null ? (float)$existing['latitude'] : null;
        $longitude = $existing['longitude'] !== null ? (float)$existing['longitude'] : null;
        $radiusMeter = $existing['radius_meter'] !== null ? (float)$existing['radius_meter'] : null;
        $koordinatJson = $existing['koordinat_json'];

        if ($tipe === 'marker') {
            if (!is_valid_lat_lng($input['latitude'] ?? null, $input['longitude'] ?? null)) {
                send_json_response(['success' => false, 'message' => 'Koordinat Marker tidak valid.'], 422);
            }
            $latitude = round((float)$input['latitude'], 8);
            $longitude = round((float)$input['longitude'], 8);
            $radiusMeter = null;
            $koordinatJson = null;
        } elseif ($tipe === 'circle') {
            if (!is_valid_lat_lng($input['latitude'] ?? null, $input['longitude'] ?? null)) {
                send_json_response(['success' => false, 'message' => 'Titik pusat Circle tidak valid.'], 422);
            }
            $radRaw = $input['radius_meter'] ?? null;
            if (!is_numeric($radRaw) || (float)$radRaw <= 0 || (float)$radRaw > 50000) {
                send_json_response(['success' => false, 'message' => 'Radius Circle harus > 0 dan maksimal 50.000 meter.'], 422);
            }
            $latitude = round((float)$input['latitude'], 8);
            $longitude = round((float)$input['longitude'], 8);
            $radiusMeter = round((float)$radRaw, 2);
            $koordinatJson = null;
        } elseif ($tipe === 'polygon') {
            $polyResult = validate_and_normalize_polygon_json($input['koordinat_json'] ?? ($input['geojson'] ?? null));
            if ($polyResult === null) {
                send_json_response(['success' => false, 'message' => 'Koordinat Polygon tidak valid (minimal 3 titik).'], 422);
            }
            $koordinatJson = $polyResult['json'];
            $latitude = $polyResult['centroid'][0];
            $longitude = $polyResult['centroid'][1];
            $radiusMeter = null;
        }

        $geojsonGeom = build_objek_geojson_geometry($tipe, $latitude, $longitude, $koordinatJson);
        $geojsonJson = $geojsonGeom !== null ? json_encode($geojsonGeom, JSON_UNESCAPED_SLASHES) : null;

        if ($hasGeojson) {
            $updStmt = $pdo->prepare('
                UPDATE objek_spasial
                SET latitude = :latitude,
                    longitude = :longitude,
                    radius_meter = :radius_meter,
                    koordinat_json = :koordinat_json,
                    geojson = :geojson
                WHERE id = :id
            ');
            $updStmt->execute([
                ':latitude'       => $latitude,
                ':longitude'      => $longitude,
                ':radius_meter'   => $radiusMeter,
                ':koordinat_json' => $koordinatJson,
                ':geojson'        => $geojsonJson,
                ':id'             => $id,
            ]);
        } else {
            $updStmt = $pdo->prepare('
                UPDATE objek_spasial
                SET latitude = :latitude,
                    longitude = :longitude,
                    radius_meter = :radius_meter,
                    koordinat_json = :koordinat_json
                WHERE id = :id
            ');
            $updStmt->execute([
                ':latitude'       => $latitude,
                ':longitude'      => $longitude,
                ':radius_meter'   => $radiusMeter,
                ':koordinat_json' => $koordinatJson,
                ':id'             => $id,
            ]);
        }
    } else {
        // Mode update lengkap (atribut + geometri)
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
            $updStmt = $pdo->prepare('
                UPDATE objek_spasial
                SET kategori_id = :kategori_id,
                    nama_objek = :nama_objek,
                    kecamatan = :kecamatan,
                    alamat = :alamat,
                    status_kepenuhan = :status_kepenuhan,
                    jenis_olah = :jenis_olah,
                    status_kondisi = :status_kondisi,
                    keterangan = :keterangan,
                    tipe_geometri = :tipe_geometri,
                    latitude = :latitude,
                    longitude = :longitude,
                    radius_meter = :radius_meter,
                    koordinat_json = :koordinat_json,
                    geojson = :geojson
                WHERE id = :id
            ');
            $updStmt->execute([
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
                ':id'               => $id,
            ]);
        } else {
            $updStmt = $pdo->prepare('
                UPDATE objek_spasial
                SET kategori_id = :kategori_id,
                    nama_objek = :nama_objek,
                    kecamatan = :kecamatan,
                    alamat = :alamat,
                    status_kepenuhan = :status_kepenuhan,
                    jenis_olah = :jenis_olah,
                    status_kondisi = :status_kondisi,
                    keterangan = :keterangan,
                    tipe_geometri = :tipe_geometri,
                    latitude = :latitude,
                    longitude = :longitude,
                    radius_meter = :radius_meter,
                    koordinat_json = :koordinat_json
                WHERE id = :id
            ');
            $updStmt->execute([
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
                ':id'               => $id,
            ]);
        }
    }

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
    $fetchStmt->execute([$id]);
    $updated = $fetchStmt->fetch();

    if ($updated) {
        $updated['id'] = (int)$updated['id'];
        $updated['kategori_id'] = (int)$updated['kategori_id'];
        $updated['latitude'] = $updated['latitude'] !== null ? (float)$updated['latitude'] : null;
        $updated['longitude'] = $updated['longitude'] !== null ? (float)$updated['longitude'] : null;
        $updated['radius_meter'] = $updated['radius_meter'] !== null ? (float)$updated['radius_meter'] : null;
        $updated['koordinat'] = ($updated['tipe_geometri'] === 'polygon' && !empty($updated['koordinat_json']))
            ? json_decode($updated['koordinat_json'], true)
            : null;
        $updated['geojson'] = build_objek_geojson_feature($updated);
    }

    send_json_response([
        'success' => true,
        'message' => $geometryOnly
            ? 'Perubahan geometri berhasil disimpan ke database.'
            : 'Data objek spasial berhasil diperbarui.',
        'data'    => $updated,
    ]);
} catch (Throwable $e) {
    error_log('[API objek-update] ' . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Terjadi kesalahan saat memperbarui objek spasial.'
    ], 500);
}
