<?php
/**
 * CRUD Kategori Lokasi (Admin) - TPScoredinates
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_permission('kategori.php');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Token keamanan (CSRF) tidak valid.');
        header('Location: kategori.php');
        exit;
    }

    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'create' || $action === 'update') {
        $id          = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $nama        = trim((string)($_POST['nama_kategori'] ?? ''));
        $tipeDefault = trim((string)($_POST['tipe_default'] ?? 'marker'));
        $warnaHex    = strtoupper(trim((string)($_POST['warna_hex'] ?? '#2855D9')));
        $deskripsi   = trim((string)($_POST['deskripsi'] ?? ''));

        $errors = [];
        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors[] = 'Nama kategori wajib diisi (maksimal 100 karakter).';
        }
        if (!in_array($tipeDefault, ['marker', 'circle', 'polygon'], true)) {
            $errors[] = 'Tipe geometri default harus marker, circle, atau polygon.';
        }
        if (!preg_match('/^#[0-9A-F]{6}$/', $warnaHex)) {
            $errors[] = 'Warna HEX harus berformat #RRGGBB (contoh: #2855D9).';
        }

        if (!empty($errors)) {
            set_flash('danger', implode(' ', $errors));
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori, tipe_default, warna_hex, deskripsi) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$nama, $tipeDefault, strtolower($warnaHex), $deskripsi !== '' ? $deskripsi : null]);
                    set_flash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
                } else {
                    if (!$id || $id < 1) {
                        set_flash('danger', 'ID kategori tidak valid.');
                    } else {
                        $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ?, tipe_default = ?, warna_hex = ?, deskripsi = ? WHERE id = ?');
                        $stmt->execute([$nama, $tipeDefault, strtolower($warnaHex), $deskripsi !== '' ? $deskripsi : null, $id]);
                        set_flash('success', 'Kategori "' . $nama . '" berhasil diperbarui.');
                    }
                }
            } catch (PDOException $e) {
                if (in_array((string)$e->getCode(), ['23000', '23505'], true)) {
                    set_flash('danger', 'Nama kategori "' . $nama . '" sudah digunakan. Gunakan nama lain.');
                } else {
                    error_log('[Admin Kategori] ' . $e->getMessage());
                    set_flash('danger', 'Gagal menyimpan data kategori.');
                }
            }
        }
        header('Location: kategori.php');
        exit;
    }

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            set_flash('danger', 'ID kategori tidak valid.');
        } else {
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM objek_spasial WHERE kategori_id = ?');
            $checkStmt->execute([$id]);
            $usageCount = (int)$checkStmt->fetchColumn();

            if ($usageCount > 0) {
                set_flash('warning', "Kategori ini masih digunakan oleh {$usageCount} lokasi. Pindahkan atau hapus lokasi terkait terlebih dahulu.");
            } else {
                $delStmt = $pdo->prepare('DELETE FROM kategori WHERE id = ?');
                $delStmt->execute([$id]);
                set_flash('success', 'Kategori berhasil dihapus.');
            }
        }
        header('Location: kategori.php');
        exit;
    }
}

$categories = get_all_categories($pdo);

$pageTitle     = 'Kategori | TPScoredinates';
$basePrefix    = '../';
$isAdminLayout = true;
$activeAdmin   = 'kategori';
$adminHeading  = 'Kategori';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 pb-3 mb-4" style="border-bottom: 2px solid var(--tps-black);">
  <div>
    <div class="tps-meta-label mb-1">Klasifikasi Peta</div>
    <p class="text-tps-muted small mb-0">Atur kategori, tipe geometri default, dan warna penanda pada peta.</p>
  </div>
  <?php if (can_write_data()): ?>
    <button type="button" class="btn btn-tps-primary btn-sm" id="btnTambahKategori">
      <i data-lucide="plus" class="icon-sm" aria-hidden="true"></i>
      <span>Tambah Kategori</span>
    </button>
  <?php endif; ?>
</div>

<div class="tps-surface overflow-hidden">
  <div class="table-responsive">
    <table class="table tps-table">
      <thead>
        <tr>
          <th style="width:76px;">ID</th>
          <th>Nama Kategori</th>
          <th>Warna Peta</th>
          <th>Tipe Default</th>
          <th>Jumlah Lokasi</th>
          <th>Deskripsi</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($categories)): ?>
          <tr>
            <td colspan="7">
              <div class="tps-empty">
                <div class="tps-empty-icon"><i data-lucide="tag" aria-hidden="true"></i></div>
                <div class="tps-empty-title">Belum ada kategori</div>
                <div class="small">Tambahkan kategori untuk mengelompokkan lokasi pada peta.</div>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td class="text-tps-muted fw-semibold tabular-nums">#<?= (int)$cat['id'] ?></td>
              <td class="fw-semibold"><?= e($cat['nama_kategori']) ?></td>
              <td>
                <span class="d-inline-flex align-items-center gap-2">
                  <span class="color-swatch" style="background:<?= e($cat['warna_hex']) ?>;"></span>
                  <span class="tps-coord text-brutal"><?= e(strtoupper($cat['warna_hex'])) ?></span>
                </span>
              </td>
              <td><?= render_geometri_badge($cat['tipe_default']) ?></td>
              <td>
                <span class="fw-semibold tabular-nums"><?= (int)$cat['jumlah_objek'] ?> lokasi</span>
              </td>
              <td class="small text-tps-muted" style="max-width:300px;"><?= e($cat['deskripsi'] ?: '-') ?></td>
              <td class="text-end text-nowrap">
                <?php if (can_write_data()): ?>
                  <div class="d-inline-flex gap-1">
                    <button type="button"
                            class="btn btn-tps-info btn-sm js-edit-kategori"
                            data-cat="<?= e(json_encode($cat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                            title="Edit Kategori">
                      <i data-lucide="pencil" class="icon-sm" aria-hidden="true"></i>
                      <span>Edit</span>
                    </button>
                    <form method="POST" action="kategori.php" class="d-inline"
                          onsubmit="return confirm('Hapus kategori &quot;<?= e($cat['nama_kategori']) ?>&quot;?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                      <button type="submit"
                              class="btn btn-tps-danger btn-sm"
                              title="<?= (int)$cat['jumlah_objek'] > 0 ? 'Masih digunakan oleh lokasi' : 'Hapus Kategori' ?>">
                        <i data-lucide="trash-2" class="icon-sm" aria-hidden="true"></i>
                        <span>Hapus</span>
                      </button>
                    </form>
                  </div>
                <?php else: ?>
                  <span class="small text-tps-muted">Read-Only</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah / Edit Kategori -->
<div class="modal fade" id="kategoriModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="kategori.php" class="modal-content" id="kategoriForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="k_action" value="create">
      <input type="hidden" name="id" id="k_id" value="">

      <div class="modal-header">
        <h5 class="modal-title" id="kategoriModalTitle">Tambah Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label for="k_nama" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="k_nama" name="nama_kategori" maxlength="100" required placeholder="Contoh: Rumah Kompos">
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="k_tipe" class="form-label">Tipe Default <span class="text-danger">*</span></label>
            <select class="form-select" id="k_tipe" name="tipe_default" required>
              <option value="marker">Marker (Point)</option>
              <option value="circle">Circle (Radius)</option>
              <option value="polygon">Polygon (Area)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label for="k_warna_text" class="form-label">Warna HEX <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="color" class="form-control form-control-color" id="k_warna_picker" value="#2855d9" title="Pilih warna">
              <input type="text" class="form-control font-monospace" id="k_warna_text" name="warna_hex" value="#2855d9" pattern="^#[0-9A-Fa-f]{6}$" maxlength="7" required>
            </div>
          </div>
        </div>

        <div class="mb-0">
          <label for="k_deskripsi" class="form-label">Deskripsi</label>
          <textarea class="form-control" id="k_deskripsi" name="deskripsi" rows="3" placeholder="Penjelasan singkat kategori..."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-tps-outline" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-tps-primary">
          <i data-lucide="check" class="icon-sm" aria-hidden="true"></i>
          <span>Simpan</span>
        </button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = [
    '<script>
    document.addEventListener("DOMContentLoaded", function () {
      const modal = new bootstrap.Modal(document.getElementById("kategoriModal"));
      const form = document.getElementById("kategoriForm");
      const title = document.getElementById("kategoriModalTitle");

      const kAction = document.getElementById("k_action");
      const kId = document.getElementById("k_id");
      const kNama = document.getElementById("k_nama");
      const kTipe = document.getElementById("k_tipe");
      const kPicker = document.getElementById("k_warna_picker");
      const kText = document.getElementById("k_warna_text");
      const kDesk = document.getElementById("k_deskripsi");

      kPicker.addEventListener("input", () => { kText.value = kPicker.value; });
      kText.addEventListener("input", () => {
        if (/^#[0-9A-Fa-f]{6}$/.test(kText.value)) {
          kPicker.value = kText.value;
        }
      });

      const btnTambahKat = document.getElementById("btnTambahKategori");
      if (btnTambahKat) {
        btnTambahKat.addEventListener("click", () => {
          form.reset();
          kAction.value = "create";
          kId.value = "";
          kPicker.value = "#2855d9";
          kText.value = "#2855d9";
          title.textContent = "Tambah Kategori";
          modal.show();
        });
      }

      document.querySelectorAll(".js-edit-kategori").forEach(btn => {
        btn.addEventListener("click", () => {
          const cat = JSON.parse(btn.dataset.cat);
          form.reset();
          kAction.value = "update";
          kId.value = cat.id;
          kNama.value = cat.nama_kategori || "";
          kTipe.value = cat.tipe_default || "marker";
          kPicker.value = cat.warna_hex || "#2855d9";
          kText.value = cat.warna_hex || "#2855d9";
          kDesk.value = cat.deskripsi || "";
          title.textContent = "Edit Kategori #" + cat.id;
          modal.show();
        });
      });
    });
    </script>'
];
require_once __DIR__ . '/../includes/footer.php';
?>
