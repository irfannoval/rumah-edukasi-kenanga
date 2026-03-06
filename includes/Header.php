<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Rumah Edukasi Kenanga Indramayu'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/modern-ui.css">
    <style>
        body {
            font-size: 0.9rem;
            background-color: #f8f9fc;
        }
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
            background: linear-gradient(180deg, #00A8E8 0%, #5C9F6B 100%);
        }
        
        /* Mobile Sidebar Toggle Fix */
        @media (max-width: 767.98px) {
            .sidebar {
                position: fixed;
                top: 48px;
                left: -100%;
                width: 280px;
                transition: left 0.3s ease-in-out;
                z-index: 9999;
                padding-top: 0;
            }
            .sidebar.show {
                left: 0;
            }
            main {
                margin-left: 0 !important;
            }
        }
        
        .sidebar-sticky {
            position: relative;
            top: 0;
            height: calc(100vh - 48px);
            padding-top: .5rem;
            overflow-x: hidden;
            overflow-y: auto;
        }
        .sidebar .nav-link {
            font-weight: 500;
            color: rgba(255, 255, 255, .8);
            padding: 12px 20px;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, .1);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, .15);
            border-left-color: #fff;
        }
        .sidebar .nav-link i {
            margin-right: 8px;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.08);
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,.05);
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 600;
        }
        main {
            margin-left: 240px;
        }
        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                padding: 0;
            }
            main {
                margin-left: 0;
            }
        }
    </style>
    
    <!-- Mobile Responsive CSS v4.1 - DESKTOP SAFE -->
    <style>
    /* ===== HANYA AKTIF DI MOBILE (max-width: 1024px) ===== */
    @media (max-width: 1024px) {
        /* Prevent horizontal scroll on mobile only */
        html {
            overflow-x: hidden !important;
        }
        
        body {
            overflow-x: hidden !important;
        }
        
        /* Sidebar mobile */
        .sidebar {
            position: fixed !important;
            left: -100% !important;
            z-index: 9999 !important;
            transition: left 0.3s ease !important;
            width: 280px !important;
            max-width: 80vw !important;
        }
        
        .sidebar.show {
            left: 0 !important;
        }
        
        /* Main content full width */
        main.col-md-9,
        main.ms-sm-auto,
        main.col-lg-10 {
            width: 100% !important;
            margin-left: 0 !important;
        }
        
        /* Hamburger button */
        .mobile-menu-toggle {
            display: flex !important;
            position: fixed !important;
            top: 10px !important;
            left: 10px !important;
            z-index: 10000 !important;
            background: linear-gradient(135deg, #00A8E8, #5C9F6B) !important;
            color: white !important;
            border: none !important;
            padding: 10px !important;
            border-radius: 8px !important;
            width: 44px !important;
            height: 44px !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2) !important;
        }
        
        /* Overlay */
        .sidebar-overlay {
            display: none !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: rgba(0,0,0,0.6) !important;
            z-index: 9998 !important;
        }
        
        .sidebar-overlay.show {
            display: block !important;
        }
        
        /* Navbar padding */
        .navbar {
            padding-left: 55px !important;
        }
    }
    
    /* ===== MOBILE PHONE ONLY (max-width: 768px) ===== */
    @media (max-width: 768px) {
        /* Main content */
        main {
            padding-top: 60px !important;
        }
        
        /* Buttons */
        .d-flex.justify-content-between .btn {
            width: 100% !important;
            margin-bottom: 8px !important;
        }
        
        /* Tables */
        .table {
            font-size: 0.85rem !important;
        }
        
        /* Cards */
        .card {
            margin-bottom: 12px !important;
        }
    }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="#">
            <i class="bi bi-mortarboard-fill me-2"></i>Rumah Edukasi
        </a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="navbar-nav">
            <div class="nav-item text-nowrap">
                <a class="nav-link px-3" href="<?php echo BASE_URL; ?>logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>