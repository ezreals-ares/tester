<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'galeri';
$page_title = 'Kelola Galeri';

// Handle Delete
if (isset($_GET['delete'])) {
    $uuid = $_GET['delete'];

    // Hapus semua foto dalam album
    $fotos = fetchAll("SELECT path_gambar FROM foto WHERE id_galeri = ?", [$uuid]);
    foreach ($fotos as $foto) {
        if ($foto['path_gambar']) {
            deleteFile('../' . $foto['path_gambar']);
        }
    }

    // Hapus data foto dari database
    execute("DELETE FROM foto WHERE id_galeri = ?", [$uuid]);

    // Hapus album
    if (execute("DELETE FROM galeri WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Album dan semua foto berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus album', 'danger');
    }
    header('Location: galeri.php');
    exit();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $judul = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);

    if ($uuid) {
        // Update
        $sql = "UPDATE galeri SET judul = ?, deskripsi = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
        if (execute($sql, [$judul, $deskripsi, $uuid])) {
            setFlashMessage('Album berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate album', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO galeri (judul, deskripsi) VALUES (?, ?)";
        if (execute($sql, [$judul, $deskripsi])) {
            setFlashMessage('Album berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan album', 'danger');
        }
    }
    header('Location: galeri.php');
    exit();
}

// Get data for edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM galeri WHERE uuid = ?", [$_GET['edit']]);
}

// Get all galeri dengan jumlah foto
$galeri_list = fetchAll("
    SELECT g.*, 
           (SELECT COUNT(*) FROM foto WHERE id_galeri = g.uuid) as total_foto,
           (SELECT path_gambar FROM foto WHERE id_galeri = g.uuid LIMIT 1) as cover
    FROM galeri g 
    ORDER BY g.created_at DESC
");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Galeri</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Album Galeri' : 'Tambah Album Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="judul" class="form-label">Judul Album <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="judul" name="judul"
                        value="<?php echo $edit_data ? e($edit_data['judul']) : ''; ?>"
                        placeholder="Contoh: Workshop AI 2024" required>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi Album</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"
                        placeholder="Deskripsi singkat tentang album ini..."><?php echo $edit_data ? e($edit_data['deskripsi']) : ''; ?></textarea>
                </div>

                <?php if ($edit_data): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Setelah menyimpan, gunakan tombol <strong>"Kelola Foto"</strong> untuk upload foto ke album ini.
                    </div>
                <?php endif; ?>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if ($edit_data): ?>
                        <a href="galeri.php" class="btn btn-secondary">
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
            Daftar Album Galeri
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Cover</th>
                        <th>Judul Album</th>
                        <th>Deskripsi</th>
                        <th>Total Foto</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                    foreach ($galeri_list as $galeri): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <?php if ($galeri['cover']): ?>
                                    <img src="../<?php echo e($galeri['cover']); ?>"
                                        class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center"
                                        style="width: 80px; height: 80px;">
                                        <i class="fas fa-images fa-2x"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo e($galeri['judul']); ?></strong></td>
                            <td><?php echo e(substr($galeri['deskripsi'], 0, 100)); ?></td>
                            <td>
                                <span class="badge bg-primary"><?php echo $galeri['total_foto']; ?> foto</span>
                            </td>
                            <td>
                                <a href="galeri-foto.php?id=<?php echo e($galeri['uuid']); ?>"
                                    class="btn btn-sm btn-success" title="Kelola Foto">
                                    <i class="fas fa-images"></i> Foto
                                </a>
                                <a href="galeri.php?edit=<?php echo e($galeri['uuid']); ?>"
                                    class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="galeri.php?delete=<?php echo e($galeri['uuid']); ?>"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirmDelete('Hapus album dan semua foto di dalamnya?')"
                                    title="Hapus">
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
        <div class="col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <h4><?php echo count($galeri_list); ?></h4>
                    <div>Total Album</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">
                    <h4>
                        <?php echo fetchOne("SELECT COUNT(*) as total FROM foto")['total']; ?>
                    </h4>
                    <div>Total Foto</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>