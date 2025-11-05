<?php
require_once '../config/db.php';
require_once '../config/session.php';

requireLogin();

$page_title = 'Dashboard';

// Ambil statistik
$stats = [
    'berita' => fetchOne("SELECT COUNT(*) as total FROM berita")['total'],
    'kegiatan' => fetchOne("SELECT COUNT(*) as total FROM kegiatan")['total'],
    'publikasi' => fetchOne("SELECT COUNT(*) as total FROM publikasi")['total'],
    'produk' => fetchOne("SELECT COUNT(*) as total FROM produk")['total'],
    'anggota' => fetchOne("SELECT COUNT(*) as total FROM anggota")['total'],
    'galeri' => fetchOne("SELECT COUNT(*) as total FROM galeri")['total'],
    'partnership' => fetchOne("SELECT COUNT(*) as total FROM partnership")['total']
];

// Berita terbaru
$latest_news = fetchAll("SELECT * FROM berita ORDER BY created_at DESC LIMIT 5");

// Kegiatan mendatang
$upcoming_events = fetchAll("SELECT * FROM kegiatan WHERE tanggal >= CURRENT_DATE ORDER BY tanggal LIMIT 5");

include 'includes/header.php';
?>

<!-- Dashboard Content -->
<div class="container-fluid px-4">
    <h1 class="mt-4">Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Dashboard</li>
    </ol>

    <!-- Stats Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['berita']; ?></h3>
                    <div>Berita</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="berita.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-warning text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['kegiatan']; ?></h3>
                    <div>Kegiatan</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="kegiatan.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['publikasi']; ?></h3>
                    <div>Publikasi</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="publikasi.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-danger text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['produk']; ?></h3>
                    <div>Produk</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="produk.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-info text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['anggota']; ?></h3>
                    <div>Anggota</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="anggota.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-secondary text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['galeri']; ?></h3>
                    <div>Galeri</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="galeri.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-dark text-white mb-4">
                <div class="card-body">
                    <h3><?php echo $stats['partnership']; ?></h3>
                    <div>Partnership</div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="partnership.php">Lihat Detail</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-newspaper me-1"></i>
                    Berita Terbaru
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($latest_news as $news): ?>
                            <a href="berita.php" class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo e($news['judul']); ?></h6>
                                    <small><?php echo formatTanggalIndo($news['tanggal']); ?></small>
                                </div>
                                <small class="text-muted"><?php echo ucfirst(e($news['kategori'])); ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-calendar-alt me-1"></i>
                    Kegiatan Mendatang
                </div>
                <div class="card-body">
                    <?php if (count($upcoming_events) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($upcoming_events as $event): ?>
                                <a href="kegiatan.php" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo e($event['nama']); ?></h6>
                                        <small><?php echo formatTanggalIndo($event['tanggal']); ?></small>
                                    </div>
                                    <small class="text-muted"><?php echo ucfirst(e($event['kategori_kegiatan'])); ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Belum ada kegiatan mendatang</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>