<?php
/**
 * Halaman Data Lokasi Publik (Read-Only + Pencarian + Filter Kategori)
 * TPScoredinates - Banjarmasin, Kalimantan Selatan
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo        = get_db();
$categories = get_all_categories($pdo);

$search    = trim((string)($_GET['q'] ?? ''));
$katFilter = filter_var($_GET['kategori_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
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

$whereSql = !empty($where) ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM objek_spasial o {$whereSql}");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataSql = "
    SELECT
        o.id,
        o.nama_objek,
        o.tipe_geometri,
        o.latitude,
        o.longitude,
        o.radius_meter,
        o.alamat,
        o.keterangan,
        k.nama_kategori,
        k.warna_hex
    FROM objek_spasial o
    INNER JOIN kategori k ON k.id = o.kategori_id
    {$whereSql}
    ORDER BY o.id ASC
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

$pageTitle  = 'Data Lokasi | TPScoredinates';
$activePage = 'fasilitas';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container py-4">
  <div class="tps-page-header d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
      <div class="tps-meta-label mb-1">Banjarmasin, Kalimantan Selatan</div>
      <h1 class="tps-page-title">Data Lokasi</h1>
      <p class="tps-page-subtitle">Daftar lokasi fasilitas persampahan, radius layanan, dan zona pengelolaan beserta koordinatnya.</p>
    </div>
    <span class="tps-tag tps-tag-yellow tabular-nums">
      <?= $totalRows ?> lokasi
    </span>
  </div>

  <!-- Pencarian & Filter -->
  <form method="GET" action="fasilitas.php" class="tps-surface p-3 mb-4">
    <div class="row g-2 align-items-end">
      <div class="col-md-5">
        <label for="q" class="form-label mb-1">Cari Lokasi</label>
        <div class="tps-search-wrap">
          <span class="tps-search-icon" aria-hidden="true"><i data-lucide="search" class="icon-sm"></i></span>
          <input type="text" id="q" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama lokasi, alamat, atau keterangan...">
        </div>
      </div>
      <div class="col-md-4">
        <label for="kategori_id" class="form-label mb-1">Kategori</label>
        <select id="kategori_id" name="kategori_id" class="form-select form-select-sm">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= $katFilter === (int)$cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tps-primary btn-sm flex-fill">
          <i data-lucide="search" class="icon-sm" aria-hidden="true"></i>
          <span>Cari</span>
        </button>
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
            <th class="text-end">Peta</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr>
              <td colspan="7">
                <div class="tps-empty">
                  <div class="tps-empty-icon"><i data-lucide="map-pin-off" aria-hidden="true"></i></div>
                  <div class="tps-empty-title">Data lokasi tidak ditemukan</div>
                  <div class="small">Ubah kata kunci pencarian atau pilih kategori lain.</div>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($rows as $row): ?>
              <tr>
                <td class="text-tps-muted fw-semibold tabular-nums">#<?= (int)$row['id'] ?></td>
                <td class="fw-semibold"><?= e($row['nama_objek']) ?></td>
                <td>
                  <span class="d-inline-flex align-items-center gap-2 text-nowrap">
                    <span class="color-dot" style="background:<?= e($row['warna_hex']) ?>;"></span>
                    <span><?= e($row['nama_kategori']) ?></span>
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
                <td class="small text-tps-muted" style="max-width:210px;"><?= e($row['alamat'] ?: '-') ?></td>
                <td class="small text-tps-muted" style="max-width:240px;"><?= e($row['keterangan'] ?: '-') ?></td>
                <td class="text-end">
                  <a href="peta.php?focus=<?= (int)$row['id'] ?>" class="btn btn-tps-outline btn-sm text-nowrap">
                    <i data-lucide="map-pin" class="icon-sm" aria-hidden="true"></i>
                    <span>Lihat</span>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <div class="tps-pagination-bar">
        <div class="small fw-medium text-brutal tabular-nums">
          Halaman <?= $page ?> dari <?= $totalPages ?> (<?= count($rows) ?> dari <?= $totalRows ?> lokasi)
        </div>
        <nav aria-label="Navigasi halaman">
          <ul class="pagination pagination-sm mb-0">
            <?php
              $baseQuery = $_GET;
              unset($baseQuery['page']);
              $buildUrl = static function (int $targetPage) use ($baseQuery): string {
                  $baseQuery['page'] = $targetPage;
                  return 'fasilitas.php?' . http_build_query($baseQuery);
              };
            ?>
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(max(1, $page - 1))) ?>" aria-label="Sebelumnya">&laquo;</a>
            </li>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e($buildUrl($p)) ?>"><?= $p ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(min($totalPages, $page + 1))) ?>" aria-label="Berikutnya">&raquo;</a>
            </li>
          </ul>
        </nav>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
