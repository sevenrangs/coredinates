<?php
/**
 * Navbar Halaman Publik - TPScoredinates
 * Variabel opsional: $activePage ('home'|'peta'|'fasilitas'|'kategori'|'login')
 */

declare(strict_types=1);

$activePage = $activePage ?? 'home';
$loggedIn   = is_admin_logged_in();
?>
<nav class="navbar navbar-expand-lg tps-navbar sticky-top">
  <div class="container">
    <a class="brand-logo" href="index.php">
      <span class="brand-mark" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 36 36" fill="none">
          <path d="M12 2V34M24 2V34M2 12H34M2 24H34" stroke="#171717" stroke-opacity="0.18" stroke-width="1.2"/>
          <path d="M18 4V10M18 26V32M4 18H10M26 18H32" stroke="#171717" stroke-width="2.4" stroke-linecap="square"/>
          <circle cx="18" cy="18" r="7.5" fill="#FFFFFF" stroke="#171717" stroke-width="2.4"/>
          <rect x="15" y="15" width="6" height="6" fill="#171717"/>
        </svg>
      </span>
      <span>
        <span class="brand-title">TPScoredinates</span>
        <span class="brand-subtitle">Geospatial Waste Information System</span>
      </span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbarNav" aria-controls="publicNavbarNav" aria-expanded="false" aria-label="Buka menu navigasi">
      <i data-lucide="menu" class="icon-md"></i>
    </button>

    <div class="collapse navbar-collapse" id="publicNavbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="index.php">
            <i data-lucide="home" class="icon-sm" aria-hidden="true"></i>
            <span>Beranda</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activePage === 'peta' ? 'active' : '' ?>" href="peta.php">
            <i data-lucide="map" class="icon-sm" aria-hidden="true"></i>
            <span>Peta</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activePage === 'fasilitas' ? 'active' : '' ?>" href="fasilitas.php">
            <i data-lucide="table-2" class="icon-sm" aria-hidden="true"></i>
            <span>Data Lokasi</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activePage === 'kategori' ? 'active' : '' ?>" href="kategori.php">
            <i data-lucide="tag" class="icon-sm" aria-hidden="true"></i>
            <span>Kategori</span>
          </a>
        </li>
        <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
          <?php if ($loggedIn): ?>
            <a class="btn btn-tps-primary btn-sm" href="admin/dashboard.php">
              <i data-lucide="layout-dashboard" class="icon-sm" aria-hidden="true"></i>
              <span>Dashboard</span>
            </a>
          <?php else: ?>
            <a class="btn <?= $activePage === 'login' ? 'btn-tps-primary' : 'btn-tps-secondary' ?> btn-sm" href="login.php">
              <i data-lucide="log-in" class="icon-sm" aria-hidden="true"></i>
              <span>Login</span>
            </a>
          <?php endif; ?>
        </li>
      </ul>
    </div>
  </div>
</nav>
