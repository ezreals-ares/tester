<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'anggota';
$page_title = 'Kelola Anggota';

// Handle Delete
if(isset($_GET['delete'])) {
    $uuid = $_GET['delete'];
    
    // Hapus foto jika ada
    $anggota = fetchOne("SELECT path_gambar FROM anggota WHERE uuid = ?", [$uuid]);
    if($anggota && $anggota['path_gambar']) {
        deleteFile('../' . $anggota['path_gambar']);
    }
    
    if(execute("DELETE FROM anggota WHERE uuid = ?", [$uuid])) {
        setFlashMessage('Anggota berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus anggota', 'danger');
    }
    header('Location: anggota.php');
    exit();
}

// Handle Add/Edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uuid = $_POST['uuid'] ?? null;
    $nama = trim($_POST['nama']);
    $nidn = trim($_POST['nidn']);
    $jabatan = $_POST['jabatan'];
    $status = $_POST['status'];
    $path_gambar = '';
    
    // Handle upload foto
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $upload = uploadFile($_FILES['foto'], '../uploads/anggota/');
        if($upload['success']) {
            $path_gambar = str_replace('../', '', $upload['path']);
            
            // Hapus foto lama jika update
            if($uuid) {
                $old = fetchOne("SELECT path_gambar FROM anggota WHERE uuid = ?", [$uuid]);
                if($old && $old['path_gambar']) {
                    deleteFile('../' . $old['path_gambar']);
                }
            }
        }
    }
    
    if($uuid) {
        // Update
        if($path_gambar) {
            $sql = "UPDATE anggota SET nama = ?, nidn = ?, jabatan = ?, status = ?, path_gambar = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
            $params = [$nama, $nidn, $jabatan, $status, $path_gambar, $uuid];
        } else {
            $sql = "UPDATE anggota SET nama = ?, nidn = ?, jabatan = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
            $params = [$nama, $nidn, $jabatan, $status, $uuid];
        }
        
        if(execute($sql, $params)) {
            setFlashMessage('Anggota berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate anggota', 'danger');
        }
    } else {
        // Insert
        $sql = "INSERT INTO anggota (nama, nidn, jabatan, status, path_gambar) VALUES (?, ?, ?, ?, ?)";
        if(execute($sql, [$nama, $nidn, $jabatan, $status, $path_gambar])) {
            setFlashMessage('Anggota berhasil ditambahkan', 'success');
        } else {
            setFlashMessage('Gagal menambahkan anggota', 'danger');
        }
    }
    header('Location: anggota.php');
    exit();
}

// Get data for edit
$edit_data = null;
if(isset($_GET['edit'])) {
    $edit_data = fetchOne("SELECT * FROM anggota WHERE uuid = ?", [$_GET['edit']]);
}

// Get all anggota
$anggota_list = fetchAll("SELECT * FROM anggota ORDER BY 
    CASE jabatan WHEN 'ketua' THEN 1 ELSE 2 END,
    CASE status WHEN 'dosen' THEN 1 ELSE 2 END,
    nama");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Anggota</li>
    </ol>

    <!-- Form Add/Edit -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-<?php echo $edit_data ? 'edit' : 'plus'; ?> me-1"></i>
            <?php echo $edit_data ? 'Edit Anggota' : 'Tambah Anggota Baru'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if($edit_data): ?>
                <input type="hidden" name="uuid" value="<?php echo e($edit_data['uuid']); ?>">
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama" name="nama" 
                               value="<?php echo $edit_data ? e($edit_data['nama']) : ''; ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="nidn" class="form-label">NIDN/NIM</label>
                        <input type="text" class="form-control" id="nidn" name="nidn" 
                               value="<?php echo $edit_data ? e($edit_data['nidn']) : ''; ?>"
                               placeholder="Isi jika dosen">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="jabatan" class="form-label">Jabatan <span class="text-danger">*</span></label>
                        <select class="form-select" id="jabatan" name="jabatan" required>
                            <option value="">Pilih Jabatan</option>
                            <option value="ketua" <?php echo ($edit_data && $edit_data['jabatan'] == 'ketua') ? 'selected' : ''; ?>>Ketua</option>
                            <option value="anggota" <?php echo ($edit_data && $edit_data['jabatan'] == 'anggota') ? 'selected' : ''; ?>>Anggota</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="">Pilih Status</option>
                            <option value="dosen" <?php echo ($edit_data && $edit_data['status'] == 'dosen') ? 'selected' : ''; ?>>Dosen</option>
                            <option value="mahasiswa" <?php echo ($edit_data && $edit_data['status'] == 'mahasiswa') ? 'selected' : ''; ?>>Mahasiswa</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="foto" class="form-label">Foto Profil</label>
                    <input type="file" class="form-control" id="foto" name="foto" accept="image/*"
                           onchange="previewImage(this, 'preview')">
                    <div class="form-text">Format: JPG, PNG. Maksimal 5MB</div>
                    
                    <?php if($edit_data && $edit_data['path_gambar']): ?>
                    <div class="mt-2">
                        <p class="mb-1"><strong>Foto saat ini:</strong></p>
                        <img src="../<?php echo e($edit_data['path_gambar']); ?>" id="preview" 
                             class="img-thumbnail" style="max-width: 200px;">
                    </div>
                    <?php else: ?>
                    <img id="preview" class="img-thumbnail mt-2" style="max-width: 200px; display: none;">
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i><?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <?php if($edit_data): ?>
                    <a href="anggota.php" class="btn btn-secondary">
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
            Daftar Anggota
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>NIDN/NIM</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($anggota_list as $anggota): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td>
                            <?php if($anggota['path_gambar']): ?>
                            <img src="../<?php echo e($anggota['path_gambar']); ?>" 
                                 class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                            <?php else: ?>
                            <span class="badge bg-secondary">No Photo</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($anggota['nama']); ?></td>
                        <td><?php echo e($anggota['nidn']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $anggota['jabatan'] == 'ketua' ? 'danger' : 'info'; ?>">
                                <?php echo ucfirst(e($anggota['jabatan'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $anggota['status'] == 'dosen' ? 'success' : 'primary'; ?>">
                                <?php echo ucfirst(e($anggota['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <a href="anggota.php?edit=<?php echo e($anggota['uuid']); ?>" 
                               class="btn btn-sm btn-warning" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="anggota.php?delete=<?php echo e($anggota['uuid']); ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirmDelete('Hapus anggota ini?')" title="Hapus">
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