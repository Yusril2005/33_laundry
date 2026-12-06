<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'];

// Ambil ID pesanan dari URL
$pesanan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($pesanan_id == 0) {
    header("Location: riwayat.php");
    exit();
}

// Ambil detail pesanan
$query = "SELECT r.*, p.nama_paket, p.harga_per_kg 
          FROM riwayat_pesanan r 
          JOIN paket_layanan p ON r.id_paket = p.id 
          WHERE r.id = $pesanan_id AND r.id_pelanggan = $user_id";
$result = mysqli_query($conn, $query);
$pesanan = mysqli_fetch_assoc($result);

if (!$pesanan) {
    header("Location: riwayat.php");
    exit();
}

// Proses jika ada aksi batalkan pesanan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['batalkan_pesanan'])) {
    if ($pesanan['status'] == 'pending' || $pesanan['status'] == 'menunggu_pembayaran') {
        $update_query = "UPDATE riwayat_pesanan SET status = 'dibatalkan' WHERE id = $pesanan_id";
        if (mysqli_query($conn, $update_query)) {
            $success_msg = "Pesanan berhasil dibatalkan!";
            // Refresh data
            $result = mysqli_query($conn, $query);
            $pesanan = mysqli_fetch_assoc($result);
        } else {
            $error_msg = "Gagal membatalkan pesanan!";
        }
    } else {
        $error_msg = "Pesanan tidak dapat dibatalkan!";
    }
}

// Fungsi untuk mendapatkan icon status
function getStatusIcon($status) {
    switch($status) {
        case 'pending': return 'fa-clock';
        case 'menunggu_pembayaran': return 'fa-hourglass-half';
        case 'dibayar': return 'fa-check-circle';
        case 'diproses': return 'fa-spinner fa-pulse';
        case 'selesai': return 'fa-check-double';
        case 'dibatalkan': return 'fa-times-circle';
        default: return 'fa-question-circle';
    }
}

// Fungsi untuk mendapatkan label status
function getStatusLabel($status) {
    $labels = [
        'pending' => 'Pending',
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'dibayar' => 'Dibayar',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];
    return isset($labels[$status]) ? $labels[$status] : ucfirst($status);
}

// Fungsi untuk mendapatkan label metode pembayaran
function getMetodeLabel($metode) {
    $labels = [
        'transfer' => 'Transfer Bank',
        'cash' => 'Cash (Bayar di Tempat)',
        'qris' => 'QRIS'
    ];
    return isset($labels[$metode]) ? $labels[$metode] : ucfirst($metode);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?php echo $pesanan['id']; ?> - LaundryApp</title>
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px;
        }

        /* Navbar */
        .navbar {
            background: white;
            padding: 16px 32px;
            border-radius: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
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
        }

        .logout-btn:hover {
            background: #b91c1c;
        }

        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: white;
            color: #1e2a5e;
            padding: 10px 24px;
            border-radius: 40px;
            text-decoration: none;
            margin-bottom: 24px;
            font-weight: 500;
            transition: 0.2s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }

        .back-btn:hover {
            background: #f8fafc;
        }

        /* Main Card */
        .detail-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
            margin-bottom: 24px;
        }

        /* Header */
        .detail-header {
            background: linear-gradient(135deg, #1e2a5e, #2d3a6e);
            color: white;
            padding: 32px;
        }

        .order-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.8rem;
            margin-bottom: 16px;
        }

        .order-id {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .order-id h1 {
            font-size: 1.8rem;
            margin-top: 8px;
        }

        .status-large {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 600;
            margin-top: 20px;
            font-size: 0.9rem;
        }

        /* Status Colors */
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-menunggu_pembayaran { background: #fed7aa; color: #c2410c; }
        .status-dibayar { background: #dbeafe; color: #2563eb; }
        .status-diproses { background: #e0e7ff; color: #4f46e5; }
        .status-selesai { background: #dcfce7; color: #16a34a; }
        .status-dibatalkan { background: #fee2e2; color: #dc2626; }

        /* Content */
        .detail-content {
            padding: 32px;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .info-section {
            background: #f8fafc;
            border-radius: 16px;
            padding: 24px;
            border: 1px solid #eef2ff;
        }

        .info-section h3 {
            color: #1e2a5e;
            margin-bottom: 20px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 2px solid #eef2ff;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eef2ff;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #6b7280;
        }

        .info-value {
            color: #1f2937;
            font-weight: 500;
        }

        .price-total {
            font-size: 1.3rem;
            color: #f97316;
            font-weight: bold;
        }

        /* Bukti Pembayaran */
        .bukti-section {
            background: #f8fafc;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 32px;
            border: 1px solid #eef2ff;
        }

        .bukti-section h3 {
            color: #1e2a5e;
            margin-bottom: 20px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bukti-wrapper {
            text-align: center;
        }

        .bukti-image {
            max-width: 100%;
            max-height: 400px;
            border-radius: 12px;
            margin-top: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: 0.2s;
        }

        .bukti-image:hover {
            transform: scale(1.01);
        }

        /* Timeline */
        .timeline-section {
            background: #f8fafc;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 32px;
            border: 1px solid #eef2ff;
        }

        .timeline-section h3 {
            color: #1e2a5e;
            margin-bottom: 24px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 32px;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-icon {
            position: absolute;
            left: -30px;
            top: 0;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: white;
            border: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
            transition: 0.2s;
        }

        .timeline-icon.active {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }

        .timeline-icon i {
            font-size: 0.8rem;
        }

        .timeline-content {
            padding-left: 20px;
        }

        .timeline-title {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .timeline-date {
            font-size: 0.8rem;
            color: #6b7280;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid #eef2ff;
        }

        .btn-primary {
            background: #10b981;
            color: white;
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #059669;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        /* Alert Messages */
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Modal Image */
        .modal-image {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
            cursor: pointer;
        }

        .modal-image-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 8px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 16px;
            }

            .navbar {
                flex-direction: column;
                text-align: center;
                padding: 16px;
            }

            .detail-header {
                padding: 24px 20px;
            }

            .order-id h1 {
                font-size: 1.4rem;
            }

            .detail-content {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-primary, .btn-danger, .btn-secondary {
                justify-content: center;
            }

            .timeline {
                padding-left: 20px;
            }

            .timeline-icon {
                width: 28px;
                height: 28px;
                left: -25px;
            }

            .timeline-content {
                padding-left: 15px;
            }
        }

        /* Print Style */
        @media print {
            .navbar, .back-btn, .action-buttons, .logout-btn, .modal-image {
                display: none;
            }

            body {
                background: white;
                padding: 0;
            }

            .detail-card {
                box-shadow: none;
                margin: 0;
            }

            .detail-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .info-section, .bukti-section, .timeline-section {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navbar -->
        <div class="navbar">
            <div class="logo">
                <h2><i class="fas fa-tshirt"></i> Laundry<span>App</span></h2>
            </div>
            <div class="user-info">
                <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($nama); ?></span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <!-- Back Button -->
        <a href="riwayat.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Kembali ke Riwayat Pesanan
        </a>

        <!-- Alert Messages -->
        <?php if (isset($success_msg)): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle" style="font-size: 1.2rem;"></i>
                <span><?php echo $success_msg; ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($error_msg)): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle" style="font-size: 1.2rem;"></i>
                <span><?php echo $error_msg; ?></span>
            </div>
        <?php endif; ?>

        <!-- Detail Card -->
        <div class="detail-card">
            <!-- Header -->
            <div class="detail-header">
                <div class="order-badge">
                    <i class="fas fa-receipt"></i> INVOICE
                </div>
                <div class="order-id">
                    ORDER #<?php echo str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT); ?>
                    <h1>Detail Pesanan Laundry</h1>
                </div>
                <div class="status-large status-<?php echo $pesanan['status']; ?>">
                    <i class="fas <?php echo getStatusIcon($pesanan['status']); ?>"></i>
                    <?php echo getStatusLabel($pesanan['status']); ?>
                </div>
            </div>

            <!-- Content -->
            <div class="detail-content">
                <!-- Info Grid -->
                <div class="info-grid">
                    <!-- Informasi Pesanan -->
                    <div class="info-section">
                        <h3><i class="fas fa-box"></i> Informasi Pesanan</h3>
                        <div class="info-row">
                            <span class="info-label">ID Pesanan</span>
                            <span class="info-value">#<?php echo $pesanan['id']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Paket Laundry</span>
                            <span class="info-value"><?php echo htmlspecialchars($pesanan['nama_paket']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Harga per Kg</span>
                            <span class="info-value">Rp <?php echo number_format($pesanan['harga_per_kg'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Berat</span>
                            <span class="info-value"><?php echo $pesanan['berat_kg']; ?> kg</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Tanggal Pesan</span>
                            <span class="info-value"><?php echo date('d F Y H:i', strtotime($pesanan['tanggal_pesan'])); ?></span>
                        </div>
                    </div>

                    <!-- Informasi Pembayaran -->
                    <div class="info-section">
                        <h3><i class="fas fa-credit-card"></i> Informasi Pembayaran</h3>
                        <div class="info-row">
                            <span class="info-label">Total Harga</span>
                            <span class="info-value price-total">Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?></span>
                        </div>
                        <?php if ($pesanan['metode_pembayaran']): ?>
                        <div class="info-row">
                            <span class="info-label">Metode Pembayaran</span>
                            <span class="info-value">
                                <i class="fas <?php 
                                    echo $pesanan['metode_pembayaran'] == 'transfer' ? 'fa-university' : 
                                        ($pesanan['metode_pembayaran'] == 'qris' ? 'fa-qrcode' : 'fa-money-bill'); 
                                ?>"></i>
                                <?php echo getMetodeLabel($pesanan['metode_pembayaran']); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        <?php if ($pesanan['tanggal_bayar']): ?>
                        <div class="info-row">
                            <span class="info-label">Tanggal Bayar</span>
                            <span class="info-value"><?php echo date('d F Y H:i', strtotime($pesanan['tanggal_bayar'])); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($pesanan['catatan_pembayaran']): ?>
                        <div class="info-row">
                            <span class="info-label">Catatan</span>
                            <span class="info-value"><?php echo nl2br(htmlspecialchars($pesanan['catatan_pembayaran'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Bukti Pembayaran -->
                <?php if ($pesanan['bukti_pembayaran']): ?>
                <div class="bukti-section">
                    <h3><i class="fas fa-image"></i> Bukti Pembayaran</h3>
                    <div class="bukti-wrapper">
                        <img src="../uploads/bukti_pembayaran/<?php echo $pesanan['bukti_pembayaran']; ?>" 
                             alt="Bukti Pembayaran" 
                             class="bukti-image" 
                             onclick="openImageModal(this.src)">
                        <div style="margin-top: 16px;">
                            <a href="../uploads/bukti_pembayaran/<?php echo $pesanan['bukti_pembayaran']; ?>" 
                               download 
                               class="btn-secondary" 
                               style="display: inline-flex; align-items: center; gap: 8px;">
                                <i class="fas fa-download"></i> Download Bukti Pembayaran
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Timeline Status -->
                <div class="timeline-section">
                    <h3><i class="fas fa-chart-line"></i> Timeline Pesanan</h3>
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-icon <?php echo $pesanan['tanggal_pesan'] ? 'active' : ''; ?>">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Pesanan Dibuat</div>
                                <div class="timeline-date"><?php echo date('d F Y H:i', strtotime($pesanan['tanggal_pesan'])); ?></div>
                            </div>
                        </div>
                        
                        <div class="timeline-item">
                            <div class="timeline-icon <?php echo in_array($pesanan['status'], ['dibayar', 'diproses', 'selesai']) ? 'active' : ''; ?>">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Pembayaran Dikonfirmasi</div>
                                <div class="timeline-date">
                                    <?php echo $pesanan['tanggal_bayar'] ? date('d F Y H:i', strtotime($pesanan['tanggal_bayar'])) : 'Menunggu konfirmasi pembayaran'; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="timeline-item">
                            <div class="timeline-icon <?php echo in_array($pesanan['status'], ['diproses', 'selesai']) ? 'active' : ''; ?>">
                                <i class="fas fa-tshirt"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Sedang Diproses</div>
                                <div class="timeline-date">
                                    <?php 
                                        if ($pesanan['status'] == 'diproses') echo 'Sedang diproses oleh tim laundry';
                                        elseif ($pesanan['status'] == 'selesai') echo 'Proses laundry selesai';
                                        else echo 'Menunggu konfirmasi pembayaran';
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="timeline-item">
                            <div class="timeline-icon <?php echo $pesanan['status'] == 'selesai' ? 'active' : ''; ?>">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-title">Pesanan Selesai</div>
                                <div class="timeline-date">
                                    <?php echo $pesanan['status'] == 'selesai' ? 'Pesanan selesai dan siap diambil' : 'Belum selesai'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if ($pesanan['status'] == 'menunggu_pembayaran'): ?>
                        <a href="pembayaran.php?id=<?php echo $pesanan['id']; ?>" class="btn-primary">
                            <i class="fas fa-credit-card"></i> Lanjutkan Pembayaran
                        </a>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                            <button type="submit" name="batalkan_pesanan" class="btn-danger">
                                <i class="fas fa-times-circle"></i> Batalkan Pesanan
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if ($pesanan['status'] == 'pending'): ?>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                            <button type="submit" name="batalkan_pesanan" class="btn-danger">
                                <i class="fas fa-times-circle"></i> Batalkan Pesanan
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <button onclick="window.print()" class="btn-secondary">
                        <i class="fas fa-print"></i> Cetak Detail Pesanan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk preview gambar -->
    <div id="imageModal" class="modal-image" onclick="closeImageModal()">
        <img class="modal-image-content" id="modalImage">
    </div>

    <script>
        function openImageModal(src) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.style.display = "block";
            modalImg.src = src;
            document.body.style.overflow = "hidden";
        }

        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.style.display = "none";
            document.body.style.overflow = "auto";
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === "Escape") {
                closeImageModal();
            }
        });
    </script>
</body>
</html>