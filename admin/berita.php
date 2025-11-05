<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'berita';
$page_title = 'Kelola Berita';

// Handle Delete
if(isset($_GET['delete'])) {
    $uuid = $_GET['delete'];
    if(execute("DELETE FROM berita WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Berita berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus berita', 'danger');
    }
    header('Location: berita.php');
    exit();
}

// Handle Add/Edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $judul = trim($_POST['judul']);
    $tanggal = $_POST['tanggal'];
    $tempat = trim($_POST['tempat']);
    $deskripsi = trim($_POST['deskripsi']);
    $kategori = $_POST['kategori'];
    
    if($uuid) {
        // Update
        $sql = "UPDATE berita SET judul = ?, tanggal = ?, tempat = ?, deskripsi = ?, kategori = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
        if(execute($sql, [$judul, $tanggal, $tempat, $deskripsi, $kategori, $uuid])) {
            setFlashMessage('Berita berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate berita', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO berita (judul, tanggal, tempat, deskripsi, kategori) VALUES (?, ?, ?, ?, ?)";
        if(execute($sql, [$judul, $tanggal, $tempat, $deskripsi, $kategori])) {
            setFlashMessage('Berita berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan berita', 'danger');
        }
    }
    header('Location: berita.php');
    exit();
}

// Get data for edit
$edit_data = null;
if(isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM berita WHERE uuid = ?", [$_GET['edit']]);
}

// Get all berita
$berita_list = fetchAll("SELECT * FROM berita ORDER BY tanggal DESC");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Berita</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Berita' : 'Tambah Berita Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?php if($edit_data): ?>
                <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label for="judul" class="form-label">Judul <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="judul" name="judul" 
                               value="<?php echo $edit_data ? e($edit_data['judul']) : ''; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select class="form-select" id="kategori" name="kategori" required>
                            <option value="">Pilih Kategori</option>
                            <option value="agenda" <?php echo ($edit_data && $edit_data['kategori'] == 'agenda') ? 'selected' : ''; ?>>Agenda</option>
                            <option value="pengumuman" <?php echo ($edit_data && $edit_data['kategori'] == 'pengumuman') ? 'selected' : ''; ?>>Pengumuman</option>
                            <option value="berita" <?php echo ($edit_data && $edit_data['kategori'] == 'berita') ? 'selected' : ''; ?>>Berita</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="tanggal" class="form-label">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="tanggal" name="tanggal" 
                               value="<?php echo $edit_data ? e($edit_data['tanggal']) : date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="tempat" class="form-label">Tempat</label>
                        <input type="text" class="form-control" id="tempat" name="tempat" 
                               value="<?php echo $edit_data ? e($edit_data['tempat']) : ''; ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required><?php echo $edit_data ? e($edit_data['deskripsi']) : ''; ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if($edit_data): ?>
                    <a href="berita.php" class="btn btn-secondary">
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
            Daftar Berita
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Tempat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($berita_list as $berita): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo e($berita['judul']); ?></td>
                        <td><?php echo formatTanggalIndo($berita['tanggal']); ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $berita['kategori'] == 'agenda' ? 'primary' : 
                                    ($berita['kategori'] == 'pengumuman' ? 'warning' : 'info'); 
                            ?>">
                                <?php echo ucfirst(e($berita['kategori'])); ?>
                            </span>
                        </td>
                        <td><?php echo e($berita['tempat']); ?></td>
                        <td>
                            <a href="berita.php?edit=<?php echo e($berita['uuid']); ?>" 
                               class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="berita.php?delete=<?php echo e($berita['uuid']); ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirmDelete('Hapus berita ini?')">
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