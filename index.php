<?php
/**
 * Halaman Beranda Publik - TPScoredinates
 * Mapping Waste, Defining Coordinates.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo          = get_db();
$profile      = get_developer_profile($pdo);
$stats        = get_dashboard_statistics($pdo);
$photo        = get_profile_photo_url($profile['foto'] ?? null, '');
$wilayahCount = count($stats['per_kecamatan']);

$pageTitle      = 'TPScoredinates | Peta Persebaran TPS Banjarmasin';
$activePage     = 'home';
$includeLeaflet = true;
$extraScripts   = [
    'assets/js/map-utils.js',
    '<script>
    document.addEventListener("DOMContentLoaded", async function () {
      const el = document.getElementById("mapHome");
      if (!el || !window.TPScoredinatesMap) return;
      const utils = window.TPScoredinatesMap;
      const map = L.map("mapHome", {
        center: utils.BANJARMASIN_CENTER,
        zoom: 12,
        zoomControl: true
      });
      const osm = utils.createOsmBasemap().addTo(map);
      const markerGroup = L.layerGroup().addTo(map);
      const circleGroup = L.layerGroup().addTo(map);
      const polygonGroup = L.layerGroup().addTo(map);

      L.control.layers(
        { "OpenStreetMap": osm },
        {
          "Marker (Point)": markerGroup,
          "Circle (Radius)": circleGroup,
          "Polygon (Area)": polygonGroup
        },
        { collapsed: window.innerWidth < 768 }
      ).addTo(map);

      try {
        const res = await fetch("api/objek-list.php?format=geojson");
        const geojson = await res.json();
        const features = Array.isArray(geojson.features) ? geojson.features : [];
        const boundsGroup = L.featureGroup();
        features.forEach(f => {
          const layer = utils.createLayerFromObject(f, { isAdmin: false });
          if (!layer || !layer.tpsData) return;
          const tipe = layer.tpsData.tipe_geometri;
          if (tipe === "marker") markerGroup.addLayer(layer);
          else if (tipe === "circle") circleGroup.addLayer(layer);
          else if (tipe === "polygon") polygonGroup.addLayer(layer);
          boundsGroup.addLayer(layer);
        });
        if (features.length > 0 && boundsGroup.getBounds().isValid()) {
          map.fitBounds(boundsGroup.getBounds(), { padding: [24, 24], maxZoom: 13 });
        }
      } catch (err) {
        console.error(err);
      }
    });
    </script>',
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Editorial Neo-Brutalist Hero -->
<section class="tps-hero-band">
  <div class="container">
    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mb-4" role="alert">
        <?= e($flash['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <div class="row align-items-center gy-4 gx-lg-5">
      <div class="col-lg-7">
        <div class="tps-location-pill">
          <span class="tps-location-dot" aria-hidden="true"></span>
          <span>Banjarmasin, Kalimantan Selatan</span>
        </div>
        <h1 class="tps-hero-title">Peta Persebaran Fasilitas Persampahan</h1>
        <div class="tps-hero-tagline">Mapping Waste, Defining Coordinates.</div>
        <p class="tps-hero-desc">
          TPScoredinates memetakan koordinat fasilitas persampahan, jangkauan radius layanan, dan zona
          pengelolaan sampah di Kota Banjarmasin berbasis GeoJSON dan OpenStreetMap.
        </p>
        <div class="d-flex flex-wrap gap-2">
          <a href="peta.php" class="btn btn-tps-primary px-4 py-2">
            <i data-lucide="map" class="icon-sm" aria-hidden="true"></i>
            <span>Buka Peta</span>
          </a>
          <a href="fasilitas.php" class="btn btn-tps-secondary px-4 py-2">
            <i data-lucide="table-2" class="icon-sm" aria-hidden="true"></i>
            <span>Data Lokasi</span>
          </a>
          <a href="kategori.php" class="btn btn-tps-outline px-4 py-2">
            <i data-lucide="tag" class="icon-sm" aria-hidden="true"></i>
            <span>Kategori</span>
          </a>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="tps-hero-map-box">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="tps-meta-label">Referensi Geografis</span>
            <span class="tps-coord fw-semibold text-brutal">3.3194&deg; S, 114.5908&deg; E</span>
          </div>
          <!-- Geometric Cartographic River Network & Spatial Geometry Preview -->
          <div class="tps-hero-svg-frame mb-3">
            <svg viewBox="0 0 420 210" width="100%" height="auto" role="img" aria-label="Skema koordinat Sungai Barito, Sungai Martapura, dan objek spasial Banjarmasin" style="display:block;">
              <rect width="420" height="210" fill="#F8F7F1"/>
              <g stroke="#171717" stroke-opacity="0.12" stroke-width="1">
                <line x1="70" y1="0" x2="70" y2="210"/>
                <line x1="140" y1="0" x2="140" y2="210"/>
                <line x1="210" y1="0" x2="210" y2="210"/>
                <line x1="280" y1="0" x2="280" y2="210"/>
                <line x1="350" y1="0" x2="350" y2="210"/>
                <line x1="0" y1="52" x2="420" y2="52"/>
                <line x1="0" y1="105" x2="420" y2="105"/>
                <line x1="0" y1="158" x2="420" y2="158"/>
              </g>
              <!-- Sungai Barito & Sungai Martapura -->
              <path d="M56 0 C64 48, 72 94, 86 138 C96 172, 91 192, 87 210" fill="none" stroke="#2855D9" stroke-opacity="0.22" stroke-width="18" stroke-linecap="butt"/>
              <path d="M56 0 C64 48, 72 94, 86 138 C96 172, 91 192, 87 210" fill="none" stroke="#2855D9" stroke-width="2"/>
              <path d="M84 126 C142 112, 186 106, 232 90 C276 74, 336 58, 420 38" fill="none" stroke="#2855D9" stroke-opacity="0.22" stroke-width="12" stroke-linecap="butt"/>
              <path d="M84 126 C142 112, 186 106, 232 90 C276 74, 336 58, 420 38" fill="none" stroke="#2855D9" stroke-width="1.8"/>
              <!-- Polygon zone -->
              <polygon points="214,112 324,90 358,154 268,176 208,154" fill="#F5D547" fill-opacity="0.35" stroke="#171717" stroke-width="2"/>
              <!-- Circle radius -->
              <circle cx="164" cy="92" r="38" fill="#2855D9" fill-opacity="0.14" stroke="#2855D9" stroke-width="2" stroke-dasharray="5 3"/>
              <!-- Coordinate markers -->
              <rect x="158" y="86" width="12" height="12" fill="#F5D547" stroke="#171717" stroke-width="2"/>
              <rect x="252" y="122" width="12" height="12" fill="#2855D9" stroke="#171717" stroke-width="2"/>
              <rect x="122" y="142" width="12" height="12" fill="#FFFFFF" stroke="#171717" stroke-width="2"/>
              <rect x="306" y="106" width="12" height="12" fill="#F5D547" stroke="#171717" stroke-width="2"/>
              <rect x="288" y="152" width="12" height="12" fill="#171717" stroke="#FFFFFF" stroke-width="1.5"/>
              <!-- Coordinate metadata bar -->
              <rect x="0" y="184" width="420" height="26" fill="#171717"/>
              <text x="12" y="200" fill="#F8F7F1" font-size="9.5" font-family="monospace">S. BARITO / S. MARTAPURA</text>
              <text x="342" y="200" fill="#F5D547" font-size="9.5" font-family="monospace">EPSG:4326</text>
            </svg>
          </div>
          <div class="row g-2 text-center">
            <div class="col-4">
              <div class="tps-mini-metric">
                <div class="fw-bold text-brutal tabular-nums" style="font-family:var(--tps-font-display);font-size:1.1rem;"><?= $stats['total_marker'] ?></div>
                <div class="text-tps-muted" style="font-size:11px;">Marker</div>
              </div>
            </div>
            <div class="col-4">
              <div class="tps-mini-metric">
                <div class="fw-bold text-brutal tabular-nums" style="font-family:var(--tps-font-display);font-size:1.1rem;"><?= $stats['total_circle'] ?></div>
                <div class="text-tps-muted" style="font-size:11px;">Circle</div>
              </div>
            </div>
            <div class="col-4">
              <div class="tps-mini-metric">
                <div class="fw-bold text-brutal tabular-nums" style="font-family:var(--tps-font-display);font-size:1.1rem;"><?= $stats['total_polygon'] ?></div>
                <div class="text-tps-muted" style="font-size:11px;">Polygon</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<main class="container py-5">
  <!-- Ringkasan Statistik -->
  <section class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
      <div>
        <div class="tps-meta-label mb-1">Ringkasan Data</div>
        <h2 class="h4 mb-0">Statistik Pemetaan</h2>
      </div>
      <a href="peta.php" class="small fw-semibold text-decoration-none d-inline-flex align-items-center gap-1">
        <span>Lihat peta lengkap</span>
        <i data-lucide="arrow-right" class="icon-sm" aria-hidden="true"></i>
      </a>
    </div>

    <div class="tps-stat-grid">
      <div class="tps-stat-card is-yellow">
        <div class="tps-stat-top">
          <span class="tps-stat-label">Total Lokasi</span>
          <i data-lucide="layers" class="icon-sm" aria-hidden="true"></i>
        </div>
        <div class="tps-stat-value"><?= $stats['total_fasilitas'] ?></div>
        <div class="tps-stat-note">Objek spasial tercatat</div>
      </div>
      <div class="tps-stat-card">
        <div class="tps-stat-top">
          <span class="tps-stat-label">Kategori</span>
          <i data-lucide="tag" class="icon-sm" aria-hidden="true"></i>
        </div>
        <div class="tps-stat-value"><?= $stats['total_kategori'] ?></div>
        <div class="tps-stat-note">Kelompok fasilitas &amp; zona</div>
      </div>
      <div class="tps-stat-card">
        <div class="tps-stat-top">
          <span class="tps-stat-label">Titik Fasilitas</span>
          <i data-lucide="map-pin" class="icon-sm" aria-hidden="true"></i>
        </div>
        <div class="tps-stat-value"><?= $stats['total_marker'] ?></div>
        <div class="tps-stat-note">Koordinat lokasi (Marker)</div>
      </div>
      <div class="tps-stat-card is-blue">
        <div class="tps-stat-top">
          <span class="tps-stat-label">Wilayah Tercakup</span>
          <i data-lucide="compass" class="icon-sm" aria-hidden="true"></i>
        </div>
        <div class="tps-stat-value"><?= $wilayahCount ?></div>
        <div class="tps-stat-note">Kecamatan di Banjarmasin</div>
      </div>
    </div>
  </section>

  <!-- Pratinjau Peta Interaktif Langsung (Marker, Circle & Polygon) -->
  <section class="mb-5">
    <div class="tps-surface overflow-hidden">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3" style="border-bottom: 2px solid var(--tps-black); background: var(--tps-gray);">
        <div>
          <div class="tps-meta-label">Peta Interaktif Langsung</div>
          <h2 class="h5 mb-0">Persebaran Marker, Circle, dan Polygon</h2>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="peta.php" class="btn btn-tps-primary btn-sm">
            <i data-lucide="maximize-2" class="icon-sm" aria-hidden="true"></i>
            <span>Peta Layar Penuh</span>
          </a>
          <a href="<?= is_admin_logged_in() ? 'admin/peta.php' : 'login.php' ?>" class="btn btn-tps-secondary btn-sm">
            <i data-lucide="pencil-ruler" class="icon-sm" aria-hidden="true"></i>
            <span>Kelola Peta</span>
          </a>
        </div>
      </div>
      <div id="mapHome" aria-label="Pratinjau Peta Persebaran Marker, Circle, dan Polygon Banjarmasin"></div>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-2 small" style="border-top: 2px solid var(--tps-black); background: var(--tps-white);">
        <div class="d-flex flex-wrap align-items-center gap-3">
          <span class="d-inline-flex align-items-center gap-1 fw-semibold"><i data-lucide="map-pin" class="icon-sm" aria-hidden="true"></i><?= $stats['total_marker'] ?> Marker</span>
          <span class="d-inline-flex align-items-center gap-1 fw-semibold"><i data-lucide="circle-dot" class="icon-sm" aria-hidden="true"></i><?= $stats['total_circle'] ?> Circle</span>
          <span class="d-inline-flex align-items-center gap-1 fw-semibold"><i data-lucide="pentagon" class="icon-sm" aria-hidden="true"></i><?= $stats['total_polygon'] ?> Polygon</span>
        </div>
        <span class="text-tps-muted">Klik objek pada peta untuk detail koordinat dan alamat</span>
      </div>
    </div>
  </section>

  <!-- Navigasi Fitur -->
  <section class="mb-5">
    <div class="tps-meta-label mb-2">Menu Utama</div>
    <div class="tps-nav-grid">
      <a href="peta.php" class="tps-nav-card">
        <div>
          <span class="tps-nav-card-icon"><i data-lucide="map" aria-hidden="true"></i></span>
          <div class="fw-bold text-brutal mb-1" style="font-family:var(--tps-font-display);">Peta Persebaran TPS</div>
          <div class="small text-tps-muted">Jelajahi marker, radius layanan, dan zona pengelolaan di Banjarmasin.</div>
        </div>
        <div class="small fw-semibold text-electric mt-3 d-inline-flex align-items-center gap-1">
          <span>Buka peta</span>
          <i data-lucide="arrow-up-right" class="icon-sm" aria-hidden="true"></i>
        </div>
      </a>
      <a href="fasilitas.php" class="tps-nav-card">
        <div>
          <span class="tps-nav-card-icon"><i data-lucide="table-2" aria-hidden="true"></i></span>
          <div class="fw-bold text-brutal mb-1" style="font-family:var(--tps-font-display);">Data Lokasi</div>
          <div class="small text-tps-muted">Tabel koordinat dan alamat seluruh objek spasial dengan pencarian.</div>
        </div>
        <div class="small fw-semibold text-electric mt-3 d-inline-flex align-items-center gap-1">
          <span>Lihat tabel</span>
          <i data-lucide="arrow-up-right" class="icon-sm" aria-hidden="true"></i>
        </div>
      </a>
      <a href="kategori.php" class="tps-nav-card">
        <div>
          <span class="tps-nav-card-icon"><i data-lucide="tag" aria-hidden="true"></i></span>
          <div class="fw-bold text-brutal mb-1" style="font-family:var(--tps-font-display);">Kategori</div>
          <div class="small text-tps-muted">Daftar kategori fasilitas persampahan dan penanda warna peta.</div>
        </div>
        <div class="small fw-semibold text-electric mt-3 d-inline-flex align-items-center gap-1">
          <span>Lihat kategori</span>
          <i data-lucide="arrow-up-right" class="icon-sm" aria-hidden="true"></i>
        </div>
      </a>
      <a href="<?= is_admin_logged_in() ? 'admin/dashboard.php' : 'login.php' ?>" class="tps-nav-card">
        <div>
          <span class="tps-nav-card-icon"><i data-lucide="sliders-horizontal" aria-hidden="true"></i></span>
          <div class="fw-bold text-brutal mb-1" style="font-family:var(--tps-font-display);">Kelola Data (Admin)</div>
          <div class="small text-tps-muted">Masuk untuk menambah, mengubah, atau menghapus data spasial.</div>
        </div>
        <div class="small fw-semibold text-electric mt-3 d-inline-flex align-items-center gap-1">
          <span><?= is_admin_logged_in() ? 'Buka dashboard' : 'Login admin' ?></span>
          <i data-lucide="arrow-up-right" class="icon-sm" aria-hidden="true"></i>
        </div>
      </a>
    </div>
  </section>

  <!-- Identitas Penyusun -->
  <section>
    <div class="tps-surface p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4" style="border-bottom: 2px solid var(--tps-black);">
        <div>
          <div class="tps-meta-label">Identitas Penyusun</div>
          <h2 class="h5 mb-0 mt-1">Sistem Informasi Geografis</h2>
        </div>
        <span class="tps-tag tps-tag-yellow">Politeknik Negeri Banjarmasin</span>
      </div>

      <?php if ($profile): ?>
        <div class="d-flex flex-column flex-md-row align-items-start gap-4">
          <img src="<?= e($photo) ?>" alt="Foto <?= e($profile['nama_lengkap']) ?>" class="profile-avatar">
          <div class="flex-grow-1">
            <div class="row g-3 mb-2">
              <div class="col-sm-6 col-lg-3">
                <div class="tps-meta-label mb-1">Nama</div>
                <div class="fw-bold"><?= e($profile['nama_lengkap']) ?></div>
              </div>
              <div class="col-sm-6 col-lg-2">
                <div class="tps-meta-label mb-1">NIM</div>
                <div class="fw-bold tabular-nums"><?= e($profile['nim']) ?></div>
              </div>
              <div class="col-sm-6 col-lg-4">
                <div class="tps-meta-label mb-1">Program Studi</div>
                <div class="fw-bold"><?= e($profile['prodi'] ?: 'D4 Sistem Informasi Kota Cerdas') ?></div>
              </div>
              <div class="col-sm-6 col-lg-3">
                <div class="tps-meta-label mb-1">Institusi</div>
                <div class="fw-bold">Politeknik Negeri Banjarmasin</div>
              </div>
            </div>
            <?php if (!empty($profile['bio'])): ?>
              <p class="text-tps-muted small mb-0 mt-3 pt-3" style="border-top: 1.5px solid var(--tps-line);">
                <?= nl2br(e($profile['bio'])) ?>
              </p>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="text-tps-muted small">Data identitas mahasiswa belum tersedia di database.</div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
