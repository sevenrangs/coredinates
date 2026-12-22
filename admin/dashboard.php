<?php
/**
 * Dashboard Admin - TPScoredinates
 * Editorial Data Layout: Ringkasan, Peta Persebaran, Kategori, Wilayah, Data Terbaru
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo   = get_db();
$stats = get_dashboard_statistics($pdo);

$recentStmt = $pdo->query('
    SELECT o.id, o.nama_objek, o.kecamatan, o.alamat, o.tipe_geometri, o.latitude, o.longitude, o.radius_meter, o.updated_at, k.nama_kategori, k.warna_hex
    FROM objek_spasial o
    INNER JOIN kategori k ON k.id = o.kategori_id
    ORDER BY o.updated_at DESC, o.id DESC
    LIMIT 6
');
$recentObjects = $recentStmt->fetchAll();

$totalAll = max(1, $stats['total_fasilitas']);

$pageTitle      = 'Dashboard | TPScoredinates';
$basePrefix     = '../';
$isAdminLayout  = true;
$activeAdmin    = 'dashboard';
$adminHeading   = 'Dashboard';
$includeLeaflet = true;
$extraScripts   = [
    'assets/js/map-utils.js',
    '<script>
    document.addEventListener("DOMContentLoaded", async function () {
      const el = document.getElementById("mapDashboard");
      if (!el || !window.TPScoredinatesMap) return;
      const utils = window.TPScoredinatesMap;
      const map = L.map("mapDashboard", {
        center: utils.BANJARMASIN_CENTER,
        zoom: 12,
        zoomControl: true
      });
      utils.createOsmBasemap().addTo(map);
      try {
        const res = await fetch("../api/objek-list.php?format=geojson");
        const geojson = await res.json();
        const features = Array.isArray(geojson.features) ? geojson.features : [];
        const group = L.featureGroup().addTo(map);
        features.forEach(f => {
          const layer = utils.createLayerFromObject(f, { isAdmin: false });
          if (layer) group.addLayer(layer);
        });
        if (features.length > 0 && group.getBounds().isValid()) {
          map.fitBounds(group.getBounds(), { padding: [24, 24], maxZoom: 13 });
        }
      } catch (err) {
        console.error(err);
      }
    });
    </script>',
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Header Aksi Ringkas -->
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 pb-3 mb-4" style="border-bottom: 2px solid var(--tps-black);">
  <div>
    <div class="tps-meta-label mb-1">Banjarmasin, Kalimantan Selatan &bull; EPSG:4326</div>
    <p class="text-tps-muted small mb-0">Ringkasan data lokasi, distribusi kategori, wilayah kecamatan, dan peta persebaran fasilitas persampahan.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="peta.php" class="btn btn-tps-primary btn-sm">
      <i data-lucide="map" class="icon-sm" aria-hidden="true"></i>
      <span><?= is_admin_readonly() ? 'Lihat Peta' : 'Kelola Peta' ?></span>
    </a>
    <?php if (can_write_data()): ?>
      <a href="fasilitas.php" class="btn btn-tps-secondary btn-sm">
        <i data-lucide="plus" class="icon-sm" aria-hidden="true"></i>
        <span>Tambah Lokasi</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Ringkasan Statistik Editorial -->
<div class="tps-stat-grid-5 mb-4">
  <div class="tps-stat-card is-yellow">
    <div class="tps-stat-top">
      <span class="tps-stat-label">Total Lokasi</span>
      <i data-lucide="layers" class="icon-sm" aria-hidden="true"></i>
    </div>
    <div class="tps-stat-value"><?= $stats['total_fasilitas'] ?></div>
    <div class="tps-stat-note">Objek spasial aktif</div>
  </div>
  <div class="tps-stat-card">
    <div class="tps-stat-top">
      <span class="tps-stat-label">Kategori</span>
      <i data-lucide="tag" class="icon-sm" aria-hidden="true"></i>
    </div>
    <div class="tps-stat-value"><?= $stats['total_kategori'] ?></div>
    <div class="tps-stat-note">Kelompok fasilitas</div>
  </div>
  <div class="tps-stat-card">
    <div class="tps-stat-top">
      <span class="tps-stat-label">Marker</span>
      <i data-lucide="map-pin" class="icon-sm" aria-hidden="true"></i>
    </div>
    <div class="tps-stat-value"><?= $stats['total_marker'] ?></div>
    <div class="tps-stat-note">Titik koordinat</div>
  </div>
  <div class="tps-stat-card">
    <div class="tps-stat-top">
      <span class="tps-stat-label">Circle</span>
      <i data-lucide="circle-dot" class="icon-sm" aria-hidden="true"></i>
    </div>
    <div class="tps-stat-value"><?= $stats['total_circle'] ?></div>
    <div class="tps-stat-note">Radius layanan</div>
  </div>
  <div class="tps-stat-card is-blue">
    <div class="tps-stat-top">
      <span class="tps-stat-label">Polygon</span>
      <i data-lucide="pentagon" class="icon-sm" aria-hidden="true"></i>
    </div>
    <div class="tps-stat-value"><?= $stats['total_polygon'] ?></div>
    <div class="tps-stat-note">Zona pengelolaan</div>
  </div>
</div>

<!-- Peta Persebaran Dominan + Distribusi Kategori & Wilayah -->
<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="tps-surface overflow-hidden h-100 d-flex flex-column">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3" style="border-bottom: 2px solid var(--tps-black);background:var(--tps-gray);">
        <div>
          <h2 class="h6 mb-0">Peta Persebaran Fasilitas</h2>
          <div class="text-tps-muted" style="font-size:12px;">Data spasial langsung dari database (GeoJSON / OpenStreetMap)</div>
        </div>
        <a href="peta.php" class="btn btn-tps-outline btn-sm">
          <span>Buka Editor Peta</span>
          <i data-lucide="arrow-right" class="icon-sm" aria-hidden="true"></i>
        </a>
      </div>
      <div class="flex-grow-1">
        <div id="mapDashboard" aria-label="Peta Persebaran Fasilitas Banjarmasin"></div>
      </div>
    </div>
  </div>

  <div class="col-xl-4 d-flex flex-column gap-4">
    <!-- Distribusi Kategori -->
    <div class="tps-surface p-4">
      <div class="d-flex justify-content-between align-items-center pb-2 mb-3" style="border-bottom: 2px solid var(--tps-black);">
        <h2 class="h6 mb-0">Berdasarkan Kategori</h2>
        <a href="kategori.php" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1">
          <span>Kelola</span>
          <i data-lucide="arrow-right" class="icon-sm" aria-hidden="true"></i>
        </a>
      </div>

      <?php if (empty($stats['per_kategori'])): ?>
        <div class="small text-tps-muted">Belum ada kategori terdaftar.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($stats['per_kategori'] as $kat): ?>
            <?php
              $katCount = (int)$kat['total'];
              $katPct   = round(($katCount / $totalAll) * 100);
            ?>
            <div>
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="d-flex align-items-center gap-2 min-w-0">
                  <span class="color-dot" style="background:<?= e($kat['warna_hex']) ?>;"></span>
                  <span class="small fw-medium text-truncate"><?= e($kat['nama_kategori']) ?></span>
                </span>
                <span class="small fw-bold text-brutal tabular-nums ms-2"><?= $katCount ?></span>
              </div>
              <div class="tps-bar">
                <div class="tps-bar-fill" style="width: <?= $katPct ?>%; background-color: <?= e($kat['warna_hex']) ?>;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Distribusi Wilayah -->
    <div class="tps-surface p-4 flex-grow-1">
      <div class="d-flex justify-content-between align-items-center pb-2 mb-3" style="border-bottom: 2px solid var(--tps-black);">
        <h2 class="h6 mb-0">Distribusi Wilayah</h2>
        <span class="tps-tag tps-tag-neutral" style="font-size:11px;padding:2px 7px;">Kecamatan</span>
      </div>

      <?php if (empty($stats['per_kecamatan'])): ?>
        <div class="small text-tps-muted">Belum ada data wilayah.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($stats['per_kecamatan'] as $wil): ?>
            <?php
              $wilCount = (int)$wil['total'];
              $wilPct   = round(($wilCount / $totalAll) * 100);
            ?>
            <div>
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-medium text-truncate"><?= e($wil['kecamatan']) ?></span>
                <span class="small text-tps-muted tabular-nums ms-2"><strong class="text-brutal"><?= $wilCount ?></strong> (<?= $wilPct ?>%)</span>
              </div>
              <div class="tps-bar">
                <div class="tps-bar-fill" style="width: <?= $wilPct ?>%; background-color: var(--tps-blue);"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Data Terbaru -->
<div class="tps-surface overflow-hidden">
  <div class="d-flex justify-content-between align-items-center px-4 py-3" style="border-bottom: 2px solid var(--tps-black);background:var(--tps-gray);">
    <h2 class="h6 mb-0">Data Terbaru</h2>
    <a href="fasilitas.php" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1">
      <span>Lihat semua lokasi</span>
      <i data-lucide="arrow-right" class="icon-sm" aria-hidden="true"></i>
    </a>
  </div>

  <div class="table-responsive">
    <table class="table tps-table">
      <thead>
        <tr>
          <th style="width:64px;">ID</th>
          <th>Nama Lokasi</th>
          <th>Kategori</th>
          <th>Wilayah</th>
          <th>Geometri &amp; Koordinat</th>
          <th class="text-end">Peta</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recentObjects)): ?>
          <tr>
            <td colspan="6">
              <div class="tps-empty py-4">
                <div class="small">Belum ada data lokasi tersimpan.</div>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($recentObjects as $obj): ?>
            <tr>
              <td class="text-tps-muted fw-semibold tabular-nums">#<?= (int)$obj['id'] ?></td>
              <td>
                <div class="fw-semibold"><?= e($obj['nama_objek']) ?></div>
                <div class="text-tps-muted text-truncate" style="max-width:240px;font-size:11.5px;"><?= e($obj['alamat'] ?: '-') ?></div>
              </td>
              <td>
                <span class="d-inline-flex align-items-center gap-2 text-nowrap small">
                  <span class="color-dot" style="background:<?= e($obj['warna_hex']) ?>;"></span>
                  <span><?= e($obj['nama_kategori']) ?></span>
                </span>
              </td>
              <td class="small text-tps-muted text-nowrap"><?= e($obj['kecamatan'] ?: '-') ?></td>
              <td>
                <?= render_geometri_badge($obj['tipe_geometri']) ?>
                <?php if ($obj['latitude'] !== null && $obj['longitude'] !== null): ?>
                  <span class="tps-coord ms-2"><?= number_format((float)$obj['latitude'], 5) ?>, <?= number_format((float)$obj['longitude'], 5) ?></span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="peta.php?focus=<?= (int)$obj['id'] ?>" class="btn btn-tps-outline btn-tps-icon" title="Fokus di Peta">
                  <i data-lucide="map-pin" class="icon-sm" aria-hidden="true"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
