<?php
/**
 * Pengaturan Profil Mahasiswa & Keamanan Akun Admin - TPScoredinates
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo     = get_db();
$adminId = (int)$_SESSION['admin_id'];

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$adminId]);
$user = $stmt->fetch();

if (!$user) {
    logout_admin();
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_permission('profil.php');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Token keamanan (CSRF) tidak valid.');
        header('Location: profil.php');
        exit;
    }

    $action = trim((string)($_POST['action'] ?? 'update_profile'));

    if ($action === 'update_profile') {
        $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $nim         = trim((string)($_POST['nim'] ?? ''));
        $prodi       = trim((string)($_POST['prodi'] ?? ''));
        $bio         = trim((string)($_POST['bio'] ?? ''));

        $errors = [];
        if ($namaLengkap === '' || mb_strlen($namaLengkap) > 100) {
            $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        }
        if ($nim === '' || mb_strlen($nim) > 30) {
            $errors[] = 'NIM wajib diisi (maksimal 30 karakter).';
        }
        if ($prodi === '' || mb_strlen($prodi) > 100) {
            $errors[] = 'Program studi wajib diisi (maksimal 100 karakter).';
        }

        $fotoFilename = $user['foto'];
        if (empty($errors) && isset($_FILES['foto'])) {
            $upload = handle_profile_photo_upload($_FILES['foto'], $user['foto']);
            if ($upload['error'] !== null) {
                $errors[] = $upload['error'];
            } else {
                $fotoFilename = $upload['filename'];
            }
        }

        if (!empty($errors)) {
            set_flash('danger', implode(' ', $errors));
        } else {
            $upd = $pdo->prepare('
                UPDATE users
                SET nama_lengkap = ?, nim = ?, prodi = ?, foto = ?, bio = ?
                WHERE id = ?
            ');
            $upd->execute([$namaLengkap, $nim, $prodi, $fotoFilename, $bio !== '' ? $bio : null, $adminId]);

            $_SESSION['admin_nama'] = $namaLengkap;
            $_SESSION['admin_foto'] = $fotoFilename;
            tps_persist_cookie_session();

            set_flash('success', 'Profil berhasil diperbarui dan tampil pada halaman Beranda.');
        }
        header('Location: profil.php');
        exit;
    }

    if ($action === 'change_password') {
        $oldPass  = (string)($_POST['old_password'] ?? '');
        $newPass  = (string)($_POST['new_password'] ?? '');
        $confPass = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($oldPass, $user['password_hash'])) {
            set_flash('danger', 'Password saat ini salah.');
        } elseif (strlen($newPass) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($newPass !== $confPass) {
            set_flash('danger', 'Konfirmasi password baru tidak cocok.');
        } else {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, $adminId]);
            set_flash('success', 'Password admin berhasil diperbarui.');
        }
        header('Location: profil.php');
        exit;
    }
}

$photoUrl = get_profile_photo_url($user['foto'] ?? null, '../');

$pageTitle     = 'Profil | TPScoredinates';
$basePrefix    = '../';
$isAdminLayout = true;
$activeAdmin   = 'profil';
$adminHeading  = 'Profil';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="row g-4">
  <!-- Form Profil Mahasiswa -->
  <div class="col-lg-8">
    <div class="tps-surface p-4">
      <div class="pb-3 mb-4" style="border-bottom: 2px solid var(--tps-black);">
        <div class="tps-meta-label mb-1">Identitas Penyusun</div>
        <h2 class="h5 mb-1">Profil Mahasiswa</h2>
        <p class="text-tps-muted small mb-0">Data ini ditampilkan pada halaman Beranda TPScoredinates (Politeknik Negeri Banjarmasin).</p>
      </div>

      <form method="POST" action="profil.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <?php $roAttr = is_admin_readonly() ? 'disabled' : ''; ?>

        <div class="d-flex flex-wrap align-items-center gap-4 mb-4 p-3 tps-surface-subtle">
          <img src="<?= e($photoUrl) ?>" alt="Foto Profil" class="profile-avatar">
          <div class="flex-grow-1">
            <label for="foto" class="form-label mb-1">Foto Profil</label>
            <input type="file" class="form-control form-control-sm" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $roAttr ?>>
            <div class="form-text">Format JPG, JPEG, PNG, atau WebP. Maksimal 2 MB.</div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-12">
            <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($user['nama_lengkap']) ?>" maxlength="100" required <?= $roAttr ?>>
          </div>
          <div class="col-md-5">
            <label for="nim" class="form-label">NIM <span class="text-danger">*</span></label>
            <input type="text" class="form-control tabular-nums" id="nim" name="nim" value="<?= e($user['nim']) ?>" maxlength="30" required <?= $roAttr ?>>
          </div>
          <div class="col-md-7">
            <label for="prodi" class="form-label">Program Studi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="prodi" name="prodi" value="<?= e($user['prodi']) ?>" maxlength="100" required <?= $roAttr ?>>
          </div>
          <div class="col-12">
            <label for="bio" class="form-label">Deskripsi Singkat</label>
            <textarea class="form-control" id="bio" name="bio" rows="4" <?= $roAttr ?>><?= e($user['bio']) ?></textarea>
          </div>
        </div>

        <?php if (can_write_data()): ?>
          <div class="mt-4 pt-3 d-flex justify-content-end" style="border-top: 2px solid var(--tps-black);">
            <button type="submit" class="btn btn-tps-primary px-4">
              <i data-lucide="check" class="icon-sm" aria-hidden="true"></i>
              <span>Simpan Perubahan</span>
            </button>
          </div>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <!-- Form Ubah Password Admin -->
  <div class="col-lg-4">
    <div class="tps-surface p-4">
      <div class="pb-3 mb-4" style="border-bottom: 2px solid var(--tps-black);">
        <div class="tps-meta-label mb-1">Keamanan</div>
        <h2 class="h5 mb-1">Ubah Password</h2>
        <p class="text-tps-muted small mb-0">Akun aktif: <strong class="text-brutal"><?= e($user['username']) ?></strong></p>
      </div>

      <form method="POST" action="profil.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">

        <div class="mb-3">
          <label for="old_password" class="form-label">Password Saat Ini <span class="text-danger">*</span></label>
          <input type="password" class="form-control" id="old_password" name="old_password" required <?= $roAttr ?>>
        </div>
        <div class="mb-3">
          <label for="new_password" class="form-label">Password Baru (Min. 6 karakter) <span class="text-danger">*</span></label>
          <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required <?= $roAttr ?>>
        </div>
        <div class="mb-4">
          <label for="confirm_password" class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
          <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required <?= $roAttr ?>>
        </div>

        <?php if (can_write_data()): ?>
          <button type="submit" class="btn btn-tps-secondary w-100">
            <i data-lucide="key-round" class="icon-sm" aria-hidden="true"></i>
            <span>Perbarui Password</span>
          </button>
        <?php else: ?>
          <div class="small text-tps-muted">Pengubahan password dinonaktifkan pada akun Read-Only.</div>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
