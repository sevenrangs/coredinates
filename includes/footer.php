<?php
/**
 * Footer HTML Bersama (Publik & Admin) - TPScoredinates
 */

declare(strict_types=1);

$isAdminLayout  = $isAdminLayout ?? false;
$includeLeaflet = $includeLeaflet ?? false;
$includeGeoman  = $includeGeoman ?? false;
$basePrefix     = $basePrefix ?? '';
$extraScripts   = $extraScripts ?? [];
?>
<?php if ($isAdminLayout): ?>
    </main>
    <footer class="admin-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>&copy; <?= date('Y') ?> <strong class="text-brutal">TPScoredinates</strong>. Geospatial Waste Information System.</span>
      <span class="font-monospace" style="font-size:11.5px;">Banjarmasin, Kalimantan Selatan &bull; WGS84 / EPSG:4326</span>
    </footer>
  </div><!-- /.admin-main -->
</div><!-- /.admin-shell -->
<?php else: ?>
<footer class="tps-footer">
  <div class="container">
    <div class="row align-items-center gy-3">
      <div class="col-md-7">
        <div class="fw-bold text-brutal mb-1" style="font-family:var(--tps-font-display);">TPScoredinates</div>
        <div>
          Mapping Waste, Defining Coordinates. Sistem informasi geografis persampahan untuk Banjarmasin, Kalimantan Selatan.
        </div>
      </div>
      <div class="col-md-5 text-md-end">
        <div class="font-monospace text-brutal" style="font-size:11.5px;">3.3194&deg; S, 114.5908&deg; E &bull; GeoJSON / OpenStreetMap</div>
        <div>&copy; <?= date('Y') ?> Politeknik Negeri Banjarmasin</div>
      </div>
    </div>
  </div>
</footer>
<?php endif; ?>

<!-- Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="globalToastContainer" style="z-index: 1090;"></div>

<!-- Bootstrap 5.3.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Lucide Icons -->
<script src="https://cdn.jsdelivr.net/npm/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (window.lucide) {
      window.lucide.createIcons();
    }
  });
</script>

<?php if ($includeLeaflet): ?>
<!-- Leaflet 1.9.4 JS -->
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>

<?php if ($includeGeoman): ?>
<!-- Leaflet-Geoman Free 2.20.9 JS -->
<script src="https://cdn.jsdelivr.net/npm/@geoman-io/leaflet-geoman-free@2.20.9/dist/leaflet-geoman.min.js"></script>
<?php endif; ?>

<?php foreach ($extraScripts as $script): ?>
  <?php if (str_starts_with(trim($script), '<script')): ?>
    <?= $script ?>
  <?php else: ?>
    <?php $jsVer = @filemtime(__DIR__ . '/../' . ltrim($script, '/')) ?: time(); ?>
    <script src="<?= e($basePrefix . $script) ?>?v=<?= e((string)$jsVer) ?>"></script>
  <?php endif; ?>
<?php endforeach; ?>
</body>
</html>
