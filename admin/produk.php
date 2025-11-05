<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'produk';
$page_title = 'Kelola Produk';

// Handle Delete
if (isset($_GET['delete'])) {
    $uuid = $_GET['delete'];

    // Hapus gambar jika ada
    $produk = fetchOne("SELECT path_gambar FROM produk WHERE uuid = ?", [$uuid]);
    if ($produk && $produk['path_gambar']) {
        deleteFile('../' . $produk['path_gambar']);
    }

    if (execute("DELETE FROM produk WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Produk berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus produk', 'danger');
    }
    header('Location: produk.php');
    exit();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $nama = trim($_POST['nama']);
    $tahun = $_POST['tahun'] ? (int)$_POST['tahun'] : null;
    $pembuat_id = $_POST['pembuat_id'] ? $_POST['pembuat_id'] : null;
    $deskripsi = trim($_POST['deskripsi']);
    $link_demo = trim($_POST['link_demo']);
    $path_gambar = '';

    // Handle upload gambar
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $upload = uploadFile($_FILES['gambar'], '../uploads/produk/');
        if ($upload['success']) {
            $path_gambar = str_replace('../', '', $upload['path']);

            // Hapus gambar lama jika update
            if ($uuid) {
                $old = fetchOne("SELECT path_gambar FROM produk WHERE uuid = ?", [$uuid]);
                if ($old && $old['path_gambar']) {
                    deleteFile('../' . $old['path_gambar']);
                }
            }
        }
    }

    if ($uuid) {
        // Update
        if ($path_gambar) {
            $sql = "UPDATE produk SET nama = ?, tahun = ?, pembuat_id = ?, deskripsi = ?, link_demo = ?, path_gambar = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
            $params = [$nama, $tahun, $pembuat_id, $deskripsi, $link_demo, $path_gambar, $uuid];
        } else {
            $sql = "UPDATE produk SET nama = ?, tahun = ?, pembuat_id = ?, deskripsi = ?, link_demo = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
            $params = [$nama, $tahun, $pembuat_id, $deskripsi, $link_demo, $uuid];
        }

        if (execute($sql, $params)) {
            setFlashMessage('Produk berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate produk', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO produk (nama, tahun, pembuat_id, deskripsi, link_demo, path_gambar) VALUES (?, ?, ?, ?, ?, ?)";
        if (execute($sql, [$nama, $tahun, $pembuat_id, $deskripsi, $link_demo, $path_gambar])) {
            setFlashMessage('Produk berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan produk', 'danger');
        }
    }
    header('Location: produk.php');
    exit();
}

// Get data for edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM produk WHERE uuid = ?", [$_GET['edit']]);
}

// Get all produk dengan join
$produk_list = fetchAll("
    SELECT p.*, a.nama as pembuat_nama 
    FROM produk p 
    LEFT JOIN anggota a ON p.pembuat_id = a.uuid 
    ORDER BY p.tahun DESC, p.created_at DESC
");

// Get all anggota untuk dropdown
$anggota_list = fetchAll("SELECT uuid, nama, status FROM anggota ORDER BY status, nama");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Produk</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Produk' : 'Tambah Produk Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>

                <div class="row mb-3">
                    <div class="col-md-8">
                        <label for="nama" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama" name="nama"
                            value="<?php echo $edit_data ? e($edit_data['nama']) : ''; ?>"
                            placeholder="Contoh: Sistem Monitoring IoT" required>
                    </div>
                    <div class="col-md-4">
                        <label for="tahun" class="form-label">Tahun</label>
                        <input type="number" class="form-control" id="tahun" name="tahun"
                            value="<?php echo $edit_data ? e($edit_data['tahun']) : date('Y'); ?>"
                            min="2000" max="<?php echo date('Y'); ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="pembuat_id" class="form-label">Pembuat/Developer</label>
                    <select class="form-select" id="pembuat_id" name="pembuat_id">
                        <option value="">Pilih Pembuat</option>
                        <?php foreach ($anggota_list as $anggota): ?>
                            <option value="<?php echo $anggota['uuid']; ?>"
                                <?php echo ($edit_data && $edit_data['pembuat_id'] == $anggota['uuid']) ? 'selected' : ''; ?>>
                                <?php echo e($anggota['nama']); ?>
                                (<?php echo ucfirst(e($anggota['status'])); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi Produk <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" required
                        placeholder="Jelaskan fitur dan kegunaan produk..."><?php echo $edit_data ? e($edit_data['deskripsi']) : ''; ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="link_demo" class="form-label">Link Demo/GitHub</label>
                    <input type="url" class="form-control" id="link_demo" name="link_demo"
                        value="<?php echo $edit_data ? e($edit_data['link_demo']) : ''; ?>"
                        placeholder="https://demo.example.com atau https://github.com/...">
                    <div class="form-text">Link untuk melihat demo atau source code produk</div>
                </div>

                <div class="mb-3">
                    <label for="gambar" class="form-label">Screenshot/Gambar Produk</label>
                    <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*"
                        onchange="previewImage(this, 'preview')">
                    <div class="form-text">Format: JPG, PNG. Maksimal 5MB. Gunakan screenshot tampilan produk.</div>

                    <?php if ($edit_data && $edit_data['path_gambar']): ?>
                        <div class="mt-2">
                            <p class="mb-1"><strong>Gambar saat ini:</strong></p>
                            <img src="../<?php echo e($edit_data['path_gambar']); ?>" id="preview"
                                class="img-thumbnail" style="max-width: 300px;">
                        </div>
                    <?php else: ?>
                        <img id="preview" class="img-thumbnail mt-2" style="max-width: 300px; display: none;">
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if ($edit_data): ?>
                        <a href="produk.php" class="btn btn-secondary">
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
            Daftar Produk
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Tahun</th>
                        <th>Pembuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                    foreach ($produk_list as $produk): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <?php if ($produk['path_gambar']): ?>
                                    <img src="../<?php echo e($produk['path_gambar']); ?>"
                                        class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo e($produk['nama']); ?></strong>
                                <?php if ($produk['link_demo']): ?>
                                    <br>
                                    <a href="<?php echo e($produk['link_demo']); ?>" target="_blank"
                                        class="badge bg-info text-decoration-none">
                                        <i class="fas fa-external-link-alt"></i> Demo
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary"><?php echo $produk['tahun'] ?? '-'; ?></span>
                            </td>
                            <td>
                                <?php if ($produk['pembuat_nama']): ?>
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo e($produk['pembuat_nama']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="produk.php?edit=<?php echo e($produk['uuid']); ?>"
                                    class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="produk.php?delete=<?php echo e($produk['uuid']); ?>"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirmDelete('Hapus produk ini?')" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>