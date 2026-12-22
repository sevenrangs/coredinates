<?php
/**
 * Halaman Kategori Publik (Read-Only) - TPScoredinates
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo        = get_db();
$categories = get_all_categories($pdo);

$pageTitle  = 'Kategori | TPScoredinates';
$activePage = 'kategori';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container py-4">
  <div class="tps-page-header d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
      <div class="tps-meta-label mb-1">Klasifikasi Spasial</div>
      <h1 class="tps-page-title">Kategori Lokasi</h1>
      <p class="tps-page-subtitle">Daftar kategori fasilitas persampahan, warna simbol, dan deskripsi penggunaannya pada peta.</p>
    </div>
    <a href="peta.php" class="btn btn-tps-primary btn-sm">
      <i data-lucide="map" class="icon-sm" aria-hidden="true"></i>
      <span>Buka Peta</span>
    </a>
  </div>

  <div class="tps-surface overflow-hidden">
    <div class="table-responsive">
      <table class="table tps-table">
        <thead>
          <tr>
            <th style="width:84px;">ID</th>
            <th>Nama Kategori</th>
            <th>Geometri</th>
            <th>Deskripsi</th>
            <th class="text-end" style="width:145px;">Lokasi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($categories)): ?>
            <tr>
              <td colspan="5">
                <div class="tps-empty">
                  <div class="tps-empty-icon"><i data-lucide="tag" aria-hidden="true"></i></div>
                  <div class="tps-empty-title">Belum ada kategori</div>
                  <div class="small">Kategori lokasi akan tampil di sini setelah ditambahkan melalui halaman Admin.</div>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td class="text-tps-muted fw-semibold tabular-nums">#<?= (int)$cat['id'] ?></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="color-swatch" style="background:<?= e($cat['warna_hex']) ?>;"></span>
                    <span class="fw-semibold"><?= e($cat['nama_kategori']) ?></span>
                  </div>
                </td>
                <td><?= render_geometri_badge($cat['tipe_default']) ?></td>
                <td class="small text-tps-muted"><?= e($cat['deskripsi'] ?: '-') ?></td>
                <td class="text-end text-nowrap">
                  <a href="fasilitas.php?kategori_id=<?= (int)$cat['id'] ?>" class="btn btn-tps-outline btn-sm tabular-nums">
                    <span><?= (int)$cat['jumlah_objek'] ?> lokasi</span>
                    <i data-lucide="arrow-right" class="icon-sm" aria-hidden="true"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
