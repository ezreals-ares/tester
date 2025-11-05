<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'publikasi';
$page_title = 'Kelola Publikasi';

// Handle Delete
if(isset($_GET['delete'])) {
    $uuid = $_GET['delete'];
    if(execute("DELETE FROM publikasi WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Publikasi berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus publikasi', 'danger');
    }
    header('Location: publikasi.php');
    exit();
}

// Handle Add/Edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $judul = trim($_POST['judul']);
    $tahun = $_POST['tahun'] ? (int)$_POST['tahun'] : null;
    $penulis_id = $_POST['penulis_id'] ? $_POST['penulis_id'] : null;
    $tautan = trim($_POST['tautan']);
    $kategori = trim($_POST['kategori']);
    
    if($uuid) {
        // Update
        $sql = "UPDATE publikasi SET judul = ?, tahun = ?, penulis_id = ?, tautan = ?, kategori = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
        if(execute($sql, [$judul, $tahun, $penulis_id, $tautan, $kategori, $uuid])) {
            setFlashMessage('Publikasi berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate publikasi', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO publikasi (judul, tahun, penulis_id, tautan, kategori) VALUES (?, ?, ?, ?, ?)";
        if(execute($sql, [$judul, $tahun, $penulis_id, $tautan, $kategori])) {
            setFlashMessage('Publikasi berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan publikasi', 'danger');
        }
    }
    header('Location: publikasi.php');
    exit();
}

// Get data for edit
$edit_data = null;
if(isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM publikasi WHERE uuid = ?", [$_GET['edit']]);
}

// Get all publikasi dengan join ke anggota
$publikasi_list = fetchAll("
    SELECT p.*, a.nama as penulis_nama 
    FROM publikasi p 
    LEFT JOIN anggota a ON p.penulis_id = a.uuid 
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
        <li class="breadcrumb-item active">Publikasi</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Publikasi' : 'Tambah Publikasi Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?php if($edit_data): ?>
                <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>
                
                <div class="mb-3">
                    <label for="judul" class="form-label">Judul Publikasi <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="judul" name="judul" 
                           value="<?php echo $edit_data ? e($edit_data['judul']) : ''; ?>" 
                           placeholder="Contoh: Deep Learning for Image Recognition" required>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="tahun" class="form-label">Tahun Publikasi</label>
                        <input type="number" class="form-control" id="tahun" name="tahun" 
                               value="<?php echo $edit_data ? e($edit_data['tahun']) : date('Y'); ?>" 
                               min="2000" max="<?php echo date('Y'); ?>"
                               placeholder="<?php echo date('Y'); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="penulis_id" class="form-label">Penulis/Peneliti</label>
                        <select class="form-select" id="penulis_id" name="penulis_id">
                            <option value="">Pilih Penulis</option>
                            <?php foreach($anggota_list as $anggota): ?>
                            <option value="<?php echo $anggota['uuid']; ?>" 
                                    <?php echo ($edit_data && $edit_data['penulis_id'] == $anggota['uuid']) ? 'selected' : ''; ?>>
                                <?php echo e($anggota['nama']); ?> 
                                (<?php echo ucfirst(e($anggota['status'])); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Pilih anggota yang menjadi penulis</div>
                    </div>
                    <div class="col-md-4">
                        <label for="kategori" class="form-label">Kategori/Jenis</label>
                        <input type="text" class="form-control" id="kategori" name="kategori" 
                               value="<?php echo $edit_data ? e($edit_data['kategori']) : ''; ?>"
                               placeholder="Contoh: Journal, Conference, Book Chapter"
                               list="kategori-list">
                        <datalist id="kategori-list">
                            <option value="International Journal">
                            <option value="National Journal">
                            <option value="International Conference">
                            <option value="National Conference">
                            <option value="Book Chapter">
                        </datalist>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="tautan" class="form-label">Link/Tautan Publikasi</label>
                    <input type="url" class="form-control" id="tautan" name="tautan" 
                           value="<?php echo $edit_data ? e($edit_data['tautan']) : ''; ?>"
                           placeholder="https://doi.org/... atau link ke paper">
                    <div class="form-text">Link ke DOI, ResearchGate, Google Scholar, atau repository</div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Tips:</strong> Pastikan link publikasi valid dan dapat diakses publik.
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if($edit_data): ?>
                    <a href="publikasi.php" class="btn btn-secondary">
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
            Daftar Publikasi (Total: <?php echo count($publikasi_list); ?>)
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 35%;">Judul</th>
                        <th style="width: 10%;">Tahun</th>
                        <th style="width: 20%;">Penulis</th>
                        <th style="width: 15%;">Kategori</th>
                        <th style="width: 15%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($publikasi_list as $pub): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td>
                            <strong><?php echo e($pub['judul']); ?></strong>
                            <?php if($pub['tautan']): ?>
                            <br>
                            <a href="<?php echo e($pub['tautan']); ?>" target="_blank" 
                               class="badge bg-info text-decoration-none">
                                <i class="fas fa-external-link-alt"></i> Lihat
                            </a>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-secondary"><?php echo $pub['tahun'] ?? '-'; ?></span>
                        </td>
                        <td>
                            <?php if($pub['penulis_nama']): ?>
                                <i class="fas fa-user me-1"></i>
                                <?php echo e($pub['penulis_nama']); ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $pub['kategori'] ? e($pub['kategori']) : '-'; ?></td>
                        <td>
                            <a href="publikasi.php?edit=<?php echo e($pub['uuid']); ?>" 
                               class="btn btn-sm btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="publikasi.php?delete=<?php echo e($pub['uuid']); ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirmDelete('Hapus publikasi ini?')" title="Hapus">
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
        <div class="col-md-4">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <h4><?php echo count($publikasi_list); ?></h4>
                    <div>Total Publikasi</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">
                    <h4>
                        <?php 
                        $years = fetchAll("SELECT DISTINCT tahun FROM publikasi WHERE tahun IS NOT NULL");
                        echo count($years);
                        ?>
                    </h4>
                    <div>Tahun Publikasi</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white mb-4">
                <div class="card-body">
                    <h4>
                        <?php 
                        $authors = fetchOne("SELECT COUNT(DISTINCT penulis_id) as total FROM publikasi WHERE penulis_id IS NOT NULL");
                        echo $authors['total'];
                        ?>
                    </h4>
                    <div>Penulis Aktif</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>