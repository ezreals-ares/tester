<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'partnership';
$page_title = 'Kelola Partnership';

// Handle Delete
if (isset($_GET['delete'])) {
    $uuid = $_GET['delete'];

    // Hapus logo jika ada
    $partner = fetchOne("SELECT logo FROM partnership WHERE uuid = ?", [$uuid]);
    if ($partner && $partner['logo']) {
        deleteFile('../' . $partner['logo']);
    }

    if (execute("DELETE FROM partnership WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Partnership berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus partnership', 'danger');
    }
    header('Location: partnership.php');
    exit();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $nama = trim($_POST['nama']);
    $website = trim($_POST['website']);
    $logo = '';

    // Handle upload logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $upload = uploadFile($_FILES['logo'], '../uploads/partnership/');
        if ($upload['success']) {
            $logo = str_replace('../', '', $upload['path']);

            // Hapus logo lama jika update
            if ($uuid) {
                $old = fetchOne("SELECT logo FROM partnership WHERE uuid = ?", [$uuid]);
                if ($old && $old['logo']) {
                    deleteFile('../' . $old['logo']);
                }
            }
        }
    }

    if ($uuid) {
        // Update
        if ($logo) {
            $sql = "UPDATE partnership SET nama = ?, website = ?, logo = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
            $params = [$nama, $website, $logo, $uuid];
        } else {
            $sql = "UPDATE partnership SET nama = ?, website = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
            $params = [$nama, $website, $uuid];
        }

        if (execute($sql, $params)) {
            setFlashMessage('Partnership berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate partnership', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO partnership (nama, website, logo) VALUES (?, ?, ?)";
        if (execute($sql, [$nama, $website, $logo])) {
            setFlashMessage('Partnership berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan partnership', 'danger');
        }
    }
    header('Location: partnership.php');
    exit();
}

// Get data for edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM partnership WHERE uuid = ?", [$_GET['edit']]);
}

// Get all partnerships
$partnership_list = fetchAll("SELECT * FROM partnership ORDER BY created_at DESC");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Partnership</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Partnership' : 'Tambah Partnership Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nama" class="form-label">Nama Institusi/Perusahaan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama" name="nama"
                            value="<?php echo $edit_data ? e($edit_data['nama']) : ''; ?>"
                            placeholder="Contoh: PT. Technology Indonesia" required>
                    </div>
                    <div class="col-md-6">
                        <label for="website" class="form-label">Website</label>
                        <input type="url" class="form-control" id="website" name="website"
                            value="<?php echo $edit_data ? e($edit_data['website']) : ''; ?>"
                            placeholder="https://www.example.com">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="logo" class="form-label">Logo Partnership</label>
                    <input type="file" class="form-control" id="logo" name="logo" accept="image/*"
                        onchange="previewImage(this, 'preview')">
                    <div class="form-text">
                        Format: PNG (background transparan lebih baik), JPG. Maksimal 5MB.
                        <strong>Rekomendasi: 300x300px atau rasio 1:1</strong>
                    </div>

                    <?php if ($edit_data && $edit_data['logo']): ?>
                        <div class="mt-2">
                            <p class="mb-1"><strong>Logo saat ini:</strong></p>
                            <img src="../<?php echo e($edit_data['logo']); ?>" id="preview"
                                class="img-thumbnail bg-light p-3" style="max-width: 200px;">
                        </div>
                    <?php else: ?>
                        <img id="preview" class="img-thumbnail bg-light p-3 mt-2" style="max-width: 200px; display: none;">
                    <?php endif; ?>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Tips:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Logo dengan background transparan (PNG) akan terlihat lebih profesional</li>
                        <li>Pastikan logo memiliki resolusi yang baik</li>
                        <li>Logo akan ditampilkan dalam grayscale dan berwarna saat hover</li>
                    </ul>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if ($edit_data): ?>
                        <a href="partnership.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Batal
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table me-1"></i>
            Daftar Partnership
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 15%;">Logo</th>
                        <th style="width: 35%;">Nama</th>
                        <th style="width: 30%;">Website</th>
                        <th style="width: 15%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                    foreach ($partnership_list as $partner): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td class="text-center">
                                <?php if ($partner['logo']): ?>
                                    <img src="../<?php echo e($partner['logo']); ?>"
                                        class="img-thumbnail bg-light p-2"
                                        style="max-width: 100px; max-height: 80px;">
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Logo</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo e($partner['nama']); ?></strong></td>
                            <td>
                                <?php if ($partner['website']): ?>
                                    <a href="<?php echo e($partner['website']); ?>" target="_blank"
                                        class="text-decoration-none">
                                        <i class="fas fa-globe me-1"></i>
                                        <?php echo e(substr($partner['website'], 0, 40)); ?>...
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="partnership.php?edit=<?php echo e($partner['uuid']); ?>"
                                    class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="partnership.php?delete=<?php echo e($partner['uuid']); ?>"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirmDelete('Hapus partnership ini?')" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row">
        <div class="col-md-12">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body text-center">
                    <h3><?php echo count($partnership_list); ?></h3>
                    <div>Total Partnership Aktif</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>