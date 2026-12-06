<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'];

// Proses jika ada aksi batalkan pesanan
if (isset($_GET['batalkan']) && isset($_GET['id'])) {
    $batalkan_id = intval($_GET['id']);
    
    $check_query = "SELECT status FROM riwayat_pesanan WHERE id = $batalkan_id AND id_pelanggan = $user_id";
    $check_result = mysqli_query($conn, $check_query);
    $check_row = mysqli_fetch_assoc($check_result);
    
    if ($check_row && ($check_row['status'] == 'pending' || $check_row['status'] == 'menunggu_pembayaran')) {
        $update_query = "UPDATE riwayat_pesanan SET status = 'dibatalkan' WHERE id = $batalkan_id";
        if (mysqli_query($conn, $update_query)) {
            $message = '<div class="alert-success"><i class="fas fa-check-circle"></i> Pesanan berhasil dibatalkan!</div>';
        } else {
            $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Gagal membatalkan pesanan!</div>';
        }
    } else {
        $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Pesanan tidak dapat dibatalkan!</div>';
    }
}

// Ambil semua riwayat pesanan
$query = "SELECT r.*, p.nama_paket, p.harga_per_kg 
          FROM riwayat_pesanan r 
          JOIN paket_layanan p ON r.id_paket = p.id 
          WHERE r.id_pelanggan = $user_id 
          ORDER BY r.tanggal_pesan DESC";
$result = mysqli_query($conn, $query);

// Hitung statistik
$total_pesanan = mysqli_num_rows($result);
$total_selesai = 0;
$total_dibatalkan = 0;
$total_pending = 0;

while($row = mysqli_fetch_assoc($result)) {
    if($row['status'] == 'selesai') $total_selesai++;
    if($row['status'] == 'dibatalkan') $total_dibatalkan++;
    if($row['status'] == 'pending') $total_pending++;
}
// Reset pointer
mysqli_data_seek($result, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - LaundryApp</title>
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
            border-bottom: 1px solid #eef2ff;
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
            padding: 8px 20px;
            border-radius: 30px;
            text-decoration: none;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
        }

        /* Back Button */
        .btn-back {
            background: white;
            color: #1e2a5e;
            padding: 10px 24px;
            border-radius: 40px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            transition: 0.2s;
            border: 1px solid #eef2ff;
            font-weight: 500;
        }

        .btn-back:hover {
            background: #f8fafc;
            transform: translateX(-3px);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            border: 1px solid #eef2ff;
            transition: 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 12px;
        }

        .stat-icon.primary { background: #eef2ff; color: #1e2a5e; }
        .stat-icon.success { background: #dcfce7; color: #16a34a; }
        .stat-icon.warning { background: #fef3c7; color: #d97706; }
        .stat-icon.danger { background: #fee2e2; color: #dc2626; }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e2a5e;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.85rem;
            margin-top: 4px;
        }

        /* Main Card */
        .card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }

        .card-header {
            padding: 24px 32px;
            background: linear-gradient(135deg, #1e2a5e, #2d3a6e);
            color: white;
        }

        .card-header h2 {
            font-size: 1.5rem;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header p {
            opacity: 0.9;
            font-size: 0.85rem;
        }

        .card-body {
            padding: 24px 32px;
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
            border-radius: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            color: #1e2a5e;
            border-bottom: 2px solid #eef2ff;
            font-size: 0.85rem;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #eef2ff;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        tr {
            transition: 0.2s;
        }

        tr:hover {
            background: #f8fafc;
        }

        /* Status Badge */
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending { background: #fef3c7; color: #d97706; }
        .status-menunggu_pembayaran { background: #fed7aa; color: #c2410c; }
        .status-dibayar { background: #dbeafe; color: #2563eb; }
        .status-diproses { background: #e0e7ff; color: #4f46e5; }
        .status-selesai { background: #dcfce7; color: #16a34a; }
        .status-dibatalkan { background: #fee2e2; color: #dc2626; }

        /* Buttons */
        .btn-detail {
            background: #1e2a5e;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
            font-weight: 500;
        }

        .btn-detail:hover {
            background: #0f1a42;
            transform: translateY(-2px);
        }

        .btn-bayar {
            background: #10b981;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
            font-weight: 500;
        }

        .btn-bayar:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-batal {
            background: #ef4444;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
            font-weight: 500;
        }

        .btn-batal:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Order ID & Price */
        .order-id {
            font-weight: 700;
            color: #1e2a5e;
            font-family: monospace;
            font-size: 0.9rem;
        }

        .price {
            font-weight: 700;
            color: #f97316;
            font-size: 0.95rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 64px;
            color: #cbd5e1;
            margin-bottom: 16px;
        }

        .empty-state p {
            color: #6b7280;
            margin-bottom: 20px;
        }

        /* Alerts */
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            padding: 14px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease-out;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            padding: 14px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease-out;
        }

        /* Animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stats-grid {
            animation: fadeInUp 0.4s ease-out;
        }

        .card {
            animation: fadeInUp 0.4s ease-out 0.1s both;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
                padding: 16px;
            }

            .container {
                padding: 16px;
            }

            .card-header {
                padding: 20px;
            }

            .card-header h2 {
                font-size: 1.2rem;
            }

            .card-body {
                padding: 16px;
            }

            th, td {
                padding: 12px 8px;
                font-size: 0.8rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .stats-grid {
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-value {
                font-size: 1.4rem;
            }
        }

        /* Print */
        @media print {
            .navbar, .btn-back, .action-buttons, .logout-btn, .stats-grid {
                display: none;
            }
            body {
                background: white;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            .card-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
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
            <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($nama); ?></span>
            <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="container">
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>

        <?php if (isset($message)) echo $message; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-value"><?php echo $total_pesanan; ?></div>
                <div class="stat-label">Total Pesanan</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value"><?php echo $total_selesai; ?></div>
                <div class="stat-label">Pesanan Selesai</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?php echo $total_pending; ?></div>
                <div class="stat-label">Sedang Diproses</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-value"><?php echo $total_dibatalkan; ?></div>
                <div class="stat-label">Dibatalkan</div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-history"></i> 
                    Riwayat Pesanan
                </h2>
                <p>Daftar lengkap semua pesanan laundry Anda</p>
            </div>
            <div class="card-body">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Paket</th>
                                <th>Berat</th>
                                <th>Tanggal Pesan</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="order-id">#<?php echo str_pad($row['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_paket']); ?></td>
                                        <td><?php echo $row['berat_kg']; ?> kg</td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_pesan'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <i class="fas <?php 
                                                    echo $row['status'] == 'pending' ? 'fa-clock' : 
                                                        ($row['status'] == 'menunggu_pembayaran' ? 'fa-hourglass-half' :
                                                        ($row['status'] == 'dibayar' ? 'fa-check-circle' :
                                                        ($row['status'] == 'diproses' ? 'fa-spinner fa-pulse' :
                                                        ($row['status'] == 'selesai' ? 'fa-check-double' : 'fa-times-circle')))); 
                                                ?>"></i>
                                                <?php 
                                                    $status_label = [
                                                        'pending' => 'Pending',
                                                        'menunggu_pembayaran' => 'Menunggu Pembayaran',
                                                        'dibayar' => 'Dibayar',
                                                        'diproses' => 'Diproses',
                                                        'selesai' => 'Selesai',
                                                        'dibatalkan' => 'Dibatalkan'
                                                    ];
                                                    echo isset($status_label[$row['status']]) ? $status_label[$row['status']] : ucfirst($row['status']);
                                                ?>
                                            </span>
                                        </td>
                                        <td class="price">Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="detail_pesanan.php?id=<?php echo $row['id']; ?>" class="btn-detail">
                                                    <i class="fas fa-eye"></i> Detail
                                                </a>
                                                <?php if ($row['status'] == 'menunggu_pembayaran'): ?>
                                                    <a href="pembayaran.php?id=<?php echo $row['id']; ?>" class="btn-bayar">
                                                        <i class="fas fa-credit-card"></i> Bayar
                                                    </a>
                                                    <a href="?batalkan=1&id=<?php echo $row['id']; ?>" class="btn-batal" onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                                        <i class="fas fa-times"></i> Batal
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($row['status'] == 'pending'): ?>
                                                    <a href="?batalkan=1&id=<?php echo $row['id']; ?>" class="btn-batal" onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                                        <i class="fas fa-times"></i> Batal
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <p>Belum ada riwayat pesanan</p>
                                            <a href="pesan_laundry.php" class="btn-detail" style="display: inline-flex;">
                                                <i class="fas fa-shopping-cart"></i> Pesan Sekarang
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>