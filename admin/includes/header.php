<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Admin AI Lab</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        #layoutSidenav {
            display: flex;
        }
        #layoutSidenav_nav {
            flex-basis: 225px;
            flex-shrink: 0;
            transition: transform 0.15s ease-in-out;
            z-index: 1038;
            transform: translateX(-225px);
        }
        #layoutSidenav_content {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
            flex-grow: 1;
            min-height: calc(100vh - 56px);
            margin-left: -225px;
        }
        .sb-sidenav-toggled #layoutSidenav_nav {
            transform: translateX(0);
        }
        .sb-sidenav-toggled #layoutSidenav_content {
            margin-left: 0;
        }
        @media (min-width: 992px) {
            #layoutSidenav_nav {
                transform: translateX(0);
            }
            #layoutSidenav_content {
                margin-left: 0;
            }
        }
        .sb-topnav {
            padding-left: 0;
            height: 56px;
            z-index: 1039;
        }
        .sb-sidenav {
            display: flex;
            flex-direction: column;
            height: 100%;
            flex-wrap: nowrap;
        }
        .sb-sidenav-menu {
            flex-grow: 1;
        }
        .sb-sidenav-menu .nav {
            flex-direction: column;
            flex-wrap: nowrap;
        }
        .sb-sidenav-menu .nav .nav-link {
            padding: 0.75rem 1rem;
            color: rgba(255, 255, 255, 0.5);
        }
        .sb-sidenav-menu .nav .nav-link:hover {
            color: #fff;
        }
        .sb-sidenav-menu .nav .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sb-sidenav-dark {
            background-color: #212529;
            color: rgba(255, 255, 255, 0.5);
        }
    </style>
</head>
<body class="sb-nav-fixed">
    <!-- Top Navbar -->
    <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
        <a class="navbar-brand ps-3" href="dashboard.php">AI Lab Admin</a>
        <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle" href="#!">
            <i class="fas fa-bars"></i>
        </button>
        
        <ul class="navbar-nav ms-auto me-3">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user fa-fw"></i> <?php echo getLoggedInUser()['username']; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="../index.php" target="_blank">
                        <i class="fas fa-globe me-2"></i>Lihat Website
                    </a></li>
                    <li><hr class="dropdown-divider" /></li>
                    <li><a class="dropdown-item" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a></li>
                </ul>
            </li>
        </ul>
    </nav>

    <div id="layoutSidenav">
        <!-- Sidebar -->
        <div id="layoutSidenav_nav">
            <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
                <div class="sb-sidenav-menu">
                    <div class="nav">
                        <div class="sb-sidenav-menu-heading">Core</div>
                        <a class="nav-link <?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>" 
                           href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>

                        <div class="sb-sidenav-menu-heading">Konten</div>
                        <a class="nav-link <?php echo ($current_page == 'profile') ? 'active' : ''; ?>" 
                           href="profile.php">
                            <i class="fas fa-info-circle me-2"></i>Profile Lab
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'anggota') ? 'active' : ''; ?>" 
                           href="anggota.php">
                            <i class="fas fa-users me-2"></i>Anggota
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'berita') ? 'active' : ''; ?>" 
                           href="berita.php">
                            <i class="fas fa-newspaper me-2"></i>Berita
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'kegiatan') ? 'active' : ''; ?>" 
                           href="kegiatan.php">
                            <i class="fas fa-calendar-alt me-2"></i>Kegiatan
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'publikasi') ? 'active' : ''; ?>" 
                           href="publikasi.php">
                            <i class="fas fa-book me-2"></i>Publikasi
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'produk') ? 'active' : ''; ?>" 
                           href="produk.php">
                            <i class="fas fa-box me-2"></i>Produk
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'galeri') ? 'active' : ''; ?>" 
                           href="galeri.php">
                            <i class="fas fa-images me-2"></i>Galeri
                        </a>
                        <a class="nav-link <?php echo ($current_page == 'partnership') ? 'active' : ''; ?>" 
                           href="partnership.php">
                            <i class="fas fa-handshake me-2"></i>Partnership
                        </a>
                    </div>
                </div>
                <div class="sb-sidenav-footer">
                    <div class="small">Logged in as:</div>
                    <?php echo getLoggedInUser()['username']; ?>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div id="layoutSidenav_content">
            <main>
                <?php 
                $flash = getFlashMessage();
                if($flash): 
                ?>
                <div class="container-fluid px-4 mt-4">
                    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                        <?php echo $flash['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
                <?php endif; ?>