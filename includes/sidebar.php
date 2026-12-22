<?php
/**
 * Sidebar & Topbar Halaman Admin - TPScoredinates
 * Variabel opsional:
 * - $activeAdmin ('dashboard'|'peta'|'fasilitas'|'kategori'|'profil')
 * - $adminHeading (string)
 */

declare(strict_types=1);

$activeAdmin  = $activeAdmin ?? 'dashboard';
$adminHeading = $adminHeading ?? 'Dashboard';
$adminUser    = current_admin();
$photoUrl     = get_profile_photo_url($adminUser['foto'] ?? null, '../');

$menuItems = [
    'dashboard' => ['href' => 'dashboard.php', 'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
    'peta'      => ['href' => 'peta.php',      'icon' => 'map',              'label' => 'Kelola Peta'],
    'fasilitas' => ['href' => 'fasilitas.php', 'icon' => 'table-2',          'label' => 'Data Lokasi'],
    'kategori'  => ['href' => 'kategori.php',  'icon' => 'tag',              'label' => 'Kategori'],
    'profil'    => ['href' => 'profil.php',    'icon' => 'user',             'label' => 'Profil'],
];

$bulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$todayLabel = date('j') . ' ' . ($bulanId[(int)date('n')] ?? date('F')) . ' ' . date('Y');
?>
<div class="admin-shell">
  <!-- Desktop Sidebar -->
  <aside class="admin-sidebar">
    <a class="brand-logo mb-4 px-1 py-1" href="dashboard.php">
      <span class="brand-mark" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 36 36" fill="none">
          <path d="M12 2V34M24 2V34M2 12H34M2 24H34" stroke="#171717" stroke-opacity="0.18" stroke-width="1.2"/>
          <path d="M18 4V10M18 26V32M4 18H10M26 18H32" stroke="#171717" stroke-width="2.4" stroke-linecap="square"/>
          <circle cx="18" cy="18" r="7.5" fill="#FFFFFF" stroke="#171717" stroke-width="2.4"/>
          <rect x="15" y="15" width="6" height="6" fill="#171717"/>
        </svg>
      </span>
      <span>
        <span class="brand-title">TPScoredinates</span>
        <span class="brand-subtitle">Banjarmasin, Kalsel</span>
      </span>
    </a>

    <nav class="flex-grow-1" aria-label="Navigasi Admin">
      <div class="tps-sidebar-group">Menu</div>
      <?php foreach ($menuItems as $key => $item): ?>
        <a class="admin-nav-link <?= $activeAdmin === $key ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
          <i data-lucide="<?= e($item['icon']) ?>" aria-hidden="true"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>

      <hr class="tps-sidebar-divider">

      <div class="tps-sidebar-group">Akses</div>
      <a class="admin-nav-link" href="../index.php" target="_blank" rel="noopener">
        <i data-lucide="external-link" aria-hidden="true"></i>
        <span>Halaman Publik</span>
      </a>
      <a class="admin-nav-link nav-logout" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sesi Admin?');">
        <i data-lucide="log-out" aria-hidden="true"></i>
        <span>Keluar</span>
      </a>
    </nav>

    <div class="mt-auto pt-3" style="border-top: 2px solid var(--tps-black);">
      <a href="profil.php" class="d-flex align-items-center gap-2 px-1 py-1 text-decoration-none text-brutal">
        <img src="<?= e($photoUrl) ?>" alt="Admin" class="profile-avatar-sm">
        <div class="overflow-hidden">
          <div class="small fw-bold text-truncate"><?= e($adminUser['nama_lengkap'] ?? 'Admin') ?></div>
          <div class="text-tps-muted" style="font-size:11.5px;">@<?= e($adminUser['username'] ?? 'admin') ?></div>
        </div>
      </a>
    </div>
  </aside>

  <!-- Mobile Drawer Sidebar -->
  <div class="offcanvas offcanvas-start tps-admin-drawer" tabindex="-1" id="mobileAdminSidebar" aria-labelledby="mobileAdminSidebarLabel">
    <div class="offcanvas-header" style="border-bottom: 2px solid var(--tps-black);">
      <div class="brand-logo" id="mobileAdminSidebarLabel">
        <span class="brand-mark" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 36 36" fill="none">
            <path d="M12 2V34M24 2V34M2 12H34M2 24H34" stroke="#171717" stroke-opacity="0.18" stroke-width="1.2"/>
            <path d="M18 4V10M18 26V32M4 18H10M26 18H32" stroke="#171717" stroke-width="2.4" stroke-linecap="square"/>
            <circle cx="18" cy="18" r="7.5" fill="#FFFFFF" stroke="#171717" stroke-width="2.4"/>
            <rect x="15" y="15" width="6" height="6" fill="#171717"/>
          </svg>
        </span>
        <span>
          <span class="brand-title">TPScoredinates</span>
          <span class="brand-subtitle">Banjarmasin, Kalsel</span>
        </span>
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
      <div class="tps-sidebar-group">Menu</div>
      <?php foreach ($menuItems as $key => $item): ?>
        <a class="admin-nav-link <?= $activeAdmin === $key ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
          <i data-lucide="<?= e($item['icon']) ?>" aria-hidden="true"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
      <hr class="tps-sidebar-divider">
      <div class="tps-sidebar-group">Akses</div>
      <a class="admin-nav-link" href="../index.php" target="_blank" rel="noopener">
        <i data-lucide="external-link" aria-hidden="true"></i>
        <span>Halaman Publik</span>
      </a>
      <a class="admin-nav-link nav-logout" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sesi Admin?');">
        <i data-lucide="log-out" aria-hidden="true"></i>
        <span>Keluar</span>
      </a>
    </div>
  </div>

  <!-- Main Content Area -->
  <div class="admin-main">
    <header class="admin-topbar">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <button class="btn btn-tps-outline btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileAdminSidebar" aria-controls="mobileAdminSidebar" aria-label="Buka menu">
          <i data-lucide="menu" class="icon-md"></i>
        </button>
        <div class="min-w-0">
          <h1 class="h5 mb-0 fw-bold text-brutal text-truncate"><?= e($adminHeading) ?></h1>
        </div>
      </div>

      <div class="d-flex align-items-center gap-3 flex-shrink-0">
        <?php if (is_admin_readonly()): ?>
          <span class="tps-tag tps-tag-blue" style="font-size:11px;padding:3px 8px;">
            <i data-lucide="eye" class="icon-sm" aria-hidden="true"></i>
            <span>Read-Only</span>
          </span>
        <?php endif; ?>
        <span class="text-tps-muted small d-none d-md-inline tabular-nums"><?= e($todayLabel) ?></span>
        <span class="d-none d-md-inline text-tps-muted">|</span>
        <a href="profil.php" class="d-flex align-items-center gap-2 text-decoration-none text-brutal">
          <img src="<?= e($photoUrl) ?>" alt="Foto Profil" class="profile-avatar-sm">
          <span class="small fw-semibold d-none d-sm-inline"><?= e($adminUser['nama_lengkap'] ?? ($adminUser['username'] ?? 'Admin')) ?></span>
        </a>
      </div>
    </header>

    <main class="admin-content">
      <?php if (is_admin_readonly()): ?>
        <div class="alert alert-info d-flex align-items-center gap-2 mb-4" role="status">
          <i data-lucide="shield-alert" class="icon-sm" aria-hidden="true"></i>
          <span><strong>Mode Pengujian (Read-Only):</strong> Akun <code><?= e($adminUser['username'] ?? 'general') ?></code> hanya dapat melihat data dan peta. Seluruh operasi tambah, ubah, dan hapus dinonaktifkan.</span>
        </div>
      <?php endif; ?>
      <?php $flash = get_flash(); ?>
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mb-4" role="alert">
          <?= e($flash['text']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
