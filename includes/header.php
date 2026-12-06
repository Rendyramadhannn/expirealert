<?php

require_once __DIR__ . '/functions.php';

$page_title    = $page_title ?? 'ExpireAlert';
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$nama_user     = $_SESSION['nama']  ?? 'Pengguna';
$email_user    = $_SESSION['email'] ?? '';


$menu = [
    ['file' => 'dashboard.php', 'ikon' => 'bi-speedometer2',   'label' => 'Dashboard'],
    ['file' => 'kategori.php',  'ikon' => 'bi-tags',           'label' => 'Kategori'],
    ['file' => 'produk.php',    'ikon' => 'bi-box-seam',       'label' => 'Data Produk'],
    ['file' => 'stok.php',      'ikon' => 'bi-hourglass-split', 'label' => 'Monitoring Stok & Expired'],
    ['file' => 'riwayat.php',   'ikon' => 'bi-clock-history',  'label' => 'Riwayat Stok'],
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | ExpireAlert</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --ea-sidebar-w: 260px;
            --ea-primary: #10b981;
        }

        body {
            background: #f4f6fb;
        }


        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            width: var(--ea-sidebar-w);
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            color: #cbd5e1;
            display: flex;
            flex-direction: column;
            padding: 1.25rem 1rem;
            z-index: 1045;
            transition: transform .25s ease;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .25rem .5rem 1.25rem;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--ea-primary);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 1.3rem;
        }

        .brand-name {
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
            line-height: 1.1;
        }

        .brand-sub {
            color: #94a3b8;
        }

        .sidebar-label {
            font-size: .7rem;
            letter-spacing: .08em;
            color: #64748b;
            padding: .5rem .75rem;
        }

        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            color: #cbd5e1;
            font-weight: 500;
            padding: .65rem .85rem;
            margin-bottom: .25rem;
            border-radius: .65rem;
        }

        .sidebar-nav .nav-link:hover {
            background: rgba(255, 255, 255, .07);
            color: #fff;
        }

        .sidebar-nav .nav-link.active {
            background: var(--ea-primary);
            color: #fff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, .35);
        }

        .sidebar-bottom {
            margin-top: auto;
            border-top: 1px solid rgba(255, 255, 255, .1);
            padding-top: 1rem;
        }

        .sidebar-bottom .nav-link {
            color: #fca5a5;
        }


        .main-wrapper {
            margin-left: var(--ea-sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .75rem 1.5rem;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid #e5e7eb;
        }

        .topbar-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0;
        }

        .content {
            flex: 1;
            padding: 1.5rem;
        }

        .app-footer {
            padding: 1rem 1.5rem;
            background: #fff;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: .85rem;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .5);
            z-index: 1040;
        }


        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-backdrop.show {
                display: block;
            }

            .main-wrapper {
                margin-left: 0;
            }

            .content {
                padding: 1rem;
            }
        }
    </style>
</head>

<body>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-icon"><i class="bi bi-alarm-fill"></i></span>
            <div>
                <div class="brand-name">ExpireAlert</div>
                <small class="brand-sub">Monitoring FEFO</small>
            </div>
        </div>

        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="nav flex-column sidebar-nav">
            <?php foreach ($menu as $m): ?>
                <a class="nav-link <?= $halaman_aktif === $m['file'] ? 'active' : '' ?>"
                    href="<?= e($m['file']) ?>">
                    <i class="bi <?= e($m['ikon']) ?>"></i>
                    <span><?= e($m['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <nav class="nav flex-column sidebar-nav">
                <a class="nav-link" href="../logout.php">
                    <i class="bi bi-box-arrow-left"></i><span>Keluar</span>
                </a>
            </nav>
        </div>
    </aside>
    <div class="main-wrapper">

        <header class="topbar">
            <button type="button" class="btn btn-light d-lg-none" id="sidebarToggle" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="topbar-title"><?= e($page_title) ?></h1>

            <div class="dropdown ms-auto">
                <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle fs-5"></i>
                    <span class="d-none d-sm-inline"><?= e($nama_user) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="px-3 py-2">
                        <div class="fw-semibold"><?= e($nama_user) ?></div>
                        <small class="text-muted"><?= e($email_user) ?></small>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item text-danger" href="../logout.php">
                            <i class="bi bi-box-arrow-left me-2"></i>Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content">
            <?php tampil_flash();
            ?>