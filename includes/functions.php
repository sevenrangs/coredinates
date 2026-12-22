<?php
/**
 * Fungsi Utilitas, Validasi, Format Tampilan, & Statistik
 * TPScoredinates - Banjarmasin, Kalimantan Selatan
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

/**
 * Escape HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Daftar 5 kecamatan resmi Kota Banjarmasin.
 */
function get_kecamatan_list(): array
{
    return [
        'Banjarmasin Barat',
        'Banjarmasin Selatan',
        'Banjarmasin Tengah',
        'Banjarmasin Timur',
        'Banjarmasin Utara',
    ];
}

/**
 * Daftar opsi status kepenuhan.
 */
function get_status_kepenuhan_options(): array
{
    return [
        'normal'        => ['label' => 'Normal', 'badge' => 'success', 'icon' => 'check-circle-2'],
        'hampir_penuh'  => ['label' => 'Hampir Penuh', 'badge' => 'warning', 'icon' => 'alert-triangle'],
        'penuh_darurat' => ['label' => 'Penuh / Darurat', 'badge' => 'danger', 'icon' => 'alert-octagon'],
    ];
}

/**
 * Daftar opsi jenis pengolahan sampah.
 */
function get_jenis_olah_options(): array
{
    return [
        'organik_maggot'  => 'Organik / Maggot',
        'anorganik_3r'    => 'Anorganik / 3R',
        'residu'          => 'Residu',
        'campuran'        => 'Campuran',
        'tidak_diketahui' => 'Tidak Diketahui',
    ];
}

/**
 * Daftar tipe geometri.
 */
function get_tipe_geometri_options(): array
{
    return [
        'marker'  => ['label' => 'Marker (Titik)', 'icon' => 'map-pin'],
        'circle'  => ['label' => 'Circle (Radius)', 'icon' => 'circle-dot'],
        'polygon' => ['label' => 'Polygon (Area)', 'icon' => 'pentagon'],
    ];
}

/**
 * Render badge HTML untuk status kepenuhan.
 */
function render_status_badge(?string $status): string
{
    $options = get_status_kepenuhan_options();
    $key = $status ?? 'normal';
    $meta = $options[$key] ?? ['label' => ucfirst(str_replace('_', ' ', $key)), 'badge' => 'secondary', 'icon' => 'info'];
    $variantMap = [
        'normal'        => 'sc-badge-normal',
        'hampir_penuh'  => 'sc-badge-warning',
        'penuh_darurat' => 'sc-badge-danger',
    ];
    $variant = $variantMap[$key] ?? 'sc-badge-neutral';
    return sprintf(
        '<span class="sc-badge %s"><span class="sc-badge-dot" aria-hidden="true"></span>%s</span>',
        e($variant),
        e($meta['label'])
    );
}

/**
 * Format label jenis pengolahan.
 */
function format_jenis_olah(?string $jenis): string
{
    $options = get_jenis_olah_options();
    return $options[$jenis ?? 'tidak_diketahui'] ?? 'Tidak Diketahui';
}

/**
 * Render badge tipe geometri.
 */
function render_geometri_badge(?string $tipe): string
{
    $options = get_tipe_geometri_options();
    $meta = $options[$tipe ?? 'marker'] ?? ['label' => (string)$tipe, 'icon' => 'map'];
    return sprintf(
        '<span class="sc-badge sc-badge-geo"><i data-lucide="%s" class="icon-sm" aria-hidden="true"></i>%s</span>',
        e($meta['icon']),
        e($meta['label'])
    );
}

/**
 * Flash message session helper.
 */
function set_flash(string $type, string $text): void
{
    start_secure_session();
    $_SESSION['flash_message'] = ['type' => $type, 'text' => $text];
    tps_persist_cookie_session();
}

function get_flash(): ?array
{
    start_secure_session();
    if (!empty($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        tps_persist_cookie_session();
        return $msg;
    }
    return null;
}

/**
 * Mendapatkan URL foto profil atau avatar default.
 */
function get_profile_photo_url(?string $foto, string $basePrefix = ''): string
{
    if (!empty($foto)) {
        $safeName = basename($foto);
        $fullPath = __DIR__ . '/../uploads/' . $safeName;
        if (is_file($fullPath)) {
            return $basePrefix . 'uploads/' . rawurlencode($safeName);
        }
    }
    return $basePrefix . 'assets/img/default-avatar.svg';
}

/**
 * Mengambil profil mahasiswa pengembang untuk halaman publik.
 */
function get_developer_profile(PDO $pdo): ?array
{
    $stmt = $pdo->query('SELECT id, username, nama_lengkap, nim, prodi, foto, bio, updated_at FROM users ORDER BY id ASC LIMIT 1');
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Mengambil seluruh kategori beserta jumlah objek spasial yang menggunakannya.
 */
function get_all_categories(PDO $pdo): array
{
    $sql = '
        SELECT
            k.id,
            k.nama_kategori,
            k.tipe_default,
            k.warna_hex,
            k.deskripsi,
            k.created_at,
            k.updated_at,
            COUNT(o.id) AS jumlah_objek
        FROM kategori k
        LEFT JOIN objek_spasial o ON o.kategori_id = k.id
        GROUP BY k.id, k.nama_kategori, k.tipe_default, k.warna_hex, k.deskripsi, k.created_at, k.updated_at
        ORDER BY k.id ASC
    ';
    return $pdo->query($sql)->fetchAll();
}

/**
 * Mengambil statistik lengkap dari database secara dinamis.
 */
function get_dashboard_statistics(PDO $pdo): array
{
    $stats = [
        'total_fasilitas' => 0,
        'total_kategori'  => 0,
        'total_tps3r'     => 0,
        'total_bank_sampah' => 0,
        'total_tps_tpst'  => 0,
        'total_tps_liar'  => 0,
        'total_tpas'      => 0,
        'total_marker'    => 0,
        'total_circle'    => 0,
        'total_polygon'   => 0,
        'status_normal'   => 0,
        'status_hampir_penuh'  => 0,
        'status_penuh_darurat' => 0,
        'per_kategori'    => [],
        'per_kecamatan'   => [],
    ];

    $stats['total_kategori'] = (int)$pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();

    $summarySql = "
        SELECT
            COUNT(*) AS total_fasilitas,
            SUM(CASE WHEN o.tipe_geometri = 'marker' THEN 1 ELSE 0 END) AS total_marker,
            SUM(CASE WHEN o.tipe_geometri = 'circle' THEN 1 ELSE 0 END) AS total_circle,
            SUM(CASE WHEN o.tipe_geometri = 'polygon' THEN 1 ELSE 0 END) AS total_polygon,
            SUM(CASE WHEN o.status_kepenuhan = 'normal' THEN 1 ELSE 0 END) AS status_normal,
            SUM(CASE WHEN o.status_kepenuhan = 'hampir_penuh' THEN 1 ELSE 0 END) AS status_hampir_penuh,
            SUM(CASE WHEN o.status_kepenuhan = 'penuh_darurat' THEN 1 ELSE 0 END) AS status_penuh_darurat,
            SUM(CASE WHEN LOWER(k.nama_kategori) LIKE '%tps3r%' THEN 1 ELSE 0 END) AS total_tps3r,
            SUM(CASE WHEN LOWER(k.nama_kategori) LIKE '%bank sampah%' THEN 1 ELSE 0 END) AS total_bank_sampah,
            SUM(CASE WHEN LOWER(k.nama_kategori) LIKE '%tps/tpst%' OR LOWER(k.nama_kategori) = 'tps' OR LOWER(k.nama_kategori) = 'tpst' THEN 1 ELSE 0 END) AS total_tps_tpst,
            SUM(CASE WHEN LOWER(k.nama_kategori) LIKE '%tps liar%' THEN 1 ELSE 0 END) AS total_tps_liar,
            SUM(CASE WHEN LOWER(k.nama_kategori) LIKE '%tpas%' THEN 1 ELSE 0 END) AS total_tpas
        FROM objek_spasial o
        INNER JOIN kategori k ON k.id = o.kategori_id
    ";
    $row = $pdo->query($summarySql)->fetch();
    if ($row) {
        foreach ($row as $k => $v) {
            $stats[$k] = (int)($v ?? 0);
        }
    }

    $katSql = "
        SELECT k.id, k.nama_kategori, k.warna_hex, k.tipe_default, COUNT(o.id) AS total
        FROM kategori k
        LEFT JOIN objek_spasial o ON o.kategori_id = k.id
        GROUP BY k.id, k.nama_kategori, k.warna_hex, k.tipe_default
        ORDER BY total DESC, k.id ASC
    ";
    $stats['per_kategori'] = $pdo->query($katSql)->fetchAll();

    $kecSql = "
        SELECT kecamatan, COUNT(*) AS total
        FROM objek_spasial
        GROUP BY kecamatan
        ORDER BY total DESC, kecamatan ASC
    ";
    $stats['per_kecamatan'] = $pdo->query($kecSql)->fetchAll();

    return $stats;
}

/**
 * Validasi koordinat titik (lat, lng).
 */
function is_valid_lat_lng($lat, $lng): bool
{
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return false;
    }
    $latF = (float)$lat;
    $lngF = (float)$lng;
    return ($latF >= -90.0 && $latF <= 90.0 && $lngF >= -180.0 && $lngF <= 180.0);
}

/**
 * Validasi satu cincin koordinat polygon [[lat, lng], ...].
 */
function validate_polygon_ring(array $ring): ?array
{
    if (count($ring) < 3) {
        return null;
    }
    $cleanRing = [];
    foreach ($ring as $point) {
        if (is_array($point)) {
            if (isset($point['lat'], $point['lng'])) {
                $lat = $point['lat'];
                $lng = $point['lng'];
            } elseif (isset($point[0], $point[1])) {
                $lat = $point[0];
                $lng = $point[1];
            } else {
                return null;
            }
            if (!is_valid_lat_lng($lat, $lng)) {
                return null;
            }
            $cleanRing[] = [round((float)$lat, 7), round((float)$lng, 7)];
        } else {
            return null;
        }
    }
    return $cleanRing;
}

/**
 * Memvalidasi & menormalisasi koordinat_json untuk Polygon.
 * Mendukung single ring [[lat,lng], ...] dan nested rings [[[lat,lng], ...], ...].
 * Mengembalikan ['json' => string, 'centroid' => [lat, lng]] atau null jika tidak valid.
 */
function validate_and_normalize_polygon_json($rawInput): ?array
{
    if (is_string($rawInput)) {
        $decoded = json_decode(trim($rawInput), true);
    } elseif (is_array($rawInput)) {
        $decoded = $rawInput;
    } else {
        return null;
    }

    if (!is_array($decoded) || empty($decoded)) {
        return null;
    }

    // Dukung format GeoJSON Feature atau GeoJSON Polygon (koordinat [lng, lat])
    if (isset($decoded['type'])) {
        $geom = ($decoded['type'] === 'Feature' && isset($decoded['geometry']) && is_array($decoded['geometry']))
            ? $decoded['geometry']
            : $decoded;

        if (($geom['type'] ?? '') === 'Polygon' && !empty($geom['coordinates']) && is_array($geom['coordinates'])) {
            $convertedRings = [];
            foreach ($geom['coordinates'] as $geoRing) {
                if (!is_array($geoRing)) {
                    return null;
                }
                $ringPts = [];
                foreach ($geoRing as $pt) {
                    if (!is_array($pt) || count($pt) < 2) {
                        return null;
                    }
                    // GeoJSON menyimpan [lng, lat] -> konversi ke [lat, lng]
                    $ringPts[] = [$pt[1], $pt[0]];
                }
                // Hapus titik penutup duplikat jika titik akhir == titik awal
                if (count($ringPts) >= 4) {
                    $firstPt = $ringPts[0];
                    $lastPt = $ringPts[count($ringPts) - 1];
                    if ((float)$firstPt[0] === (float)$lastPt[0] && (float)$firstPt[1] === (float)$lastPt[1]) {
                        array_pop($ringPts);
                    }
                }
                $valid = validate_polygon_ring($ringPts);
                if ($valid === null) {
                    return null;
                }
                $convertedRings[] = $valid;
            }
            if (empty($convertedRings)) {
                return null;
            }
            $normalized = (count($convertedRings) === 1) ? $convertedRings[0] : $convertedRings;
            $outerRing = $convertedRings[0];

            $sumLat = 0.0;
            $sumLng = 0.0;
            $count = count($outerRing);
            foreach ($outerRing as $pt) {
                $sumLat += $pt[0];
                $sumLng += $pt[1];
            }

            return [
                'json'     => json_encode($normalized, JSON_UNESCAPED_SLASHES),
                'centroid' => [
                    round($sumLat / $count, 8),
                    round($sumLng / $count, 8),
                ],
            ];
        }
        return null;
    }

    // Cek apakah array datar dari titik [[lat, lng], ...] atau nested rings
    $first = $decoded[0] ?? null;
    $isSingleRing = is_array($first) && (
        (isset($first['lat'], $first['lng'])) ||
        (isset($first[0], $first[1]) && is_numeric($first[0]) && is_numeric($first[1]))
    );

    if ($isSingleRing) {
        $ring = validate_polygon_ring($decoded);
        if ($ring === null) {
            return null;
        }
        $normalized = $ring;
        $outerRing = $ring;
    } else {
        // Multi-ring / polygon dengan hole (misal hasil Cut Mode)
        $rings = [];
        foreach ($decoded as $sub) {
            if (!is_array($sub)) {
                return null;
            }
            // Jika masih nested satu tingkat (MultiPolygon Leaflet-Geoman), buka 1 level
            if (isset($sub[0]) && is_array($sub[0]) && isset($sub[0][0]) && is_array($sub[0][0])) {
                foreach ($sub as $innerRing) {
                    $valid = validate_polygon_ring($innerRing);
                    if ($valid === null) {
                        return null;
                    }
                    $rings[] = $valid;
                }
            } else {
                $valid = validate_polygon_ring($sub);
                if ($valid === null) {
                    return null;
                }
                $rings[] = $valid;
            }
        }
        if (empty($rings)) {
            return null;
        }
        // Jika hanya 1 ring, simpan sebagai flat ring agar sangat mudah dibaca & diedit
        $normalized = (count($rings) === 1) ? $rings[0] : $rings;
        $outerRing = $rings[0];
    }

    // Hitung centroid sederhana dari outerRing agar tersedia titik fokus peta
    $sumLat = 0.0;
    $sumLng = 0.0;
    $count = count($outerRing);
    foreach ($outerRing as $pt) {
        $sumLat += $pt[0];
        $sumLng += $pt[1];
    }

    return [
        'json'     => json_encode($normalized, JSON_UNESCAPED_SLASHES),
        'centroid' => [
            round($sumLat / $count, 8),
            round($sumLng / $count, 8),
        ],
    ];
}

/**
 * Memastikan kolom `geojson` tersedia pada tabel `objek_spasial`.
 */
function ensure_geojson_column(PDO $pdo): bool
{
    static $checked = null;
    if ($checked !== null) {
        return $checked;
    }
    try {
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'mysql') {
            $checked = true;
            return true;
        }
        $cols = $pdo->query("SHOW COLUMNS FROM objek_spasial LIKE 'geojson'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec('ALTER TABLE objek_spasial ADD COLUMN geojson LONGTEXT DEFAULT NULL AFTER koordinat_json');
        }
        $checked = true;
    } catch (Throwable $e) {
        error_log('[ensure_geojson_column] ' . $e->getMessage());
        $checked = false;
    }
    return $checked;
}

/**
 * Membangun objek GeoJSON Geometry (RFC 7946, koordinat [lng, lat]) dari data spasial.
 */
function build_objek_geojson_geometry(string $tipe, ?float $lat, ?float $lng, $polygonCoords = null): ?array
{
    if ($tipe === 'marker' || $tipe === 'circle') {
        if ($lat === null || $lng === null) {
            return null;
        }
        return [
            'type'        => 'Point',
            'coordinates' => [round($lng, 8), round($lat, 8)],
        ];
    }

    if ($tipe === 'polygon') {
        $coords = is_string($polygonCoords) ? json_decode($polygonCoords, true) : $polygonCoords;
        if (!is_array($coords) || empty($coords)) {
            return null;
        }
        $first = $coords[0] ?? null;
        $rawRings = (is_array($first) && isset($first[0]) && is_numeric($first[0]))
            ? [$coords]
            : $coords;

        $rings = [];
        foreach ($rawRings as $ring) {
            if (!is_array($ring) || count($ring) < 3) {
                continue;
            }
            $geoRing = [];
            foreach ($ring as $pt) {
                $geoRing[] = [round((float)$pt[1], 7), round((float)$pt[0], 7)];
            }
            if (!empty($geoRing) && $geoRing[0] !== end($geoRing)) {
                $geoRing[] = $geoRing[0];
            }
            $rings[] = $geoRing;
        }

        if (empty($rings)) {
            return null;
        }

        return [
            'type'        => 'Polygon',
            'coordinates' => $rings,
        ];
    }

    return null;
}

/**
 * Membangun GeoJSON Feature lengkap untuk satu baris objek_spasial.
 */
function build_objek_geojson_feature(array $item): ?array
{
    $tipe = (string)($item['tipe_geometri'] ?? 'marker');
    $lat  = isset($item['latitude']) && $item['latitude'] !== null ? (float)$item['latitude'] : null;
    $lng  = isset($item['longitude']) && $item['longitude'] !== null ? (float)$item['longitude'] : null;
    $poly = $item['koordinat'] ?? ($item['koordinat_json'] ?? null);

    $geometry = build_objek_geojson_geometry($tipe, $lat, $lng, $poly);
    if ($geometry === null) {
        return null;
    }

    return [
        'type'       => 'Feature',
        'id'         => (int)$item['id'],
        'geometry'   => $geometry,
        'properties' => [
            'id'             => (int)$item['id'],
            'nama_objek'     => (string)($item['nama_objek'] ?? ''),
            'kategori_id'    => (int)($item['kategori_id'] ?? 0),
            'nama_kategori'  => (string)($item['nama_kategori'] ?? ''),
            'warna_hex'      => (string)($item['warna_hex'] ?? '#2855D9'),
            'kecamatan'      => $item['kecamatan'] ?? 'Kota Banjarmasin',
            'alamat'         => $item['alamat'] ?? null,
            'keterangan'     => $item['keterangan'] ?? null,
            'tipe_geometri'  => $tipe,
            'latitude'       => $lat,
            'longitude'      => $lng,
            'radius_meter'   => isset($item['radius_meter']) && $item['radius_meter'] !== null ? (float)$item['radius_meter'] : null,
            'koordinat_json' => $item['koordinat_json'] ?? null,
        ],
    ];
}

/**
 * Validasi payload objek_spasial untuk create & update (disederhanakan untuk SIG).
 * Mengembalikan ['valid' => bool, 'errors' => array, 'data' => array].
 */
function validate_objek_payload(PDO $pdo, array $input): array
{
    $errors = [];

    $namaObjek = trim((string)($input['nama_objek'] ?? ''));
    $kategoriId = filter_var($input['kategori_id'] ?? null, FILTER_VALIDATE_INT);
    $kecamatan = trim((string)($input['kecamatan'] ?? ''));
    if ($kecamatan === '') {
        $kecamatan = 'Kota Banjarmasin';
    }
    $alamat = trim((string)($input['alamat'] ?? ''));
    $statusKepenuhan = trim((string)($input['status_kepenuhan'] ?? 'normal'));
    if (!array_key_exists($statusKepenuhan, get_status_kepenuhan_options())) {
        $statusKepenuhan = 'normal';
    }
    $jenisOlah = trim((string)($input['jenis_olah'] ?? 'tidak_diketahui'));
    if (!array_key_exists($jenisOlah, get_jenis_olah_options())) {
        $jenisOlah = 'tidak_diketahui';
    }
    $statusKondisi = trim((string)($input['status_kondisi'] ?? ''));
    $keterangan = trim((string)($input['keterangan'] ?? ''));
    $tipeGeometri = trim((string)($input['tipe_geometri'] ?? ''));

    if ($namaObjek === '' || mb_strlen($namaObjek) > 150) {
        $errors[] = 'Nama objek wajib diisi (maksimal 150 karakter).';
    }

    if (!$kategoriId || $kategoriId < 1) {
        $errors[] = 'Kategori wajib dipilih.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM kategori WHERE id = ?');
        $stmt->execute([$kategoriId]);
        if (!$stmt->fetch()) {
            $errors[] = 'Kategori yang dipilih tidak ditemukan.';
        }
    }

    if (!in_array($tipeGeometri, ['marker', 'circle', 'polygon'], true)) {
        $errors[] = 'Tipe geometri harus marker, circle, atau polygon.';
    }

    $latitude = null;
    $longitude = null;
    $radiusMeter = null;
    $koordinatJson = null;

    if ($tipeGeometri === 'marker') {
        $latRaw = $input['latitude'] ?? null;
        $lngRaw = $input['longitude'] ?? null;
        if (!is_valid_lat_lng($latRaw, $lngRaw)) {
            $errors[] = 'Marker wajib memiliki Latitude (-90 s.d. 90) dan Longitude (-180 s.d. 180) yang valid.';
        } else {
            $latitude = round((float)$latRaw, 8);
            $longitude = round((float)$lngRaw, 8);
        }
    } elseif ($tipeGeometri === 'circle') {
        $latRaw = $input['latitude'] ?? null;
        $lngRaw = $input['longitude'] ?? null;
        $radRaw = $input['radius_meter'] ?? null;

        if (!is_valid_lat_lng($latRaw, $lngRaw)) {
            $errors[] = 'Circle wajib memiliki titik pusat Latitude dan Longitude yang valid.';
        } else {
            $latitude = round((float)$latRaw, 8);
            $longitude = round((float)$lngRaw, 8);
        }

        if (!is_numeric($radRaw) || (float)$radRaw <= 0 || (float)$radRaw > 50000) {
            $errors[] = 'Radius Circle wajib berupa angka lebih dari 0 dan maksimal 50.000 meter.';
        } else {
            $radiusMeter = round((float)$radRaw, 2);
        }
    } elseif ($tipeGeometri === 'polygon') {
        $polyRaw = $input['koordinat_json'] ?? ($input['geojson'] ?? null);
        $polyResult = validate_and_normalize_polygon_json($polyRaw);
        if ($polyResult === null) {
            $errors[] = 'Polygon wajib memiliki koordinat valid minimal 3 titik (format JSON [[lat,lng],...] atau GeoJSON Polygon).';
        } else {
            $koordinatJson = $polyResult['json'];
            $latitude = $polyResult['centroid'][0];
            $longitude = $polyResult['centroid'][1];
        }
    }

    $geojsonGeom = empty($errors)
        ? build_objek_geojson_geometry($tipeGeometri, $latitude, $longitude, $koordinatJson)
        : null;
    $geojsonJson = $geojsonGeom !== null
        ? json_encode($geojsonGeom, JSON_UNESCAPED_SLASHES)
        : null;

    return [
        'valid'  => empty($errors),
        'errors' => $errors,
        'data'   => [
            'kategori_id'      => (int)$kategoriId,
            'nama_objek'       => $namaObjek,
            'kecamatan'        => mb_substr($kecamatan, 0, 60),
            'alamat'           => $alamat !== '' ? $alamat : null,
            'status_kepenuhan' => $statusKepenuhan,
            'jenis_olah'       => $jenisOlah,
            'status_kondisi'   => $statusKondisi !== '' ? mb_substr($statusKondisi, 0, 50) : null,
            'keterangan'       => $keterangan !== '' ? $keterangan : null,
            'tipe_geometri'    => $tipeGeometri,
            'latitude'         => $latitude,
            'longitude'        => $longitude,
            'radius_meter'     => $radiusMeter,
            'koordinat_json'   => $koordinatJson,
            'geojson'          => $geojsonJson,
        ],
    ];
}

/**
 * Validasi dan penyimpanan upload foto profil secara aman.
 */
function handle_profile_photo_upload(array $file, ?string $oldPhoto = null): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['uploaded' => false, 'filename' => $oldPhoto, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['uploaded' => false, 'filename' => null, 'error' => 'Gagal mengunggah file foto. Kode error: ' . $file['error']];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['uploaded' => false, 'filename' => null, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['uploaded' => false, 'filename' => null, 'error' => 'Format foto harus JPG, JPEG, PNG, atau WebP.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedMimes[$mime])) {
        return ['uploaded' => false, 'filename' => null, 'error' => 'Tipe file tidak valid. Pastikan file benar-benar gambar JPG, PNG, atau WebP.'];
    }

    // Pastikan benar-benar image yang bisa dibaca
    if (@getimagesize($file['tmp_name']) === false) {
        return ['uploaded' => false, 'filename' => null, 'error' => 'File gambar rusak atau tidak valid.'];
    }

    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeFilename = 'profil_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $allowedMimes[$mime];
    $destination = $uploadDir . '/' . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['uploaded' => false, 'filename' => null, 'error' => 'Gagal menyimpan file foto ke folder uploads.'];
    }

    // Hapus foto lama jika ada
    if (!empty($oldPhoto)) {
        $oldPath = $uploadDir . '/' . basename($oldPhoto);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['uploaded' => true, 'filename' => $safeFilename, 'error' => null];
}

/**
 * Mengirim respons JSON terstandar.
 */
function send_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Membaca payload request JSON atau form-urlencoded.
 */
function get_request_data(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}
