<?php
/**
 * Halaman Login Administrator - TPScoredinates
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

start_secure_session();

if (is_admin_logged_in()) {
    header('Location: admin/dashboard.php');
    exit;
}

$errorMsg    = '';
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldUsername = trim((string)($_POST['username'] ?? ''));
    $password    = (string)($_POST['password'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($oldUsername === '' || $password === '') {
        $errorMsg = 'Username dan password wajib diisi.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, password_hash, role, nama_lengkap, foto FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$oldUsername]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_admin($user);
            if (($user['role'] ?? 'admin') !== 'admin') {
                set_flash('info', 'Login berhasil sebagai akun pengujian Read-Only (' . $user['username'] . '). Operasi CRUD dinonaktifkan.');
            } else {
                set_flash('success', 'Login berhasil. Selamat datang, ' . $user['nama_lengkap'] . '.');
            }
            header('Location: admin/dashboard.php');
            exit;
        } else {
            $errorMsg = 'Username atau password salah. Silakan periksa kembali.';
        }
    }
}

$pageTitle  = 'Login Admin | TPScoredinates';
$activePage = 'login';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="tps-login-shell">
  <div class="tps-login-panel">
    <div class="tps-login-header">
      <div class="d-flex align-items-center gap-2">
        <span class="brand-mark" style="background:#FFFFFF;" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 36 36" fill="none">
            <path d="M12 2V34M24 2V34M2 12H34M2 24H34" stroke="#171717" stroke-opacity="0.18" stroke-width="1.2"/>
            <path d="M18 4V10M18 26V32M4 18H10M26 18H32" stroke="#171717" stroke-width="2.4" stroke-linecap="square"/>
            <circle cx="18" cy="18" r="7.5" fill="#F5D547" stroke="#171717" stroke-width="2.4"/>
            <rect x="15" y="15" width="6" height="6" fill="#171717"/>
          </svg>
        </span>
        <div>
          <div class="fw-bold text-brutal" style="font-family:var(--tps-font-display);line-height:1.1;">TPScoredinates</div>
          <div class="small text-brutal" style="font-size:11.5px;">Akses Administrator</div>
        </div>
      </div>
      <span class="tps-tag tps-tag-black" style="font-size:11px;">WGS84</span>
    </div>

    <div class="tps-login-body">
      <div class="mb-4">
        <h1 class="h4 fw-bold text-brutal mb-1">Masuk Admin</h1>
        <p class="text-tps-muted small mb-0">Kelola peta, data lokasi, dan kategori persampahan Banjarmasin.</p>
      </div>

      <?php $flash = get_flash(); ?>
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> small py-2 mb-3"><?= e($flash['text']) ?></div>
      <?php endif; ?>

      <?php if ($errorMsg !== ''): ?>
        <div class="alert alert-danger small py-2 mb-3 d-flex align-items-start gap-2" role="alert">
          <i data-lucide="alert-circle" class="icon-sm mt-1" aria-hidden="true"></i>
          <span><?= e($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="username" class="form-label">Username</label>
          <input type="text" class="form-control" id="username" name="username" value="<?= e($oldUsername) ?>" placeholder="Masukkan username" autocomplete="username" required autofocus>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label">Password</label>
          <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-tps-primary w-100 py-2">
          <i data-lucide="log-in" class="icon-sm" aria-hidden="true"></i>
          <span>Masuk</span>
        </button>
      </form>

      <div class="mt-4 pt-3 text-center" style="border-top: 2px solid var(--tps-black);">
        <a href="index.php" class="small fw-semibold text-brutal text-decoration-none d-inline-flex align-items-center gap-1">
          <i data-lucide="arrow-left" class="icon-sm" aria-hidden="true"></i>
          <span>Kembali ke Beranda</span>
        </a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
