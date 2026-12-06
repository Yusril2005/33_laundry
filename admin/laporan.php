<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

// Proteksi Halaman
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// =============================================
// FITUR FILTER LAPORAN
// =============================================

// Ambil nilai filter dari $_GET
$bulan_pilihan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun_pilihan = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$jenis_laporan = isset($_GET['jenis']) ? $_GET['jenis'] : 'bulanan';

// Validasi bulan
if ($bulan_pilihan < 1 || $bulan_pilihan > 12) {
    $bulan_pilihan = (int)date('m');
}

// Daftar bulan
$daftar_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Daftar tahun (5 tahun terakhir hingga tahun depan)
$tahun_sekarang = (int)date('Y');
$daftar_tahun = [];
for ($i = $tahun_sekarang - 3; $i <= $tahun_sekarang + 1; $i++) {
    $daftar_tahun[] = $i;
}

// =============================================
// QUERY LAPORAN
// =============================================

// Query pendapatan berdasarkan filter
if ($jenis_laporan == 'tahunan') {
    $query_income = "SELECT 
                        MONTH(tanggal_pesan) as bulan,
                        SUM(total_harga) as total,
                        COUNT(*) as jumlah_pesanan
                     FROM riwayat_pesanan 
                     WHERE status IN ('dibayar', 'diproses', 'selesai', 'diambil')
                     AND YEAR(tanggal_pesan) = $tahun_pilihan
                     GROUP BY MONTH(tanggal_pesan)
                     ORDER BY bulan ASC";
} else {
    $query_income = "SELECT 
                        SUM(total_harga) as total,
                        COUNT(*) as jumlah_pesanan,
                        AVG(total_harga) as rata_rata
                     FROM riwayat_pesanan 
                     WHERE status IN ('dibayar', 'diproses', 'selesai', 'diambil')
                     AND MONTH(tanggal_pesan) = $bulan_pilihan 
                     AND YEAR(tanggal_pesan) = $tahun_pilihan";
}

$result_income = mysqli_query($conn, $query_income);

// Total pendapatan filter
$pendapatan_filter = 0;
$jumlah_pesanan_filter = 0;
$rata_rata_filter = 0;

if ($jenis_laporan == 'tahunan') {
    $data_bulanan = [];
    for ($i = 1; $i <= 12; $i++) {
        $data_bulanan[$i] = ['total' => 0, 'jumlah' => 0];
    }
    while ($row = mysqli_fetch_assoc($result_income)) {
        $data_bulanan[$row['bulan']]['total'] = $row['total'];
        $data_bulanan[$row['bulan']]['jumlah'] = $row['jumlah_pesanan'];
        $pendapatan_filter += $row['total'];
        $jumlah_pesanan_filter += $row['jumlah_pesanan'];
    }
    $rata_rata_filter = $jumlah_pesanan_filter > 0 ? round($pendapatan_filter / $jumlah_pesanan_filter) : 0;
} else {
    if ($row = mysqli_fetch_assoc($result_income)) {
        $pendapatan_filter = $row['total'] ?? 0;
        $jumlah_pesanan_filter = $row['jumlah_pesanan'] ?? 0;
        $rata_rata_filter = $row['rata_rata'] ?? 0;
    }
}

// Query perbandingan dengan periode sebelumnya
if ($jenis_laporan == 'tahunan') {
    $tahun_lalu = $tahun_pilihan - 1;
    $query_sebelumnya = "SELECT SUM(total_harga) as total 
                         FROM riwayat_pesanan 
                         WHERE status IN ('dibayar', 'diproses', 'selesai', 'diambil')
                         AND YEAR(tanggal_pesan) = $tahun_lalu";
    $result_sebelumnya = mysqli_query($conn, $query_sebelumnya);
    $pendapatan_sebelumnya = ($row = mysqli_fetch_assoc($result_sebelumnya)) ? ($row['total'] ?? 0) : 0;
    $label_periode = "Tahun " . $tahun_lalu;
} else {
    $bulan_lalu = $bulan_pilihan - 1;
    $tahun_bulan_lalu = $tahun_pilihan;
    if ($bulan_lalu < 1) {
        $bulan_lalu = 12;
        $tahun_bulan_lalu = $tahun_pilihan - 1;
    }
    $query_sebelumnya = "SELECT SUM(total_harga) as total 
                         FROM riwayat_pesanan 
                         WHERE status IN ('dibayar', 'diproses', 'selesai', 'diambil')
                         AND MONTH(tanggal_pesan) = $bulan_lalu 
                         AND YEAR(tanggal_pesan) = $tahun_bulan_lalu";
    $result_sebelumnya = mysqli_query($conn, $query_sebelumnya);
    $pendapatan_sebelumnya = ($row = mysqli_fetch_assoc($result_sebelumnya)) ? ($row['total'] ?? 0) : 0;
    $label_periode = $daftar_bulan[$bulan_lalu] . " " . $tahun_bulan_lalu;
}

// Hitung persentase perubahan
$persen_perubahan = 0;
if ($pendapatan_sebelumnya > 0) {
    $persen_perubahan = round((($pendapatan_filter - $pendapatan_sebelumnya) / $pendapatan_sebelumnya) * 100);
} elseif ($pendapatan_filter > 0) {
    $persen_perubahan = 100;
}

// Query statistik keseluruhan
$query_total = "SELECT 
                   SUM(total_harga) as total_pendapatan,
                   COUNT(*) as total_transaksi,
                   SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                   SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
                   SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                   SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) as dibatalkan
                FROM riwayat_pesanan";
$result_total = mysqli_query($conn, $query_total);
$total_data = mysqli_fetch_assoc($result_total);

// Query top paket
$query_top_paket = "SELECT pk.nama_paket, COUNT(*) as jumlah, SUM(r.total_harga) as total 
                    FROM riwayat_pesanan r 
                    JOIN paket_layanan pk ON r.id_paket = pk.id 
                    WHERE r.status IN ('dibayar', 'diproses', 'selesai', 'diambil')
                    GROUP BY r.id_paket 
                    ORDER BY jumlah DESC LIMIT 5";
$top_paket = mysqli_query($conn, $query_top_paket);

// Query 10 transaksi terbaru
$query_transaksi = "SELECT r.*, p.nama_lengkap, pk.nama_paket 
                    FROM riwayat_pesanan r 
                    JOIN pelanggan p ON r.id_pelanggan = p.id 
                    JOIN paket_layanan pk ON r.id_paket = pk.id 
                    ORDER BY r.tanggal_pesan DESC LIMIT 10";
$transaksi_terbaru = mysqli_query($conn, $query_transaksi);

// Query untuk chart
if ($jenis_laporan == 'tahunan') {
    $chart_data = [];
    for ($i = 1; $i <= 12; $i++) {
        $chart_data[] = $data_bulanan[$i]['total'];
    }
    $chart_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
} else {
    $chart_labels = [];
    $chart_data = [];
    for ($i = 1; $i <= date('t', mktime(0, 0, 0, $bulan_pilihan, 1, $tahun_pilihan)); $i++) {
        $chart_labels[] = $i;
        $chart_data[] = 0;
    }
    $query_chart = "SELECT DAY(tanggal_pesan) as tgl, SUM(total_harga) as total 
                    FROM riwayat_pesanan 
                    WHERE status IN ('dibayar', 'diproses', 'selesai', 'diambil')
                    AND MONTH(tanggal_pesan) = $bulan_pilihan 
                    AND YEAR(tanggal_pesan) = $tahun_pilihan
                    GROUP BY DAY(tanggal_pesan)";
    $result_chart = mysqli_query($conn, $query_chart);
    while ($row = mysqli_fetch_assoc($result_chart)) {
        $chart_data[$row['tgl'] - 1] = $row['total'];
    }
}

// Statistik untuk badge di sidebar
$total_pending = $total_data['pending'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - 3.3 Admin</title>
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
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 32px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }
        
        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 16px;
        }
        
        .filter-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #6d28d9;
            font-weight: 600;
        }
        
        .filter-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            padding: 6px 16px;
            border-radius: 40px;
            border: 1px solid #eef2ff;
        }
        
        .filter-group label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
        }
        
        .filter-select {
            padding: 8px 12px;
            border: none;
            background: transparent;
            font-weight: 500;
            color: #1f2937;
            cursor: pointer;
            outline: none;
        }
        
        .btn-filter {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            color: white;
            border: none;
            padding: 8px 24px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
        }
        
        .btn-print {
            background: #f3f4f6;
            color: #374151;
            border: none;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-print:hover {
            background: #e5e7eb;
        }
        
        .jenis-laporan {
            display: flex;
            gap: 8px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #eef2ff;
        }
        
        .jenis-btn {
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 500;
            text-decoration: none;
            transition: 0.3s;
            background: #f3f4f6;
            color: #374151;
        }
        
        .jenis-btn.active {
            background: #7c3aed;
            color: white;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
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
        }
        
        .stat-sub {
            font-size: 12px;
            color: #9ca3af;
            margin-top: 8px;
        }
        
        .trend-up {
            color: #10b981;
        }
        
        .trend-down {
            color: #ef4444;
        }
        
        /* Layout */
        .dashboard-layout {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }
        
        /* Sidebar */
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
            transition: 0.2s;
            font-weight: 500;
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
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card h3 i {
            color: #7c3aed;
        }
        
        /* Chart */
        .chart-container {
            max-height: 300px;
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
            font-weight: 600;
            color: #374151;
            font-size: 0.75rem;
            text-transform: uppercase;
        }
        
        tr:hover {
            background: #faf5ff;
        }
        
        /* Status Badge */
        .status-pending { background: #fef3c7; color: #d97706; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .status-dibayar { background: #dbeafe; color: #2563eb; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .status-diproses { background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .status-selesai { background: #dcfce7; color: #16a34a; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        .status-menunggu_pembayaran { background: #fed7aa; color: #c2410c; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; display: inline-block; }
        
        /* Top Paket */
        .paket-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eef2ff;
        }
        
        .paket-name {
            font-weight: 500;
            color: #1f2937;
        }
        
        .paket-stats {
            text-align: right;
        }
        
        .paket-jumlah {
            font-weight: 600;
            color: #7c3aed;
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
        
        @media (max-width: 768px) {
            .navbar { flex-direction: column; text-align: center; }
            .container { padding: 16px; }
            .sidebar { width: 100%; }
            .main-content { width: 100%; }
            .stats-grid { grid-template-columns: 1fr; }
            .filter-header { flex-direction: column; align-items: stretch; }
            .filter-controls { justify-content: center; }
        }
        
        @media print {
            .navbar, .sidebar, .filter-section, .btn-print, .footer { display: none; }
            .stat-card, .card { box-shadow: none; border: 1px solid #ddd; }
            body { background: white; }
            .container { padding: 0; }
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
            <h1><i class="fas fa-chart-line"></i> Laporan Keuangan</h1>
            <p>Analisis pendapatan, statistik pesanan, dan performa bisnis laundry Anda.</p>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-header">
                <div class="filter-label">
                    <i class="fas fa-filter"></i>
                    <span>Filter Laporan</span>
                </div>
                <div class="filter-controls">
                    <form method="GET" action="" style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <input type="hidden" name="jenis" value="<?= $jenis_laporan ?>">
                        <?php if ($jenis_laporan == 'bulanan'): ?>
                        <div class="filter-group">
                            <label><i class="fas fa-calendar-alt"></i> BULAN</label>
                            <select name="bulan" class="filter-select">
                                <?php foreach($daftar_bulan as $angka => $nama): ?>
                                    <option value="<?= $angka ?>" <?= $bulan_pilihan == $angka ? 'selected' : '' ?>><?= $nama ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="filter-group">
                            <label><i class="fas fa-calendar"></i> TAHUN</label>
                            <select name="tahun" class="filter-select">
                                <?php foreach($daftar_tahun as $tahun): ?>
                                    <option value="<?= $tahun ?>" <?= $tahun_pilihan == $tahun ? 'selected' : '' ?>><?= $tahun ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Tampilkan</button>
                    </form>
                    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Cetak</button>
                </div>
            </div>
            <div class="jenis-laporan">
                <a href="?jenis=bulanan&bulan=<?= $bulan_pilihan ?>&tahun=<?= $tahun_pilihan ?>" class="jenis-btn <?= $jenis_laporan == 'bulanan' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-week"></i> Laporan Bulanan
                </a>
                <a href="?jenis=tahunan&tahun=<?= $tahun_pilihan ?>" class="jenis-btn <?= $jenis_laporan == 'tahunan' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-alt"></i> Laporan Tahunan
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                </div>
                <div class="stat-title">Total Pendapatan</div>
                <div class="stat-value">Rp <?= number_format($pendapatan_filter, 0, ',', '.') ?></div>
                <div class="stat-sub">
                    <?php if ($persen_perubahan > 0): ?>
                        <span class="trend-up"><i class="fas fa-arrow-up"></i> +<?= $persen_perubahan ?>%</span> dari <?= $label_periode ?>
                    <?php elseif ($persen_perubahan < 0): ?>
                        <span class="trend-down"><i class="fas fa-arrow-down"></i> <?= $persen_perubahan ?>%</span> dari <?= $label_periode ?>
                    <?php else: ?>
                        <span><i class="fas fa-minus"></i> Stabil</span> dari <?= $label_periode ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                </div>
                <div class="stat-title">Jumlah Pesanan</div>
                <div class="stat-value"><?= number_format($jumlah_pesanan_filter) ?></div>
                <div class="stat-sub">Total transaksi selesai</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="stat-title">Rata-rata per Pesanan</div>
                <div class="stat-value">Rp <?= number_format($rata_rata_filter, 0, ',', '.') ?></div>
                <div class="stat-sub">Nilai transaksi rata-rata</div>
            </div>
        </div>

        <!-- Main Layout -->
        <div class="dashboard-layout">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="kelola_pesanan.php"><i class="fas fa-box"></i> Kelola Pesanan</a></li>
                    <li><a href="kelola_paket.php"><i class="fas fa-tags"></i> Paket Layanan</a></li>
                    <div class="menu-divider"></div>
                    <li class="active"><a href="laporan.php"><i class="fas fa-chart-bar"></i> Laporan Keuangan</a></li>
                    <li><a href="storyboard.php"><i class="fas fa-project-diagram"></i> Storyboard & Alur</a></li>
                </ul>
            </div>

            <div class="main-content">
                <!-- Chart -->
                <div class="card">
                    <h3><i class="fas fa-chart-line"></i> Grafik Pendapatan</h3>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Data Bulanan/Tahunan Details -->
                <?php if ($jenis_laporan == 'tahunan'): ?>
                <div class="card">
                    <h3><i class="fas fa-calendar-alt"></i> Pendapatan per Bulan - Tahun <?= $tahun_pilihan ?></h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr><th>Bulan</th><th>Pendapatan</th><th>Jumlah Pesanan</th><th>Rata-rata</th></tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                <tr>
                                    <td><?= $daftar_bulan[$i] ?></td>
                                    <td class="harga-text">Rp <?= number_format($data_bulanan[$i]['total'], 0, ',', '.') ?></td>
                                    <td><?= number_format($data_bulanan[$i]['jumlah']) ?> pesanan</td>
                                    <td>Rp <?= number_format($data_bulanan[$i]['jumlah'] > 0 ? $data_bulanan[$i]['total'] / $data_bulanan[$i]['jumlah'] : 0, 0, ',', '.') ?></td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Top Paket -->
                <div class="card">
                    <h3><i class="fas fa-trophy"></i> Paket Terlaris</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead><tr><th>Paket Layanan</th><th>Jumlah Terjual</th><th>Total Pendapatan</th></tr></thead>
                            <tbody>
                                <?php if (mysqli_num_rows($top_paket) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($top_paket)): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['nama_paket']) ?></strong></td>
                                        <td><?= number_format($row['jumlah']) ?> x pesanan</td>
                                        <td class="harga-text">Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="empty-state">Belum ada data paket</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Transaksi Terbaru -->
                <div class="card">
                    <h3><i class="fas fa-history"></i> Transaksi Terbaru</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr><th>ID</th><th>Pelanggan</th><th>Paket</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($transaksi_terbaru) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($transaksi_terbaru)): ?>
                                    <tr>
                                        <td>#<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                        <td><?= htmlspecialchars($row['nama_paket']) ?></td>
                                        <td class="harga-text">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                        <td><span class="status-<?= $row['status'] ?>"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($row['tanggal_pesan'])) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="empty-state">Belum ada transaksi</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 3.3 Laundry Dashboard - Laporan Keuangan</p>
        </div>
    </div>

    <script>
        // Revenue Chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?= json_encode($chart_data) ?>,
                    borderColor: '#7c3aed',
                    backgroundColor: 'rgba(124, 58, 237, 0.1)',
                    borderWidth: 2,
                    tension: 0.3,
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
                    legend: { position: 'top', labels: { font: { size: 11 } } }
                },
                scales: {
                    y: {
                        ticks: { callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); }, font: { size: 10 } },
                        grid: { color: '#f0f0f0' }
                    },
                    x: { ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    </script>
</body>
</html>