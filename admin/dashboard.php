<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php'; 

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Query Statistik Lengkap
$total_pelanggan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pelanggan"))['total'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status IN ('pending', 'menunggu_pembayaran')"))['total'];
$total_income = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_harga) as total FROM riwayat_pesanan WHERE status IN ('dibayar', 'diproses', 'selesai', 'diambil')"))['total'] ?? 0;

// Statistik tambahan
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan"))['total'];
$total_completed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status IN ('selesai', 'diambil')"))['total'];
$total_diproses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'diproses'"))['total'];
$total_dibayar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'dibayar'"))['total'];

// Persentase completion
$completion_rate = $total_orders > 0 ? round(($total_completed / $total_orders) * 100) : 0;

// Pendapatan hari ini
$today_income = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_harga) as total FROM riwayat_pesanan WHERE DATE(tanggal_pesan) = CURDATE() AND status IN ('dibayar', 'diproses', 'selesai', 'diambil')"))['total'] ?? 0;

// Query 5 Pesanan Terbaru
$query_recent = "SELECT r.*, p.nama_lengkap, p.email, pk.nama_paket 
                 FROM riwayat_pesanan r 
                 JOIN pelanggan p ON r.id_pelanggan = p.id 
                 JOIN paket_layanan pk ON r.id_paket = pk.id 
                 ORDER BY r.tanggal_pesan DESC LIMIT 5";
$recent_orders = mysqli_query($conn, $query_recent);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - 3.3 Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        /* Stat Card */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: #c4b5fd;
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .stat-icon {
            width: 54px;
            height: 54px;
            background: #f3e8ff;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-icon i {
            font-size: 28px;
            color: #7c3aed;
        }
        
        .stat-trend {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
        }
        
        .trend-up {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .stat-title {
            color: #6b7280;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
        }
        
        .stat-sub {
            font-size: 12px;
            color: #9ca3af;
        }
        
        .progress-bar {
            margin-top: 12px;
            height: 6px;
            background: #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #8b5cf6, #7c3aed);
            border-radius: 10px;
            transition: width 1s ease;
        }
        
        /* Dashboard Layout */
        .dashboard-layout {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }
        
        /* Sidebar - UPDATED dengan menu lengkap */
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
        
        /* Charts Container */
        .charts-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
            margin-bottom: 24px;
        }
        
        .chart-box {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }
        
        .chart-box h4 {
            color: #1f2937;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 600;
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
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eef2ff;
        }
        
        th {
            background: #f8fafc;
            color: #374151;
            font-weight: 600;
            font-size: 0.85rem;
        }
        
        tr:hover {
            background: #faf5ff;
        }
        
        /* Status Badge */
        .status-pending {
            background: #fef3c7;
            color: #d97706;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-menunggu_pembayaran {
            background: #fed7aa;
            color: #c2410c;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-dibayar {
            background: #dbeafe;
            color: #2563eb;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-diproses {
            background: #e0e7ff;
            color: #4f46e5;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-selesai {
            background: #dcfce7;
            color: #16a34a;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-diambil {
            background: #d1fae5;
            color: #059669;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-dibatalkan {
            background: #fee2e2;
            color: #dc2626;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Buttons */
        .btn-view {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
            font-size: 0.85rem;
        }
        
        .btn-view:hover {
            background: #6d28d9;
        }
        
        /* Avatar */
        .avatar {
            width: 36px;
            height: 36px;
            background: #f3e8ff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7c3aed;
            font-weight: bold;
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
            
            .charts-row {
                grid-template-columns: 1fr;
            }
            
            th, td {
                padding: 8px;
                font-size: 0.8rem;
            }
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
        }
        
        /* Customer cell */
        .customer-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .customer-info {
            display: flex;
            flex-direction: column;
        }
        
        .customer-name {
            font-weight: 500;
            color: #1f2937;
        }
        
        .customer-email {
            font-size: 11px;
            color: #9ca3af;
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
            <h1><i class="fas fa-chalkboard-user"></i> Dashboard Admin</h1>
            <p>Selamat datang kembali! Kelola pesanan, pantau performa bisnis, dan lihat dokumentasi alur aplikasi.</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <!-- Total Pendapatan -->
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <span class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> +12%</span>
                </div>
                <div class="stat-title">Total Pendapatan</div>
                <div class="stat-value">Rp <?= number_format($total_income, 0, ',', '.') ?></div>
                <div class="stat-sub"><i class="fas fa-calendar"></i> Rp <?= number_format($today_income, 0, ',', '.') ?> hari ini</div>
            </div>

            <!-- Total Pelanggan -->
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> +8%</span>
                </div>
                <div class="stat-title">Total Pelanggan</div>
                <div class="stat-value"><?= number_format($total_pelanggan) ?></div>
                <div class="stat-sub"><i class="fas fa-user-plus"></i> Pelanggan terdaftar</div>
            </div>

            <!-- Total Pesanan -->
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <span class="stat-trend trend-up"><i class="fas fa-chart-line"></i> Aktif</span>
                </div>
                <div class="stat-title">Total Pesanan</div>
                <div class="stat-value"><?= number_format($total_orders) ?></div>
                <div class="stat-sub">
                    <i class="fas fa-clock"></i> Pending: <?= $total_pending ?> | 
                    <i class="fas fa-cogs"></i> Proses: <?= $total_diproses ?>
                </div>
            </div>

            <!-- Completion Rate -->
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <span class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> +5%</span>
                </div>
                <div class="stat-title">Completion Rate</div>
                <div class="stat-value"><?= $completion_rate ?>%</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $completion_rate ?>%"></div>
                </div>
                <div class="stat-sub mt-2"><i class="fas fa-check-circle"></i> <?= $total_completed ?> pesanan selesai</div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <div class="chart-box">
                <h4><i class="fas fa-chart-line" style="color: #7c3aed;"></i> Pendapatan 7 Hari Terakhir</h4>
                <canvas id="revenueChart" height="200"></canvas>
            </div>
            <div class="chart-box">
                <h4><i class="fas fa-chart-pie" style="color: #7c3aed;"></i> Distribusi Status Pesanan</h4>
                <canvas id="ordersChart" height="200"></canvas>
            </div>
        </div>

        <!-- Main Content dengan Sidebar -->
        <div class="dashboard-layout">
            <!-- Sidebar - MENU LENGKAP (Sinkron dengan storyboard) -->
            <div class="sidebar">
                <ul>
                    <li class="active">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li>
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
                        <a href="laporan.php">
                            <i class="fas fa-chart-bar"></i> Laporan Keuangan
                        </a>
                    </li>
                    <li>
                        <a href="storyboard.php">
                            <i class="fas fa-project-diagram"></i> Storyboard & Alur
                        </a>
                    </li>
                </ul>
            </div>

            <div class="main-content">
                <!-- Recent Orders Card -->
                <div class="card">
                    <h3>
                        <i class="fas fa-history"></i> 
                        Pesanan Terbaru
                    </h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Paket</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($recent_orders)): ?>
                                        <tr>
                                            <td>#<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                            <td>
                                                <div class="customer-cell">
                                                    <div class="avatar">
                                                        <?= strtoupper(substr($row['nama_lengkap'], 0, 1)) ?>
                                                    </div>
                                                    <div class="customer-info">
                                                        <span class="customer-name"><?= htmlspecialchars($row['nama_lengkap']) ?></span>
                                                        <span class="customer-email"><?= htmlspecialchars($row['email']) ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($row['nama_paket']) ?></td>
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
                                            <td class="stat-value" style="font-size: 14px;">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-state">
                                            <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px; display: block;"></i>
                                            Belum ada pesanan
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                        <div style="margin-top: 20px; text-align: right;">
                            <a href="kelola_pesanan.php" class="btn-view">
                                Lihat Semua Pesanan <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions Card -->
                <div class="card">
                    <h3>
                        <i class="fas fa-bolt"></i> 
                        Aksi Cepat
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                        <a href="kelola_pesanan.php?status=pending" style="background: #fef3c7; padding: 16px; border-radius: 16px; text-decoration: none; text-align: center;">
                            <i class="fas fa-clock" style="font-size: 24px; color: #d97706;"></i>
                            <div style="font-weight: 600; color: #92400e; margin-top: 8px;">Pending Orders</div>
                            <div style="font-size: 20px; font-weight: bold; color: #d97706;"><?= $total_pending ?></div>
                        </a>
                        <a href="kelola_pesanan.php?status=diproses" style="background: #e0e7ff; padding: 16px; border-radius: 16px; text-decoration: none; text-align: center;">
                            <i class="fas fa-cogs" style="font-size: 24px; color: #4f46e5;"></i>
                            <div style="font-weight: 600; color: #3730a3; margin-top: 8px;">Diproses</div>
                            <div style="font-size: 20px; font-weight: bold; color: #4f46e5;"><?= $total_diproses ?></div>
                        </a>
                        <a href="kelola_pesanan.php?status=dibayar" style="background: #dbeafe; padding: 16px; border-radius: 16px; text-decoration: none; text-align: center;">
                            <i class="fas fa-check-circle" style="font-size: 24px; color: #2563eb;"></i>
                            <div style="font-weight: 600; color: #1e40af; margin-top: 8px;">Dibayar</div>
                            <div style="font-size: 20px; font-weight: bold; color: #2563eb;"><?= $total_dibayar ?></div>
                        </a>
                        <a href="storyboard.php" style="background: #f3e8ff; padding: 16px; border-radius: 16px; text-decoration: none; text-align: center;">
                            <i class="fas fa-project-diagram" style="font-size: 24px; color: #7c3aed;"></i>
                            <div style="font-weight: 600; color: #5b21b6; margin-top: 8px;">Lihat Storyboard</div>
                            <div style="font-size: 12px; color: #7c3aed;">Dokumentasi Alur</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 3.3 Laundry Dashboard. All rights reserved.</p>
        </div>
    </div>

    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: [2500000, 3200000, 2800000, 4100000, 3800000, 5200000, 4800000],
                    borderColor: '#7c3aed',
                    backgroundColor: 'rgba(124, 58, 237, 0.1)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#7c3aed',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            boxWidth: 12,
                            font: { size: 11 }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            },
                            font: { size: 10 }
                        },
                        grid: { color: '#f0f0f0' }
                    },
                    x: {
                        ticks: { font: { size: 10 } },
                        grid: { display: false }
                    }
                }
            }
        });
        
        // Orders Distribution Chart
        const ordersCtx = document.getElementById('ordersChart').getContext('2d');
        new Chart(ordersCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Diproses', 'Dibayar', 'Selesai'],
                datasets: [{
                    data: [<?= $total_pending ?>, <?= $total_diproses ?>, <?= $total_dibayar ?>, <?= $total_completed ?>],
                    backgroundColor: ['#f59e0b', '#8b5cf6', '#3b82f6', '#10b981'],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            font: { size: 10 },
                            padding: 12
                        }
                    }
                },
                cutout: '55%'
            }
        });
    </script>
</body>
</html>