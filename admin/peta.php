<?php
/**
 * Halaman Kelola Peta (Admin) - TPScoredinates
 * Leaflet 1.9.4 + Leaflet-Geoman Free + GeoJSON + MySQL PDO
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo           = get_db();
$categories    = get_all_categories($pdo);
$kecamatanList = get_kecamatan_list();

$pageTitle      = 'Kelola Peta | TPScoredinates';
$basePrefix     = '../';
$isAdminLayout  = true;
$activeAdmin    = 'peta';
$adminHeading   = 'Kelola Peta';
$includeLeaflet = true;
$includeGeoman  = true;
$extraScripts   = [
    'assets/js/map-utils.js',
    'assets/js/map-admin.js',
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Toolbar Header Ringkas -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3" style="border-bottom: 2px solid var(--tps-black);">
  <div class="small text-tps-muted">
    <?php if (is_admin_readonly()): ?>
      Mode <strong class="text-brutal">Read-Only</strong>: Anda dapat menelusuri Marker, Circle, dan Polygon pada peta tanpa mengubah data.
    <?php else: ?>
      Toolbar kiri peta: gambar <strong class="text-brutal">Marker</strong>, <strong class="text-brutal">Circle</strong> (meter), atau <strong class="text-brutal">Polygon</strong>.
      Mode <strong class="text-brutal">Edit, Drag, Cut, dan Remove</strong> tersimpan otomatis ke database.
    <?php endif; ?>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="fasilitas.php" class="btn btn-tps-outline btn-sm">
      <i data-lucide="table-2" class="icon-sm" aria-hidden="true"></i>
      <span>Data Lokasi</span>
    </a>
    <button type="button" class="btn btn-tps-secondary btn-sm" id="btnAdminResetView">
      <i data-lucide="crosshair" class="icon-sm" aria-hidden="true"></i>
      <span>Pusat Banjarmasin</span>
    </button>
    <button type="button" class="btn btn-tps-primary btn-sm" id="btnReloadMapData">
      <i data-lucide="refresh-cw" class="icon-sm" aria-hidden="true"></i>
      <span>Muat Ulang</span>
    </button>
  </div>
</div>

<!-- Workspace Peta + Daftar Lokasi -->
<div class="row g-3">
  <div class="col-xl-9">
    <div class="tps-map-frame">
      <div id="mapAdmin"
           data-csrf="<?= e(csrf_token()) ?>"
           data-readonly="<?= is_admin_readonly() ? '1' : '0' ?>"
           aria-label="Editor Peta TPScoredinates"></div>
    </div>
  </div>

  <div class="col-xl-3">
    <aside class="tps-map-panel tps-inspector-list">
      <div class="tps-map-panel-header">
        <h2 class="h6 mb-0">Daftar Lokasi</h2>
        <span class="tps-tag tps-tag-yellow tabular-nums" style="padding:2px 8px;" id="adminMapCount">0</span>
      </div>

      <div class="p-3 pb-2" style="border-bottom: 2px solid var(--tps-black);">
        <div class="tps-search-wrap">
          <span class="tps-search-icon" aria-hidden="true"><i data-lucide="search" class="icon-sm"></i></span>
          <input type="text" id="adminMapSearch" class="form-control form-control-sm" placeholder="Cari lokasi di peta...">
        </div>
      </div>

      <div class="overflow-auto flex-grow-1" id="adminObjectList">
        <div class="text-center text-tps-muted small py-4">Memuat daftar lokasi...</div>
      </div>

      <div class="px-3 py-2 text-brutal font-monospace" style="font-size:11px;background:var(--tps-gray);border-top:2px solid var(--tps-black);">
        Koordinat WGS84 / GeoJSON
      </div>
    </aside>
  </div>
</div>

<!-- Modal Form Tambah / Edit Lokasi -->
<div class="modal fade" id="objekModal" tabindex="-1" aria-labelledby="objekModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" id="objekForm" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="objekModalLabel">Simpan Lokasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" id="objek_id" name="id" value="">
        <input type="hidden" id="objek_tipe_geometri" name="tipe_geometri" value="marker">

        <div class="tps-surface-subtle px-3 py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
          <span>Geometri: <strong id="modalGeometriBadge" class="text-brutal text-uppercase">MARKER</strong></span>
          <span class="tps-coord text-brutal fw-semibold">WGS84 / EPSG:4326</span>
        </div>

        <div class="row g-3">
          <div class="col-md-7">
            <label for="objek_nama" class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="objek_nama" name="nama_objek" maxlength="150" required placeholder="Contoh: TPS3R Pekauman">
          </div>
          <div class="col-md-5">
            <label for="objek_kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="objek_kategori" name="kategori_id" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>"
                        data-default-type="<?= e($cat['tipe_default']) ?>"
                        data-color="<?= e($cat['warna_hex']) ?>">
                  <?= e($cat['nama_kategori']) ?> (<?= e($cat['tipe_default']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-5">
            <label for="objek_kecamatan" class="form-label">Kecamatan</label>
            <select class="form-select" id="objek_kecamatan" name="kecamatan">
              <option value="Kota Banjarmasin">Kota Banjarmasin (Umum)</option>
              <?php foreach ($kecamatanList as $kec): ?>
                <option value="<?= e($kec) ?>"><?= e($kec) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-7">
            <label for="objek_alamat" class="form-label">Alamat</label>
            <input type="text" class="form-control" id="objek_alamat" name="alamat" placeholder="Jalan, kelurahan, atau patokan lokasi">
          </div>

          <!-- Koordinat Marker & Circle -->
          <div class="col-md-4" id="groupLatLngLat">
            <label for="objek_lat" class="form-label">Latitude <span class="text-danger">*</span></label>
            <input type="number" step="0.00000001" class="form-control form-control-sm font-monospace" id="objek_lat" name="latitude">
          </div>
          <div class="col-md-4" id="groupLatLngLng">
            <label for="objek_lng" class="form-label">Longitude <span class="text-danger">*</span></label>
            <input type="number" step="0.00000001" class="form-control form-control-sm font-monospace" id="objek_lng" name="longitude">
          </div>

          <!-- Radius Circle -->
          <div class="col-md-4 d-none" id="groupRadius">
            <label for="objek_radius" class="form-label">Radius (Meter) <span class="text-danger">*</span></label>
            <input type="number" step="1" min="1" max="50000" class="form-control form-control-sm font-monospace" id="objek_radius" name="radius_meter" placeholder="400">
            <div class="form-text">Jangkauan layanan dalam meter.</div>
          </div>

          <!-- Koordinat Polygon -->
          <div class="col-12 d-none" id="groupPolygonJson">
            <label for="objek_koordinat_json" class="form-label">Koordinat Polygon (JSON / GeoJSON) <span class="text-danger">*</span></label>
            <textarea class="form-control form-control-sm font-monospace" id="objek_koordinat_json" name="koordinat_json" rows="3"></textarea>
            <div class="form-text">Terisi otomatis dari gambar Polygon. Mendukung format <code>[[lat,lng],...]</code> atau GeoJSON Polygon.</div>
          </div>

          <div class="col-12">
            <label for="objek_keterangan" class="form-label">Keterangan</label>
            <textarea class="form-control" id="objek_keterangan" name="keterangan" rows="3" placeholder="Deskripsi lokasi, jangkauan layanan, atau catatan zona..."></textarea>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-tps-outline" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-tps-primary" id="btnSaveObjek">
          <i data-lucide="check" class="icon-sm" aria-hidden="true"></i>
          <span>Simpan</span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
