<?php
/**
 * Halaman Peta Interaktif Publik - TPScoredinates
 * Leaflet.js 1.9.4 + OpenStreetMap + GeoJSON (Marker, Circle, Polygon)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo        = get_db();
$categories = get_all_categories($pdo);

$pageTitle      = 'Peta Persebaran TPS | TPScoredinates';
$activePage     = 'peta';
$includeLeaflet = true;
$extraScripts   = [
    'assets/js/map-utils.js',
    'assets/js/map-public.js',
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container-fluid px-3 px-lg-4 py-4">
  <!-- Header Halaman Peta -->
  <div class="tps-page-header d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
      <div class="tps-meta-label mb-1">Banjarmasin, Kalimantan Selatan &bull; WGS84</div>
      <h1 class="tps-page-title mb-0">Peta Persebaran TPS</h1>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="tps-tag tps-tag-yellow tabular-nums" id="mapResultCount">Memuat data...</span>
      <button type="button" class="btn btn-tps-outline btn-sm" id="btnResetView">
        <i data-lucide="crosshair" class="icon-sm" aria-hidden="true"></i>
        <span>Tampilan Awal</span>
      </button>
    </div>
  </div>

  <!-- Filter Ringkas -->
  <div class="tps-surface p-3 mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <label for="filterSearch" class="form-label mb-1">Cari Lokasi</label>
        <div class="tps-search-wrap">
          <span class="tps-search-icon" aria-hidden="true"><i data-lucide="search" class="icon-sm"></i></span>
          <input type="text" id="filterSearch" class="form-control form-control-sm" placeholder="Nama lokasi, alamat, atau kategori...">
        </div>
      </div>
      <div class="col-sm-6 col-md-4">
        <label for="filterKategori" class="form-label mb-1">Kategori</label>
        <select id="filterKategori" class="form-select form-select-sm">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['nama_kategori']) ?> (<?= (int)$cat['jumlah_objek'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label for="filterGeometri" class="form-label mb-1">Geometri</label>
        <select id="filterGeometri" class="form-select form-select-sm">
          <option value="">Semua Tipe</option>
          <option value="marker">Marker</option>
          <option value="circle">Circle</option>
          <option value="polygon">Polygon</option>
        </select>
      </div>
      <div class="col-md-2">
        <button type="button" id="btnResetFilter" class="btn btn-tps-outline btn-sm w-100">
          <i data-lucide="rotate-ccw" class="icon-sm" aria-hidden="true"></i>
          <span>Reset Filter</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Peta & Legenda -->
  <div class="row g-3">
    <div class="col-lg-9">
      <div class="tps-map-frame">
        <div id="mapPublic" aria-label="Peta Persebaran TPS Kota Banjarmasin"></div>
      </div>
    </div>

    <div class="col-lg-3">
      <aside class="tps-map-panel h-100">
        <div class="tps-map-panel-header">
          <h2 class="h6 mb-0">Legenda</h2>
          <span class="tps-tag tps-tag-black tabular-nums" style="font-size:11px;padding:2px 7px;"><?= count($categories) ?> kategori</span>
        </div>

        <div class="tps-map-panel-body flex-grow-1 d-flex flex-column">
          <div class="tps-meta-label mb-2">Kategori Lokasi</div>
          <div class="mb-4">
            <?php foreach ($categories as $cat): ?>
              <div class="tps-legend-item">
                <?php if ($cat['tipe_default'] === 'circle'): ?>
                  <span class="legend-shape-circle" style="border-color:<?= e($cat['warna_hex']) ?>;background:<?= e($cat['warna_hex']) ?>28;"></span>
                <?php elseif ($cat['tipe_default'] === 'polygon'): ?>
                  <span class="legend-shape-polygon" style="border-color:<?= e($cat['warna_hex']) ?>;background:<?= e($cat['warna_hex']) ?>28;"></span>
                <?php else: ?>
                  <span class="color-dot" style="background:<?= e($cat['warna_hex']) ?>;"></span>
                <?php endif; ?>
                <span class="flex-grow-1 text-truncate fw-medium" title="<?= e($cat['nama_kategori']) ?>"><?= e($cat['nama_kategori']) ?></span>
                <span class="fw-bold tabular-nums" style="font-size:12px;"><?= (int)$cat['jumlah_objek'] ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="tps-meta-label mb-2">Tipe Geometri</div>
          <div class="d-flex flex-column gap-2 mb-4 small text-tps-muted">
            <div class="d-flex align-items-center gap-2">
              <i data-lucide="map-pin" class="icon-sm text-brutal" aria-hidden="true"></i>
              <span><strong class="text-brutal">Marker:</strong> Titik koordinat fasilitas</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <i data-lucide="circle-dot" class="icon-sm text-brutal" aria-hidden="true"></i>
              <span><strong class="text-brutal">Circle:</strong> Radius layanan (meter)</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <i data-lucide="pentagon" class="icon-sm text-brutal" aria-hidden="true"></i>
              <span><strong class="text-brutal">Polygon:</strong> Area atau zona pengelolaan</span>
            </div>
          </div>

          <div class="mt-auto pt-3 text-tps-muted" style="border-top: 2px solid var(--tps-black);font-size:11.5px;line-height:1.5;">
            Klik objek pada peta untuk melihat koordinat, kategori, alamat, dan keterangan lengkap.
          </div>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
