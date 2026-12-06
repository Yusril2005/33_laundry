<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'];

// Ambil riwayat terbaru (3 data)
$query_riwayat = "SELECT r.*, p.nama_paket 
                   FROM riwayat_pesanan r 
                   JOIN paket_layanan p ON r.id_paket = p.id 
                   WHERE r.id_pelanggan = $user_id 
                   ORDER BY r.tanggal_pesan DESC LIMIT 3";
$result_riwayat = mysqli_query($conn, $query_riwayat);

// Ambil promo
$query_promo = "SELECT * FROM promo WHERE status = 'aktif' LIMIT 1";
$result_promo = mysqli_query($conn, $query_promo);
$promo = mysqli_fetch_assoc($result_promo);

// Ambil paket layanan untuk ditampilkan
$query_paket = "SELECT * FROM paket_layanan LIMIT 3";
$result_paket = mysqli_query($conn, $query_paket);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LaundryApp</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', system-ui, sans-serif;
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
        }
        
        .logo h2 {
            color: #1e2a5e;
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
            max-width: 1300px;
            margin: 0 auto;
            padding: 24px;
        }
        
        /* Welcome Card */
        .welcome-card {
            background: linear-gradient(135deg, #1e2a5e, #2d3a6e);
            color: white;
            padding: 32px;
            border-radius: 20px;
            margin-bottom: 24px;
        }
        
        .welcome-card h1 {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }
        
        /* Promo Card */
        .promo-card {
            background: linear-gradient(135deg, #f59e0b, #f97316);
            color: white;
            padding: 24px 32px;
            border-radius: 20px;
            margin-bottom: 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .promo-card h3 {
            font-size: 1.4rem;
            margin: 8px 0;
        }
        
        .promo-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: bold;
        }
        
        /* Dashboard Layout */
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
            margin: 8px 0;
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
            background: #1e2a5e;
        }
        
        .sidebar li.active a {
            color: white;
        }
        
        .sidebar li:not(.active):hover {
            background: #f0f2f5;
        }
        
        .sidebar hr {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #eef2ff;
        }
        
        /* Main Content */
        .main-content {
            flex: 3;
            min-width: 300px;
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }
        
        .card h3 {
            color: #1e2a5e;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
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
            color: #1e2a5e;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        /* Status Badge */
        .status-pending {
            background: #fef3c7;
            color: #d97706;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-menunggu_pembayaran {
            background: #fed7aa;
            color: #c2410c;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-dibayar {
            background: #dbeafe;
            color: #2563eb;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-diproses {
            background: #e0e7ff;
            color: #4f46e5;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-selesai {
            background: #dcfce7;
            color: #16a34a;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-dibatalkan {
            background: #fee2e2;
            color: #dc2626;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        /* Buttons */
        .btn-pesan {
            background: #1e2a5e;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 40px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            justify-content: center;
        }
        
        .btn-pesan:hover {
            background: #0f1a42;
        }
        
        .btn-detail {
            background: #6b7280;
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
            margin-top: 16px;
        }
        
        .btn-detail:hover {
            background: #4b5563;
        }
        
        /* Paket Grid */
        .paket-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }
        
        .paket-item {
            background: #f8fafc;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            transition: 0.2s;
            border: 1px solid #eef2ff;
        }
        
        .paket-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border-color: #1e2a5e;
        }
        
        .paket-item h4 {
            color: #1e2a5e;
            margin-bottom: 8px;
            font-size: 1.1rem;
        }
        
        .paket-item .harga {
            color: #f97316;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .paket-item .btn-pilih {
            background: #1e2a5e;
            color: white;
            padding: 8px 16px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 0.8rem;
            display: inline-block;
            margin-top: 12px;
            transition: 0.2s;
        }
        
        .paket-item .btn-pilih:hover {
            background: #0f1a42;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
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
            
            .promo-card {
                flex-direction: column;
                text-align: center;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .main-content {
                width: 100%;
            }
            
            th, td {
                padding: 8px;
                font-size: 0.85rem;
            }
        }
        
        /* Print */
        @media print {
            body {
                background: white;
            }
            .navbar, .sidebar, .logout-btn, .btn-pesan, .promo-card {
                display: none;
            }
            .card {
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2><i class="fas fa-tshirt"></i> Laundry<span>App</span></h2>
        </div>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> Halo, <?php echo htmlspecialchars($nama); ?></span>
            <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="container">
        <div class="welcome-card">
            <h1><i class="fas fa-chalkboard-user"></i> Dashboard Pelanggan</h1>
            <p>Selamat datang kembali! Cek promo dan riwayat pesanan anda.</p>
        </div>

        <div class="promo-card">
            <div>
                <i class="fas fa-gift" style="font-size: 32px;"></i>
                <h3>Promo Bulan Ini!</h3>
                <p><?php echo $promo ? $promo['deskripsi'] : 'Diskon 10% untuk paket Reguler & Express'; ?></p>
            </div>
            <div class="promo-badge">
                <i class="fas fa-tags"></i> Hemat Sekarang
            </div>
        </div>

        <div class="dashboard-layout">
            <div class="sidebar">
                <ul>
                    <li class="active">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Beranda
                        </a>
                    </li>
                    <li>
                        <a href="riwayat.php">
                            <i class="fas fa-history"></i> Riwayat Pesanan
                        </a>
                    </li>
                    <li>
                        <a href="paket.php">
                            <i class="fas fa-box"></i> Paket Layanan
                        </a>
                    </li>
                    <li>
                        <a href="akunku.php">
                            <i class="fas fa-user-cog"></i> Akunku
                        </a>
                    </li>
                </ul>
                <hr>
                <a href="pesan.php" class="btn-pesan" style="display: flex;">
                    <i class="fas fa-shopping-cart"></i> Pesan Laundry
                </a>
            </div>

            <div class="main-content">
                <div class="card">
                    <h3>
                        <i class="fas fa-history"></i> 
                        Riwayat Pesanan Terbaru
                    </h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID Pesanan</th>
                                    <th>Paket</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_riwayat) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($result_riwayat)): ?>
                                        <tr>
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['nama_paket']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pesan'])); ?></td>
                                            <td>
                                                <span class="status-<?php echo $row['status']; ?>">
                                                    <?php 
                                                        $status_label = [
                                                            'pending' => 'Pending',
                                                            'menunggu_pembayaran' => 'Menunggu Bayar',
                                                            'dibayar' => 'Dibayar',
                                                            'diproses' => 'Diproses',
                                                            'selesai' => 'Selesai',
                                                            'dibatalkan' => 'Dibatalkan'
                                                        ];
                                                        echo isset($status_label[$row['status']]) ? $status_label[$row['status']] : ucfirst($row['status']);
                                                    ?>
                                                </span>
                                            </td>
                                            <td>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-state">
                                            <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px; display: block;"></i>
                                            Belum ada pesanan
                                            <br>
                                            <a href="pesan.php" class="btn-pesan" style="margin-top: 16px; display: inline-flex;">
                                                <i class="fas fa-shopping-cart"></i> Pesan Sekarang
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (mysqli_num_rows($result_riwayat) > 0): ?>
                        <a href="riwayat.php" class="btn-detail">
                            Lihat Semua Riwayat <i class="fas fa-arrow-right"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>
                        <i class="fas fa-box"></i> 
                        Paket Layanan Populer
                    </h3>
                    <div class="paket-grid">
                        <?php if ($result_paket && mysqli_num_rows($result_paket) > 0): ?>
                            <?php while ($paket = mysqli_fetch_assoc($result_paket)): ?>
                                <div class="paket-item">
                                    <i class="fas fa-tshirt" style="font-size: 28px; color: #1e2a5e;"></i>
                                    <h4><?php echo htmlspecialchars($paket['nama_paket']); ?></h4>
                                    <p><?php echo $paket['deskripsi'] ?? 'Laundry berkualitas'; ?></p>
                                    <div class="harga">
                                        Rp <?php echo number_format($paket['harga_per_kg'], 0, ',', '.'); ?>
                                    </div>
                                    <small>/kg</small>
                                    <br>
                                    <a href="pesan.php?paket_id=<?php echo $paket['id']; ?>" class="btn-pilih">
                                        <i class="fas fa-shopping-cart"></i> Pilih
                                    </a>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state" style="grid-column: 1/-1;">
                                Belum ada paket tersedia
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <h3>
                        <i class="fas fa-headset"></i> 
                        Butuh Bantuan?
                    </h3>
                    <div style="display: flex; gap: 16px; flex-wrap: wrap; justify-content: space-between; align-items: center;">
                        <div>
                            <p style="color: #6b7280; margin-bottom: 8px;">
                                <i class="fas fa-phone-alt"></i> Hubungi customer service kami
                            </p>
                            <p>
                                <strong>WhatsApp:</strong> <a href="https://wa.me/6281234567890" style="color: #25d366;">+62 812-3456-7890</a>
                            </p>
                            <p>
                                <strong>Email:</strong> <a href="mailto:cs@laundryapp.com" style="color: #1e2a5e;">cs@laundryapp.com</a>
                            </p>
                        </div>
                        <a href="https://wa.me/6281234567890" target="_blank" class="btn-pesan" style="background: #25d366; display: inline-flex;">
                            <i class="fab fa-whatsapp"></i> Chat Admin
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>