<?php
/**
 * CRUD Data Lokasi (Admin) - TPScoredinates
 * Tersinkronisasi langsung dengan Peta Publik & Editor Peta Admin
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo           = get_db();
$hasGeojson    = ensure_geojson_column($pdo);
$categories    = get_all_categories($pdo);
$kecamatanList = get_kecamatan_list();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_permission('fasilitas.php');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Token keamanan (CSRF) tidak valid. Silakan coba lagi.');
        header('Location: fasilitas.php');
        exit;
    }

    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'create') {
        $validation = validate_objek_payload($pdo, $_POST);
        if (!$validation['valid']) {
            set_flash('danger', implode(' ', $validation['errors']));
        } else {
            $d = $validation['data'];
            if ($hasGeojson) {
                $stmt = $pdo->prepare('
                    INSERT INTO objek_spasial
                        (kategori_id, nama_objek, kecamatan, alamat, status_kepenuhan, jenis_olah, status_kondisi, keterangan, tipe_geometri, latitude, longitude, radius_meter, koordinat_json, geojson)
                    VALUES
                        (:kategori_id, :nama_objek, :kecamatan, :alamat, :status_kepenuhan, :jenis_olah, :status_kondisi, :keterangan, :tipe_geometri, :latitude, :longitude, :radius_meter, :koordinat_json, :geojson)
                ');
                $stmt->execute([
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
                ]);
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO objek_spasial
                        (kategori_id, nama_objek, kecamatan, alamat, status_kepenuhan, jenis_olah, status_kondisi, keterangan, tipe_geometri, latitude, longitude, radius_meter, koordinat_json)
                    VALUES
                        (:kategori_id, :nama_objek, :kecamatan, :alamat, :status_kepenuhan, :jenis_olah, :status_kondisi, :keterangan, :tipe_geometri, :latitude, :longitude, :radius_meter, :koordinat_json)
                ');
                $stmt->execute([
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
                ]);
            }
            set_flash('success', 'Data lokasi "' . $d['nama_objek'] . '" berhasil ditambahkan.');
        }
        header('Location: fasilitas.php');
        exit;
    }

    if ($action === 'update') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $validation = validate_objek_payload($pdo, $_POST);

        if (!$id || $id < 1) {
            set_flash('danger', 'ID lokasi tidak valid.');
        } elseif (!$validation['valid']) {
            set_flash('danger', implode(' ', $validation['errors']));
        } else {
            $d = $validation['data'];
            if ($hasGeojson) {
                $stmt = $pdo->prepare('
                    UPDATE objek_spasial
                    SET kategori_id = :kategori_id,
                        nama_objek = :nama_objek,
                        kecamatan = :kecamatan,
                        alamat = :alamat,
                        keterangan = :keterangan,
                        tipe_geometri = :tipe_geometri,
                        latitude = :latitude,
                        longitude = :longitude,
                        radius_meter = :radius_meter,
                        koordinat_json = :koordinat_json,
                        geojson = :geojson
                    WHERE id = :id
                ');
                $stmt->execute([
                    ':kategori_id'    => $d['kategori_id'],
                    ':nama_objek'     => $d['nama_objek'],
                    ':kecamatan'      => $d['kecamatan'],
                    ':alamat'         => $d['alamat'],
                    ':keterangan'     => $d['keterangan'],
                    ':tipe_geometri'  => $d['tipe_geometri'],
                    ':latitude'       => $d['latitude'],
                    ':longitude'      => $d['longitude'],
                    ':radius_meter'   => $d['radius_meter'],
                    ':koordinat_json' => $d['koordinat_json'],
                    ':geojson'        => $d['geojson'],
                    ':id'             => $id,
                ]);
            } else {
                $stmt = $pdo->prepare('
                    UPDATE objek_spasial
                    SET kategori_id = :kategori_id,
                        nama_objek = :nama_objek,
                        kecamatan = :kecamatan,
                        alamat = :alamat,
                        keterangan = :keterangan,
                        tipe_geometri = :tipe_geometri,
                        latitude = :latitude,
                        longitude = :longitude,
                        radius_meter = :radius_meter,
                        koordinat_json = :koordinat_json
                    WHERE id = :id
                ');
                $stmt->execute([
                    ':kategori_id'    => $d['kategori_id'],
                    ':nama_objek'     => $d['nama_objek'],
                    ':kecamatan'      => $d['kecamatan'],
                    ':alamat'         => $d['alamat'],
                    ':keterangan'     => $d['keterangan'],
                    ':tipe_geometri'  => $d['tipe_geometri'],
                    ':latitude'       => $d['latitude'],
                    ':longitude'      => $d['longitude'],
                    ':radius_meter'   => $d['radius_meter'],
                    ':koordinat_json' => $d['koordinat_json'],
                    ':id'             => $id,
                ]);
            }
            set_flash('success', 'Data lokasi "' . $d['nama_objek'] . '" berhasil diperbarui.');
        }
        header('Location: fasilitas.php');
        exit;
    }

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            set_flash('danger', 'ID lokasi tidak valid.');
        } else {
            $delStmt = $pdo->prepare('DELETE FROM objek_spasial WHERE id = ?');
            $delStmt->execute([$id]);
            set_flash('success', 'Data lokasi berhasil dihapus.');
        }
        header('Location: fasilitas.php');
        exit;
    }
}

$search    = trim((string)($_GET['q'] ?? ''));
$katFilter = filter_var($_GET['kategori_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$geoFilter = trim((string)($_GET['tipe'] ?? ''));
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 10;

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(LOWER(o.nama_objek) LIKE :q1 OR LOWER(COALESCE(o.alamat, \'\')) LIKE :q2 OR LOWER(COALESCE(o.keterangan, \'\')) LIKE :q3)';
    $qLower = '%' . mb_strtolower($search, 'UTF-8') . '%';
    $params[':q1'] = $qLower;
    $params[':q2'] = $qLower;
    $params[':q3'] = $qLower;
}
if ($katFilter > 0) {
    $where[] = 'o.kategori_id = :kategori_id';
    $params[':kategori_id'] = $katFilter;
}
if (in_array($geoFilter, ['marker', 'circle', 'polygon'], true)) {
    $where[] = 'o.tipe_geometri = :tipe';
    $params[':tipe'] = $geoFilter;
}

$whereSql = !empty($where) ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM objek_spasial o {$whereSql}");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$dataSql = "
    SELECT o.id, o.kategori_id, o.nama_objek, o.kecamatan, o.alamat, o.keterangan,
           o.tipe_geometri, o.latitude, o.longitude, o.radius_meter, o.koordinat_json,
           k.nama_kategori, k.warna_hex
    FROM objek_spasial o
    INNER JOIN kategori k ON k.id = o.kategori_id
    {$whereSql}
    ORDER BY o.id DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$pageTitle     = 'Data Lokasi | TPScoredinates';
$basePrefix    = '../';
$isAdminLayout = true;
$activeAdmin   = 'fasilitas';
$adminHeading  = 'Data Lokasi';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 pb-3 mb-3" style="border-bottom: 2px solid var(--tps-black);">
  <div>
    <div class="tps-meta-label mb-1">Manajemen Spasial</div>
    <p class="text-tps-muted small mb-0">Kelola lokasi fasilitas persampahan, radius layanan, dan zona pengelolaan.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="peta.php" class="btn btn-tps-secondary btn-sm">
      <i data-lucide="map" class="icon-sm" aria-hidden="true"></i>
      <span><?= is_admin_readonly() ? 'Lihat Peta' : 'Gambar di Peta' ?></span>
    </a>
    <?php if (can_write_data()): ?>
      <button type="button" class="btn btn-tps-primary btn-sm" id="btnTambahFasilitas">
        <i data-lucide="plus" class="icon-sm" aria-hidden="true"></i>
        <span>Tambah Lokasi</span>
      </button>
    <?php endif; ?>
  </div>
</div>

<!-- Filter Bar -->
<form method="GET" action="fasilitas.php" class="tps-surface p-3 mb-4">
  <div class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label mb-1">Cari Lokasi</label>
      <div class="tps-search-wrap">
        <span class="tps-search-icon" aria-hidden="true"><i data-lucide="search" class="icon-sm"></i></span>
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama lokasi, alamat, atau keterangan...">
      </div>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label mb-1">Kategori</label>
      <select name="kategori_id" class="form-select form-select-sm">
        <option value="">Semua Kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $katFilter === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['nama_kategori']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label mb-1">Geometri</label>
      <select name="tipe" class="form-select form-select-sm">
        <option value="">Semua</option>
        <option value="marker" <?= $geoFilter === 'marker' ? 'selected' : '' ?>>Marker</option>
        <option value="circle" <?= $geoFilter === 'circle' ? 'selected' : '' ?>>Circle</option>
        <option value="polygon" <?= $geoFilter === 'polygon' ? 'selected' : '' ?>>Polygon</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-tps-primary btn-sm flex-fill">Filter</button>
      <a href="fasilitas.php" class="btn btn-tps-outline btn-sm">Reset</a>
    </div>
  </div>
</form>

<!-- Tabel Data Lokasi -->
<div class="tps-surface overflow-hidden">
  <div class="table-responsive">
    <table class="table tps-table">
      <thead>
        <tr>
          <th style="width:64px;">ID</th>
          <th>Nama Lokasi</th>
          <th>Kategori</th>
          <th>Geometri &amp; Koordinat</th>
          <th>Alamat</th>
          <th>Keterangan</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="7">
              <div class="tps-empty">
                <div class="tps-empty-icon"><i data-lucide="map-pin-off" aria-hidden="true"></i></div>
                <div class="tps-empty-title">Belum ada data lokasi</div>
                <div class="small">Tidak ada data lokasi yang sesuai dengan filter pencarian.</div>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td class="text-tps-muted fw-semibold tabular-nums">#<?= (int)$row['id'] ?></td>
              <td>
                <div class="fw-semibold"><?= e($row['nama_objek']) ?></div>
                <div class="text-tps-muted" style="font-size:11.5px;"><?= e($row['kecamatan'] ?: 'Kota Banjarmasin') ?></div>
              </td>
              <td>
                <span class="d-inline-flex align-items-center gap-2 text-nowrap">
                  <span class="color-dot" style="background:<?= e($row['warna_hex']) ?>;"></span>
                  <span class="small"><?= e($row['nama_kategori']) ?></span>
                </span>
              </td>
              <td>
                <?= render_geometri_badge($row['tipe_geometri']) ?>
                <div class="tps-coord mt-1">
                  <?php if ($row['latitude'] !== null && $row['longitude'] !== null): ?>
                    <?= number_format((float)$row['latitude'], 5) ?>, <?= number_format((float)$row['longitude'], 5) ?>
                  <?php endif; ?>
                  <?php if ($row['tipe_geometri'] === 'circle' && $row['radius_meter']): ?>
                    (R <?= number_format((float)$row['radius_meter'], 0, ',', '.') ?> m)
                  <?php endif; ?>
                </div>
              </td>
              <td class="small text-tps-muted" style="max-width:200px;"><?= e($row['alamat'] ?: '-') ?></td>
              <td class="small text-tps-muted" style="max-width:210px;"><?= e($row['keterangan'] ?: '-') ?></td>
              <td class="text-end text-nowrap">
                <div class="d-inline-flex gap-1">
                  <a href="peta.php?focus=<?= (int)$row['id'] ?>" class="btn btn-tps-outline btn-tps-icon" title="Lihat di Peta">
                    <i data-lucide="map-pin" class="icon-sm" aria-hidden="true"></i>
                  </a>
                  <?php if (can_write_data()): ?>
                    <button type="button"
                            class="btn btn-tps-info btn-tps-icon js-edit-fasilitas"
                            data-obj="<?= e(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                            title="Edit Lokasi">
                      <i data-lucide="pencil" class="icon-sm" aria-hidden="true"></i>
                    </button>
                    <form method="POST" action="fasilitas.php" class="d-inline" onsubmit="return confirm('Hapus lokasi &quot;<?= e($row['nama_objek']) ?>&quot; secara permanen?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                      <button type="submit" class="btn btn-tps-danger btn-tps-icon" title="Hapus Lokasi">
                        <i data-lucide="trash-2" class="icon-sm" aria-hidden="true"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <div class="tps-pagination-bar">
      <div class="small fw-medium text-brutal tabular-nums">Halaman <?= $page ?> dari <?= $totalPages ?> (Total <?= $totalRows ?> lokasi)</div>
      <nav aria-label="Navigasi halaman">
        <ul class="pagination pagination-sm mb-0">
          <?php
            $baseQuery = $_GET;
            unset($baseQuery['page']);
            $buildUrl = static function (int $p) use ($baseQuery): string {
                $baseQuery['page'] = $p;
                return 'fasilitas.php?' . http_build_query($baseQuery);
            };
          ?>
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e($buildUrl(max(1, $page - 1))) ?>">&laquo;</a>
          </li>
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl($p)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e($buildUrl(min($totalPages, $page + 1))) ?>">&raquo;</a>
          </li>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah / Edit Lokasi -->
<div class="modal fade" id="fasilitasModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form method="POST" action="fasilitas.php" class="modal-content" id="fasilitasForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="f_action" value="create">
      <input type="hidden" name="id" id="f_id" value="">

      <div class="modal-header">
        <h5 class="modal-title" id="fasilitasModalTitle">Tambah Lokasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-7">
            <label for="f_nama" class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="f_nama" name="nama_objek" maxlength="150" required placeholder="Contoh: TPS3R Pekauman">
          </div>
          <div class="col-md-5">
            <label for="f_kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="f_kategori" name="kategori_id" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" data-default-type="<?= e($cat['tipe_default']) ?>">
                  <?= e($cat['nama_kategori']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-5">
            <label for="f_kecamatan" class="form-label">Kecamatan</label>
            <select class="form-select" id="f_kecamatan" name="kecamatan">
              <option value="Kota Banjarmasin">Kota Banjarmasin (Umum)</option>
              <?php foreach ($kecamatanList as $kec): ?>
                <option value="<?= e($kec) ?>"><?= e($kec) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-7">
            <label for="f_alamat" class="form-label">Alamat</label>
            <input type="text" class="form-control" id="f_alamat" name="alamat" placeholder="Nama jalan, kelurahan, atau patokan lokasi">
          </div>

          <div class="col-md-4">
            <label for="f_tipe" class="form-label">Geometri <span class="text-danger">*</span></label>
            <select class="form-select" id="f_tipe" name="tipe_geometri" required>
              <option value="marker">Marker (Point)</option>
              <option value="circle">Circle (Radius)</option>
              <option value="polygon">Polygon (Area)</option>
            </select>
          </div>

          <div class="col-md-4" id="f_group_lat">
            <label for="f_lat" class="form-label">Latitude <span class="text-danger">*</span></label>
            <input type="number" step="0.00000001" class="form-control font-monospace" id="f_lat" name="latitude" placeholder="-3.31940000">
          </div>
          <div class="col-md-4" id="f_group_lng">
            <label for="f_lng" class="form-label">Longitude <span class="text-danger">*</span></label>
            <input type="number" step="0.00000001" class="form-control font-monospace" id="f_lng" name="longitude" placeholder="114.59080000">
          </div>

          <div class="col-md-4 d-none" id="f_group_radius">
            <label for="f_radius" class="form-label">Radius (Meter) <span class="text-danger">*</span></label>
            <input type="number" step="1" min="1" max="50000" class="form-control font-monospace" id="f_radius" name="radius_meter" placeholder="400">
          </div>

          <div class="col-12 d-none" id="f_group_poly">
            <label for="f_poly" class="form-label">Koordinat Polygon (JSON / GeoJSON) <span class="text-danger">*</span></label>
            <textarea class="form-control font-monospace small" id="f_poly" name="koordinat_json" rows="3" placeholder="[[-3.3200,114.5900],[-3.3200,114.5950],[-3.3250,114.5950],[-3.3250,114.5900]]"></textarea>
            <div class="form-text">Minimal 3 titik. Mendukung <code>[[lat,lng],...]</code> maupun GeoJSON Polygon.</div>
          </div>

          <div class="col-12">
            <label for="f_keterangan" class="form-label">Keterangan</label>
            <textarea class="form-control" id="f_keterangan" name="keterangan" rows="3"></textarea>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-tps-outline" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-tps-primary">
          <i data-lucide="check" class="icon-sm" aria-hidden="true"></i>
          <span>Simpan</span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = [
    '<script>
    document.addEventListener("DOMContentLoaded", function () {
      const modalEl = document.getElementById("fasilitasModal");
      const modal = new bootstrap.Modal(modalEl);
      const form = document.getElementById("fasilitasForm");
      const title = document.getElementById("fasilitasModalTitle");

      const fAction = document.getElementById("f_action");
      const fId = document.getElementById("f_id");
      const fNama = document.getElementById("f_nama");
      const fKat = document.getElementById("f_kategori");
      const fKec = document.getElementById("f_kecamatan");
      const fAlamat = document.getElementById("f_alamat");
      const fTipe = document.getElementById("f_tipe");
      const fLat = document.getElementById("f_lat");
      const fLng = document.getElementById("f_lng");
      const fRadius = document.getElementById("f_radius");
      const fPoly = document.getElementById("f_poly");
      const fKet = document.getElementById("f_keterangan");

      const grpLat = document.getElementById("f_group_lat");
      const grpLng = document.getElementById("f_group_lng");
      const grpRad = document.getElementById("f_group_radius");
      const grpPoly = document.getElementById("f_group_poly");

      function updateGeoFields(tipe) {
        if (tipe === "marker") {
          grpLat.classList.remove("d-none");
          grpLng.classList.remove("d-none");
          grpRad.classList.add("d-none");
          grpPoly.classList.add("d-none");
          fLat.required = true; fLng.required = true; fRadius.required = false; fPoly.required = false;
        } else if (tipe === "circle") {
          grpLat.classList.remove("d-none");
          grpLng.classList.remove("d-none");
          grpRad.classList.remove("d-none");
          grpPoly.classList.add("d-none");
          fLat.required = true; fLng.required = true; fRadius.required = true; fPoly.required = false;
        } else {
          grpLat.classList.add("d-none");
          grpLng.classList.add("d-none");
          grpRad.classList.add("d-none");
          grpPoly.classList.remove("d-none");
          fLat.required = false; fLng.required = false; fRadius.required = false; fPoly.required = true;
        }
      }

      fTipe.addEventListener("change", () => updateGeoFields(fTipe.value));

      const btnTambah = document.getElementById("btnTambahFasilitas");
      if (btnTambah) {
        btnTambah.addEventListener("click", () => {
          form.reset();
          fAction.value = "create";
          fId.value = "";
          title.textContent = "Tambah Lokasi";
          fTipe.value = "marker";
          updateGeoFields("marker");
          modal.show();
        });
      }

      document.querySelectorAll(".js-edit-fasilitas").forEach(btn => {
        btn.addEventListener("click", () => {
          const obj = JSON.parse(btn.dataset.obj);
          form.reset();
          fAction.value = "update";
          fId.value = obj.id;
          title.textContent = "Edit Lokasi #" + obj.id;
          fNama.value = obj.nama_objek || "";
          fKat.value = obj.kategori_id || "";
          fKec.value = obj.kecamatan || "Kota Banjarmasin";
          fAlamat.value = obj.alamat || "";
          fTipe.value = obj.tipe_geometri || "marker";
          fLat.value = obj.latitude ?? "";
          fLng.value = obj.longitude ?? "";
          fRadius.value = obj.radius_meter ?? "";
          fPoly.value = obj.koordinat_json || "";
          fKet.value = obj.keterangan || "";
          updateGeoFields(fTipe.value);
          modal.show();
        });
      });
    });
    </script>'
];
require_once __DIR__ . '/../includes/footer.php';
?>
