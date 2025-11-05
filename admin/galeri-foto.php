<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'galeri';
$page_title = 'Kelola Foto Album';

// Get album UUID
$album_id = isset($_GET['id']) ? $_GET['id'] : '';
$album = fetchOne("SELECT * FROM galeri WHERE uuid = ?", [$album_id]);

if (!$album) {
    setFlashMessage('Album tidak ditemukan', 'danger');
    header('Location: galeri.php');
    exit();
}

// Handle Multiple Upload
if (isset($_POST['upload'])) {
    $uploaded = 0;
    $failed = 0;

    if (isset($_FILES['fotos']) && !empty($_FILES['fotos']['name'][0])) {
        $total_files = count($_FILES['fotos']['name']);

        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['fotos']['error'][$i] == 0) {
                // Create temporary file array for single file
                $temp_file = array(
                    'name' => $_FILES['fotos']['name'][$i],
                    'type' => $_FILES['fotos']['type'][$i],
                    'tmp_name' => $_FILES['fotos']['tmp_name'][$i],
                    'error' => $_FILES['fotos']['error'][$i],
                    'size' => $_FILES['fotos']['size'][$i]
                );

                $upload = uploadFile($temp_file, '../uploads/galeri/');

                if ($upload['success']) {
                    $path = str_replace('../', '', $upload['path']);
                    if (execute("INSERT INTO foto (path_gambar, id_galeri) VALUES (?, ?)", [$path, $album_id])) {
                        $uploaded++;
                    } else {
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            }
        }

        if ($uploaded > 0) {
            setFlashMessage("$uploaded foto berhasil diupload", 'success');
        }
        if ($failed > 0) {
            setFlashMessage("$failed foto gagal diupload", 'warning');
        }
    } else {
        setFlashMessage('Pilih minimal 1 foto untuk diupload', 'danger');
    }

    header("Location: galeri-foto.php?id=$album_id");
    exit();
}

// Handle Delete Photo
if (isset($_GET['delete'])) {
    $foto_uuid = $_GET['delete'];
    $foto = fetchOne("SELECT path_gambar FROM foto WHERE uuid = ?", [$foto_uuid]);

    if ($foto && $foto['path_gambar']) {
        deleteFile('../' . $foto['path_gambar']);
    }

    if (execute("DELETE FROM foto WHERE uuid = ?", [$foto_uuid])) {
        setFlashMessage('Foto berhasil dihapus', 'success');
    } else {
        setFlashMessage('Gagal menghapus foto', 'danger');
    }

    header("Location: galeri-foto.php?id=$album_id");
    exit();
}

// Get all photos in this album
$fotos = fetchAll("SELECT * FROM foto WHERE id_galeri = ? ORDER BY created_at DESC", [$album_id]);

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Kelola Foto: <?php echo e($album['judul']); ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="galeri.php">Galeri</a></li>
        <li class="breadcrumb-item active">Kelola Foto</li>
    </ol>

    <!-- Upload Form -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <i class="fas fa-cloud-upload-alt me-1"></i>
            Upload Foto Baru
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="fotos" class="form-label">Pilih Foto (Multiple)</label>
                    <input type="file" class="form-control" id="fotos" name="fotos[]"
                        accept="image/*" multiple required>
                    <div class="form-text">
                        <i class="fas fa-info-circle me-1"></i>
                        Format: JPG, PNG, GIF. Max 5MB per file. Bisa pilih banyak foto sekaligus (Ctrl+Click atau Cmd+Click)
                    </div>
                </div>

                <div id="preview-container" class="row mb-3"></div>

                <button type="submit" name="upload" class="btn btn-success">
                    <i class="fas fa-upload me-2"></i>Upload Foto
                </button>
                <a href="galeri.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </form>
        </div>
    </div>

    <!-- Photo Grid -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-images me-1"></i>
            Foto dalam Album (<?php echo count($fotos); ?> foto)
        </div>
        <div class="card-body">
            <?php if (count($fotos) > 0): ?>
                <div class="row">
                    <?php foreach ($fotos as $foto): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                            <div class="card">
                                <img src="../<?php echo e($foto['path_gambar']); ?>"
                                    class="card-img-top"
                                    style="height: 200px; object-fit: cover;"
                                    alt="Foto">
                                <div class="card-body text-center">
                                    <small class="text-muted d-block mb-2">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('d/m/Y', strtotime($foto['created_at'])); ?>
                                    </small>
                                    <div class="btn-group" role="group">
                                        <a href="../<?php echo e($foto['path_gambar']); ?>"
                                            target="_blank"
                                            class="btn btn-sm btn-primary"
                                            title="Lihat">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="galeri-foto.php?id=<?php echo $album_id; ?>&delete=<?php echo e($foto['uuid']); ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirmDelete('Hapus foto ini?')"
                                            title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>
                    Belum ada foto dalam album ini. Upload foto menggunakan form di atas.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Preview images before upload
    document.getElementById('fotos').addEventListener('change', function(e) {
        const preview = document.getElementById('preview-container');
        preview.innerHTML = '';

        const files = e.target.files;

        if (files.length > 0) {
            for (let i = 0; i < files.length; i++) {
                if (files[i].type.startsWith('image/')) {
                    const reader = new FileReader();

                    reader.onload = function(e) {
                        const col = document.createElement('div');
                        col.className = 'col-lg-2 col-md-3 col-4 mb-2';
                        col.innerHTML = `
                        <div class="card">
                            <img src="${e.target.result}" class="card-img-top" style="height: 100px; object-fit: cover;">
                            <div class="card-body p-2 text-center">
                                <small class="text-muted">${files[i].name.substring(0, 15)}...</small>
                            </div>
                        </div>
                    `;
                        preview.appendChild(col);
                    }

                    reader.readAsDataURL(files[i]);
                }
            }
        }
    });
</script>

<?php include 'includes/footer.php'; ?>