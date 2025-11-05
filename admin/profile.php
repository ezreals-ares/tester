<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$current_page = 'profile';
$page_title = 'Edit Profile Lab';

// Handle Update
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $visi = trim($_POST['visi']);
    $misi = trim($_POST['misi']);
    $sejarah = trim($_POST['sejarah']);
    
    // Cek apakah sudah ada data profile
    $existing = fetchOne("SELECT uuid FROM profile LIMIT 1");
    
    if($existing) {
        // Update
        $sql = "UPDATE profile SET visi = ?, misi = ?, sejarah = ?, updated_at = CURRENT_TIMESTAMP WHERE uuid = ?";
        if(execute($sql, [$visi, $misi, $sejarah, $existing['uuid']])) {
            setFlashMessage('Profile berhasil diupdate', 'success');
        } else {
            setFlashMessage('Gagal mengupdate profile', 'danger');
        }
    } else {
        // Insert (first time)
        $sql = "INSERT INTO profile (visi, misi, sejarah) VALUES (?, ?, ?)";
        if(execute($sql, [$visi, $misi, $sejarah])) {
            setFlashMessage('Profile berhasil dibuat', 'success');
        } else {
            setFlashMessage('Gagal membuat profile', 'danger');
        }
    }
    header('Location: profile.php');
    exit();
}

// Get current profile data
$profile = fetchOne("SELECT * FROM profile LIMIT 1");

include 'includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Profile Lab</li>
    </ol>

    <!-- Profile Form -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle me-1"></i>
                    Informasi Profile Laboratorium
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <!-- Visi -->
                        <div class="mb-4">
                            <label for="visi" class="form-label">
                                <h5><i class="fas fa-eye text-primary me-2"></i>Visi Laboratorium</h5>
                            </label>
                            <textarea class="form-control" id="visi" name="visi" rows="5" required 
                                      placeholder="Tuliskan visi laboratorium..."><?php echo $profile ? e($profile['visi']) : ''; ?></textarea>
                            <div class="form-text">
                                Visi merupakan cita-cita atau tujuan jangka panjang laboratorium.
                            </div>
                        </div>

                        <!-- Misi -->
                        <div class="mb-4">
                            <label for="misi" class="form-label">
                                <h5><i class="fas fa-bullseye text-success me-2"></i>Misi Laboratorium</h5>
                            </label>
                            <textarea class="form-control" id="misi" name="misi" rows="8" required 
                                      placeholder="Tuliskan misi laboratorium (pisahkan dengan enter untuk membuat list)..."><?php echo $profile ? e($profile['misi']) : ''; ?></textarea>
                            <div class="form-text">
                                Misi merupakan langkah-langkah untuk mencapai visi. Pisahkan setiap poin dengan enter untuk membuat list.
                            </div>
                        </div>

                        <!-- Sejarah -->
                        <div class="mb-4">
                            <label for="sejarah" class="form-label">
                                <h5><i class="fas fa-history text-warning me-2"></i>Sejarah Laboratorium</h5>
                            </label>
                            <textarea class="form-control" id="sejarah" name="sejarah" rows="8" required 
                                      placeholder="Tuliskan sejarah singkat laboratorium..."><?php echo $profile ? e($profile['sejarah']) : ''; ?></textarea>
                            <div class="form-text">
                                Ceritakan sejarah pendirian dan perkembangan laboratorium.
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save me-2"></i>Simpan Profile
                            </button>
                            <a href="../about.php" target="_blank" class="btn btn-outline-secondary btn-lg">
                                <i class="fas fa-eye me-2"></i>Preview
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar - Preview Info -->
        <div class="col-lg-4">
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-info-circle me-1"></i>
                    Tips Penulisan
                </div>
                <div class="card-body">
                    <h6 class="fw-bold">Visi</h6>
                    <ul class="small mb-3">
                        <li>Singkat dan jelas (1-2 paragraf)</li>
                        <li>Menggambarkan tujuan jangka panjang</li>
                        <li>Inspiratif dan ambisius</li>
                    </ul>

                    <h6 class="fw-bold">Misi</h6>
                    <ul class="small mb-3">
                        <li>Berupa poin-poin konkret</li>
                        <li>Langkah untuk mencapai visi</li>
                        <li>Pisahkan dengan enter</li>
                        <li>Biasanya 3-5 poin</li>
                    </ul>

                    <h6 class="fw-bold">Sejarah</h6>
                    <ul class="small mb-3">
                        <li>Cerita kronologis</li>
                        <li>Tahun pendirian</li>
                        <li>Pencapaian penting</li>
                        <li>Perkembangan hingga kini</li>
                    </ul>
                </div>
            </div>

            <div class="card mb-4 border-success">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-lightbulb me-1"></i>
                    Contoh Format
                </div>
                <div class="card-body small">
                    <h6 class="fw-bold">Misi (Format List):</h6>
                    <pre class="bg-light p-2 rounded">1. Melakukan penelitian...
2. Mengembangkan produk...
3. Membangun kolaborasi...
4. Meningkatkan kompetensi...</pre>

                    <div class="alert alert-info mb-0 mt-3">
                        <i class="fas fa-info-circle me-1"></i>
                        Setiap baris akan otomatis menjadi list terpisah di halaman public.
                    </div>
                </div>
            </div>

            <?php if($profile): ?>
            <div class="card border-warning">
                <div class="card-header bg-warning">
                    <i class="fas fa-clock me-1"></i>
                    Update Terakhir
                </div>
                <div class="card-body">
                    <p class="mb-1">
                        <strong>Terakhir diupdate:</strong><br>
                        <?php echo date('d/m/Y H:i', strtotime($profile['updated_at'])); ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Auto-save warning
let formChanged = false;

$('textarea').on('change', function() {
    formChanged = true;
});

$(window).on('beforeunload', function() {
    if(formChanged) {
        return 'Anda memiliki perubahan yang belum disimpan. Yakin ingin meninggalkan halaman?';
    }
});

$('form').on('submit', function() {
    formChanged = false;
});
</script>

<?php include 'includes/footer.php'; ?>