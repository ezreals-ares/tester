<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'kegiatan';
$page_title = 'Kelola Kegiatan';

// Handle Delete
if(isset($_GET['delete'])) {
    $uuid = $_GET['delete'];
    if(execute("DELETE FROM kegiatan WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Kegiatan berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus kegiatan', 'danger');
    }
    header('Location: kegiatan.php');
    exit();
}

// Handle Add/Edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $nama = trim($_POST['nama']);
    $tanggal = $_POST['tanggal'];
    $pemateri = trim($_POST['pemateri']);
    $kategori_kegiatan = $_POST['kategori_kegiatan'];
    $deskripsi_singkat = trim($_POST['deskripsi_singkat']);
    
    if($uuid) {
        // Update
        $sql = "UPDATE kegiatan SET nama = ?, tanggal = ?, pemateri = ?, kategori_kegiatan = ?, deskripsi_singkat = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
        if(execute($sql, [$nama, $tanggal, $pemateri, $kategori_kegiatan, $deskripsi_singkat, $uuid])) {
            setFlashMessage('Kegiatan berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate kegiatan', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO kegiatan (nama, tanggal, pemateri, kategori_kegiatan, deskripsi_singkat) VALUES (?, ?, ?, ?, ?)";
        if(execute($sql, [$nama, $tanggal, $pemateri, $kategori_kegiatan, $deskripsi_singkat])) {
            setFlashMessage('Kegiatan berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan kegiatan', 'danger');
        }
    }
    header('Location: kegiatan.php');
    exit();
}

// Get data for edit
$edit_data = null;
if(isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM kegiatan WHERE uuid = ?", [$_GET['edit']]);
}

// Get all kegiatan
$kegiatan_list = fetchAll("SELECT * FROM kegiatan ORDER BY tanggal DESC");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Kegiatan</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Kegiatan' : 'Tambah Kegiatan Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?php if($edit_data): ?>
                <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label for="nama" class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama" name="nama" 
                               value="<?php echo $edit_data ? e($edit_data['nama']) : ''; ?>" 
                               placeholder="Contoh: Workshop Machine Learning" required>
                    </div>
                    <div class="col-md-4">
                        <label for="kategori_kegiatan" class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select class="form-select" id="kategori_kegiatan" name="kategori_kegiatan" required>
                            <option value="">Pilih Kategori</option>
                            <option value="workshop" <?php echo ($edit_data && $edit_data['kategori_kegiatan'] == 'workshop') ? 'selected' : ''; ?>>Workshop</option>
                            <option value="seminar" <?php echo ($edit_data && $edit_data['kategori_kegiatan'] == 'seminar') ? 'selected' : ''; ?>>Seminar</option>
                            <option value="pengabdian" <?php echo ($edit_data && $edit_data['kategori_kegiatan'] == 'pengabdian') ? 'selected' : ''; ?>>Pengabdian</option>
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
                        <label for="pemateri" class="form-label">Pemateri/Narasumber</label>
                        <input type="text" class="form-control" id="pemateri" name="pemateri" 
                               value="<?php echo $edit_data ? e($edit_data['pemateri']) : ''; ?>"
                               placeholder="Contoh: Dr. John Doe, M.Kom">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi_singkat" class="form-label">Deskripsi Singkat <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="deskripsi_singkat" name="deskripsi_singkat" rows="4" required 
                              placeholder="Jelaskan secara singkat tentang kegiatan ini..."><?php echo $edit_data ? e($edit_data['deskripsi_singkat']) : ''; ?></textarea>
                    <div class="form-text">Deskripsi akan ditampilkan di halaman daftar kegiatan</div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if($edit_data): ?>
                    <a href="kegiatan.php" class="btn btn-secondary">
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
            Daftar Kegiatan
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kegiatan</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Pemateri</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($kegiatan_list as $kegiatan): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo e($kegiatan['nama']); ?></td>
                        <td><?php echo formatTanggalIndo($kegiatan['tanggal']); ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $kegiatan['kategori_kegiatan'] == 'workshop' ? 'primary' : 
                                    ($kegiatan['kategori_kegiatan'] == 'seminar' ? 'success' : 'warning'); 
                            ?>">
                                <?php echo ucfirst(e($kegiatan['kategori_kegiatan'])); ?>
                            </span>
                        </td>
                        <td><?php echo e($kegiatan['pemateri']); ?></td>
                        <td>
                            <a href="kegiatan.php?edit=<?php echo e($kegiatan['uuid']); ?>" 
                               class="btn btn-sm btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="kegiatan.php?delete=<?php echo e($kegiatan['uuid']); ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirmDelete('Hapus kegiatan ini?')" title="Hapus">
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