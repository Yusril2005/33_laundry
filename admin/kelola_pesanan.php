<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

// Proteksi Halaman
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$success = "";
$error = "";

// Proses Update Status
if (isset($_POST['update_status'])) {
    $id_pesanan = mysqli_real_escape_string($conn, $_POST['id_pesanan']);
    $status_baru = mysqli_real_escape_string($conn, $_POST['status']);
    
    $query_update = "UPDATE riwayat_pesanan SET status = '$status_baru' WHERE id = $id_pesanan";
    if (mysqli_query($conn, $query_update)) {
        $success = "Status pesanan #$id_pesanan berhasil diperbarui!";
    } else {
        $error = "Gagal memperbarui status pesanan!";
    }
}

// Filter Status
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$where = "";
if ($filter && $filter != 'semua') {
    $where = "WHERE r.status = '$filter'";
}

// Ambil data dengan filter
$query = "SELECT r.*, p.nama_lengkap, p.no_telepon, pk.nama_paket 
          FROM riwayat_pesanan r 
          JOIN pelanggan p ON r.id_pelanggan = p.id 
          JOIN paket_layanan pk ON r.id_paket = pk.id 
          $where
          ORDER BY r.tanggal_pesan DESC";
$result = mysqli_query($conn, $query);

// Statistik untuk card
$total_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan"))['total'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'pending'"))['total'];
$total_menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'menunggu_pembayaran'"))['total'];
$total_diproses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'diproses'"))['total'];
$total_selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'selesai'"))['total'];
$total_dibayar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'dibayar'"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - 3.3 Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: #f5f7fb;
        }
        
        /* Navbar */
        .navbar {
            background: white;
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 2px solid #8b5cf6;
        }
        
        .logo h2 {
            color: #6d28d9;
            font-size: 1.6rem;
        }
        
        .logo span {
            color: #f97316;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info span {
            font-weight: 500;
            color: #333;
        }
        
        .badge-admin {
            background: #8b5cf6;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .logout-btn {
            background: #dc2626;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: 0.2s;
        }
        
        .logout-btn:hover {
            background: #b91c1c;
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
        }
        
        /* Welcome Card */
        .welcome-card {
            background: linear-gradient(135deg, #6d28d9, #8b5cf6);
            color: white;
            padding: 32px;
            border-radius: 20px;
            margin-bottom: 24px;
        }
        
        .welcome-card h1 {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }
        
        /* Alert */
        .alert-success {
            background: #dcfce7;
            border-left: 4px solid #10b981;
            color: #065f46;
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-error {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            color: #991b1b;
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: #c4b5fd;
        }
        
        .stat-card.active {
            border: 2px solid #7c3aed;
            background: #faf5ff;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #1f2937;
            margin: 8px 0;
        }
        
        .stat-label {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            background: #f3e8ff;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }
        
        .stat-icon i {
            font-size: 22px;
            color: #7c3aed;
        }
        
        /* Dashboard Layout */
        .dashboard-layout {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }
        
        /* Sidebar - SINKRON dengan dashboard.php */
        .sidebar {
            flex: 1;
            min-width: 260px;
            background: white;
            border-radius: 20px;
            padding: 24px;
            height: fit-content;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }
        
        .sidebar ul {
            list-style: none;
        }
        
        .sidebar li {
            margin: 6px 0;
            padding: 12px 16px;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.2s;
            font-weight: 500;
            color: #374151;
        }
        
        .sidebar li a {
            text-decoration: none;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .sidebar li i {
            width: 24px;
            font-size: 1.1rem;
        }
        
        .sidebar li.active {
            background: #7c3aed;
        }
        
        .sidebar li.active a {
            color: white;
        }
        
        .sidebar li:not(.active):hover {
            background: #f3e8ff;
        }
        
        .sidebar li:not(.active):hover a {
            color: #7c3aed;
        }
        
        .sidebar .menu-divider {
            height: 1px;
            background: #eef2ff;
            margin: 16px 0;
        }
        
        /* Main Content */
        .main-content {
            flex: 3;
            min-width: 300px;
        }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 16px 24px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }
        
        .filter-title {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #374151;
            font-weight: 600;
        }
        
        .filter-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: 0.2s;
            background: #f3f4f6;
            color: #374151;
        }
        
        .filter-btn:hover {
            background: #e5e7eb;
        }
        
        .filter-btn.active {
            background: #7c3aed;
            color: white;
        }
        
        /* Card */
        .card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }
        
        .card h3 {
            color: #1f2937;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card h3 i {
            color: #7c3aed;
        }
        
        /* Table */
        .table-wrapper {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 16px 12px;
            text-align: left;
            border-bottom: 1px solid #eef2ff;
        }
        
        th {
            background: #f8fafc;
            color: #374151;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr:hover {
            background: #faf5ff;
        }
        
        /* Status Badge */
        .status-pending {
            background: #fef3c7;
            color: #d97706;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-menunggu_pembayaran {
            background: #fed7aa;
            color: #c2410c;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-dibayar {
            background: #dbeafe;
            color: #2563eb;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .status-diproses {
            background: #e0e7ff;
            color: #4f46e5;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .status-selesai {
            background: #dcfce7;
            color: #16a34a;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .status-diambil {
            background: #d1fae5;
            color: #059669;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .status-dibatalkan {
            background: #fee2e2;
            color: #dc2626;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        /* Order ID */
        .order-id {
            font-weight: 700;
            color: #1f2937;
            font-size: 0.9rem;
        }
        
        .order-date {
            font-size: 0.7rem;
            color: #9ca3af;
            margin-top: 4px;
        }
        
        /* Customer Info */
        .customer-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }
        
        .customer-phone {
            font-size: 0.7rem;
            color: #7c3aed;
        }
        
        /* Package Info */
        .package-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }
        
        .package-price {
            font-size: 0.8rem;
            color: #7c3aed;
            font-weight: 600;
        }
        
        .package-weight {
            font-size: 0.7rem;
            color: #6b7280;
        }
        
        /* Button */
        .btn-view {
            background: #f3e8ff;
            color: #7c3aed;
            border: none;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: 0.2s;
        }
        
        .btn-view:hover {
            background: #7c3aed;
            color: white;
        }
        
        /* Select Status */
        .status-select {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.75rem;
            outline: none;
            background: white;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .status-select:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.1);
        }
        
        .btn-update {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            margin-left: 8px;
        }
        
        .btn-update:hover {
            background: #6d28d9;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        
        /* Footer */
        .footer {
            margin-top: 32px;
            padding: 20px;
            text-align: center;
            color: #9ca3af;
            font-size: 0.8rem;
            border-top: 1px solid #eef2ff;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
            }
            
            .container {
                padding: 16px;
            }
            
            .welcome-card {
                padding: 20px;
            }
            
            .welcome-card h1 {
                font-size: 1.4rem;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .main-content {
                width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            th, td {
                padding: 12px 8px;
                font-size: 0.75rem;
            }
            
            .btn-update {
                padding: 6px 10px;
                margin-left: 4px;
            }
            
            .status-select {
                padding: 6px 8px;
                font-size: 0.7rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="logo">
            <h2><i class="fas fa-tshirt"></i> Laundry<span>App</span></h2>
        </div>
        <div class="user-info">
            <span class="badge-admin"><i class="fas fa-shield-alt"></i> ADMIN</span>
            <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin') ?></span>
            <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h1><i class="fas fa-box"></i> Kelola Pesanan</h1>
            <p>Pantau, update status, dan kelola semua pesanan laundry dengan mudah.</p>
        </div>

        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle" style="font-size: 20px;"></i>
                <span><?= $success ?></span>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-triangle" style="font-size: 20px;"></i>
                <span><?= $error ?></span>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card <?= $filter == '' || $filter == 'semua' ? 'active' : '' ?>" onclick="window.location.href='?filter=semua'">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-number"><?= $total_all ?></div>
                <div class="stat-label">Semua Pesanan</div>
            </div>
            <div class="stat-card <?= $filter == 'pending' ? 'active' : '' ?>" onclick="window.location.href='?filter=pending'">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?= $total_pending ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card <?= $filter == 'menunggu_pembayaran' ? 'active' : '' ?>" onclick="window.location.href='?filter=menunggu_pembayaran'">
                <div class="stat-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="stat-number"><?= $total_menunggu ?></div>
                <div class="stat-label">Menunggu Bayar</div>
            </div>
            <div class="stat-card <?= $filter == 'dibayar' ? 'active' : '' ?>" onclick="window.location.href='?filter=dibayar'">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= $total_dibayar ?></div>
                <div class="stat-label">Dibayar</div>
            </div>
            <div class="stat-card <?= $filter == 'diproses' ? 'active' : '' ?>" onclick="window.location.href='?filter=diproses'">
                <div class="stat-icon">
                    <i class="fas fa-cogs"></i>
                </div>
                <div class="stat-number"><?= $total_diproses ?></div>
                <div class="stat-label">Diproses</div>
            </div>
            <div class="stat-card <?= $filter == 'selesai' ? 'active' : '' ?>" onclick="window.location.href='?filter=selesai'">
                <div class="stat-icon">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-number"><?= $total_selesai ?></div>
                <div class="stat-label">Selesai</div>
            </div>
        </div>

        <!-- Main Layout -->
        <div class="dashboard-layout">
            <!-- Sidebar - SINKRON dengan dashboard.php (lengkap dengan Storyboard) -->
            <div class="sidebar">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="active">
                        <a href="kelola_pesanan.php">
                            <i class="fas fa-box"></i> Kelola Pesanan
                            <?php if($total_pending > 0): ?>
                                <span style="margin-left: auto; background: #ef4444; color: white; padding: 2px 8px; border-radius: 20px; font-size: 10px;"><?= $total_pending ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="kelola_paket.php">
                            <i class="fas fa-tags"></i> Paket Layanan
                        </a>
                    </li>
                </ul>
                
                <div class="menu-divider"></div>
                
                <ul>
                    <li>
                        <a href="storyboard.php">
                            <i class="fas fa-project-diagram"></i> Storyboard & Alur
                        </a>
                    </li>
                </ul>
            </div>

            <div class="main-content">
                <!-- Filter Section -->
                <div class="filter-section">
                    <div class="filter-title">
                        <i class="fas fa-filter" style="color: #7c3aed;"></i>
                        <span>Filter Status:</span>
                    </div>
                    <div class="filter-buttons">
                        <a href="?filter=semua" class="filter-btn <?= $filter == '' || $filter == 'semua' ? 'active' : '' ?>">Semua</a>
                        <a href="?filter=pending" class="filter-btn <?= $filter == 'pending' ? 'active' : '' ?>">Pending</a>
                        <a href="?filter=menunggu_pembayaran" class="filter-btn <?= $filter == 'menunggu_pembayaran' ? 'active' : '' ?>">Menunggu Bayar</a>
                        <a href="?filter=dibayar" class="filter-btn <?= $filter == 'dibayar' ? 'active' : '' ?>">Dibayar</a>
                        <a href="?filter=diproses" class="filter-btn <?= $filter == 'diproses' ? 'active' : '' ?>">Diproses</a>
                        <a href="?filter=selesai" class="filter-btn <?= $filter == 'selesai' ? 'active' : '' ?>">Selesai</a>
                        <a href="?filter=dibatalkan" class="filter-btn <?= $filter == 'dibatalkan' ? 'active' : '' ?>">Dibatalkan</a>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="card">
                    <h3>
                        <i class="fas fa-list"></i> 
                        Daftar Pesanan
                        <?php if($filter && $filter != 'semua'): ?>
                            <span style="font-size: 14px; color: #7c3aed;"> - Menampilkan: <?= ucfirst(str_replace('_', ' ', $filter)) ?></span>
                        <?php endif; ?>
                    </h3>
                    
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID & Tanggal</th>
                                    <th>Pelanggan</th>
                                    <th>Pesanan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Bukti</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td>
                                            <div class="order-id">#<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></div>
                                            <div class="order-date">
                                                <i class="far fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($row['tanggal_pesan'])) ?>
                                            </div>
                                            <div class="order-date">
                                                <i class="far fa-clock"></i> <?= date('H:i', strtotime($row['tanggal_pesan'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="customer-name">
                                                <i class="fas fa-user" style="font-size: 11px; color: #7c3aed;"></i> <?= htmlspecialchars($row['nama_lengkap']) ?>
                                            </div>
                                            <div class="customer-phone">
                                                <i class="fab fa-whatsapp"></i> <?= $row['no_telepon'] ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="package-name"><?= htmlspecialchars($row['nama_paket']) ?></div>
                                            <div class="package-weight">
                                                <i class="fas fa-weight-hanging"></i> <?= $row['berat_kg'] ?> Kg
                                            </div>
                                            <div class="package-price">
                                                Rp <?= number_format($row['total_harga'] / $row['berat_kg'], 0, ',', '.') ?> / Kg
                                            </div>
                                        </td>
                                        <td>
                                            <div class="package-price" style="font-size: 1rem;">
                                                Rp <?= number_format($row['total_harga'], 0, ',', '.') ?>
                                            </div>
                                            <div class="package-weight">
                                                <i class="fas fa-money-bill-wave"></i> <?= $row['metode_pembayaran'] ?? 'N/A' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-<?= $row['status'] ?>">
                                                <?php 
                                                    $status_label = [
                                                        'pending' => 'Pending',
                                                        'menunggu_pembayaran' => 'Menunggu Bayar',
                                                        'dibayar' => 'Dibayar',
                                                        'diproses' => 'Diproses',
                                                        'selesai' => 'Selesai',
                                                        'diambil' => 'Diambil',
                                                        'dibatalkan' => 'Dibatalkan'
                                                    ];
                                                    echo $status_label[$row['status']] ?? ucfirst($row['status']);
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($row['bukti_pembayaran']): ?>
                                                <a href="../uploads/bukti_pembayaran/<?= $row['bukti_pembayaran'] ?>" target="_blank" class="btn-view">
                                                    <i class="fas fa-image"></i> Lihat
                                                </a>
                                            <?php else: ?>
                                                <span style="font-size: 11px; color: #9ca3af;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                                                <input type="hidden" name="id_pesanan" value="<?= $row['id'] ?>">
                                                <select name="status" class="status-select">
                                                    <option value="pending" <?= $row['status']=='pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="menunggu_pembayaran" <?= $row['status']=='menunggu_pembayaran' ? 'selected' : '' ?>>Menunggu Bayar</option>
                                                    <option value="dibayar" <?= $row['status']=='dibayar' ? 'selected' : '' ?>>Dibayar</option>
                                                    <option value="diproses" <?= $row['status']=='diproses' ? 'selected' : '' ?>>Diproses</option>
                                                    <option value="selesai" <?= $row['status']=='selesai' ? 'selected' : '' ?>>Selesai</option>
                                                    <option value="diambil" <?= $row['status']=='diambil' ? 'selected' : '' ?>>Diambil</option>
                                                    <option value="dibatalkan" <?= $row['status']=='dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn-update">
                                                    <i class="fas fa-save"></i> Update
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <p>Tidak ada pesanan ditemukan.</p>
                                            <p style="font-size: 12px; margin-top: 8px;">Belum ada pelanggan yang melakukan pemesanan.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 3.3 Laundry Dashboard. All rights reserved.</p>
        </div>
    </div>
</body>
</html>