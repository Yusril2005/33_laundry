<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'];
$message = '';

// Ambil ID pesanan dari URL
$pesanan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data pesanan
$query_pesanan = "SELECT r.*, p.nama_paket, p.harga_per_kg 
                  FROM riwayat_pesanan r 
                  JOIN paket_layanan p ON r.id_paket = p.id 
                  WHERE r.id = $pesanan_id AND r.id_pelanggan = $user_id";
$result_pesanan = mysqli_query($conn, $query_pesanan);
$pesanan = mysqli_fetch_assoc($result_pesanan);

if (!$pesanan) {
    header("Location: dashboard.php");
    exit();
}

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_pembayaran'])) {
    $metode_pembayaran = mysqli_real_escape_string($conn, $_POST['metode_pembayaran']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);

    // Handle file upload
    $target_dir = "../uploads/bukti_pembayaran/";

    // Buat direktori jika belum ada
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = time() . '_' . basename($_FILES["bukti_pembayaran"]["name"]);
    $target_file = $target_dir . $file_name;
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Validasi file
    $check = getimagesize($_FILES["bukti_pembayaran"]["tmp_name"]);
    if ($check === false) {
        $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> File bukan gambar!</div>';
        $uploadOk = 0;
    }

    // Cek ukuran file (max 2MB)
    if ($_FILES["bukti_pembayaran"]["size"] > 2000000) {
        $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Ukuran file terlalu besar (maks 2MB)!</div>';
        $uploadOk = 0;
    }

    // Izinkan format tertentu
    if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
        $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Hanya file JPG, JPEG, PNG & GIF yang diperbolehkan!</div>';
        $uploadOk = 0;
    }

    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["bukti_pembayaran"]["tmp_name"], $target_file)) {
            // Update database
            $query_update = "UPDATE riwayat_pesanan 
                            SET bukti_pembayaran = '$file_name', 
                                metode_pembayaran = '$metode_pembayaran',
                                catatan_pembayaran = '$catatan',
                                tanggal_bayar = NOW(),
                                status = 'dibayar'
                            WHERE id = $pesanan_id";

            if (mysqli_query($conn, $query_update)) {
                $message = '<div class="alert-success"><i class="fas fa-check-circle"></i> Bukti pembayaran berhasil diupload! Pesanan akan segera diproses.</div>';

                // Redirect setelah 2 detik
                echo "<script>setTimeout(function() { window.location.href = 'riwayat.php'; }, 2000);</script>";
            } else {
                $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Gagal menyimpan data: ' . mysqli_error($conn) . '</div>';
            }
        } else {
            $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Gagal mengupload file!</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Laundry - LaundryApp</title>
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
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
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
            max-width: 1000px;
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

        /* Main Card */
        .payment-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            border: 1px solid #eef2ff;
            animation: fadeInUp 0.5s ease-out;
        }

        /* Header */
        .card-header {
            background: linear-gradient(135deg, #1e2a5e, #2d3a6e);
            color: white;
            padding: 32px;
        }

        .card-header h2 {
            font-size: 1.5rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header p {
            opacity: 0.9;
            font-size: 0.85rem;
        }

        /* Content */
        .card-body {
            padding: 32px;
        }

        /* Info Pesanan */
        .order-info {
            background: #f8fafc;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 28px;
            border: 1px solid #eef2ff;
        }

        .order-info h3 {
            color: #1e2a5e;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.1rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .info-item.full-width {
            grid-column: span 2;
        }

        .info-label {
            font-weight: 600;
            color: #6b7280;
        }

        .info-value {
            color: #1e2a5e;
            font-weight: 500;
        }

        .total-amount {
            font-size: 1.2rem;
            color: #f97316;
            font-weight: bold;
        }

        /* Bank Info */
        .bank-info {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 24px;
            border-radius: 20px;
            margin-bottom: 28px;
        }

        .bank-info h3 {
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
        }

        .bank-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin: 16px 0;
        }

        .bank-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 12px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }

        .bank-item strong {
            display: block;
            margin-bottom: 4px;
        }

        .bank-item small {
            opacity: 0.9;
            font-size: 0.7rem;
        }

        .qris-info {
            background: rgba(255, 255, 255, 0.15);
            padding: 12px;
            border-radius: 12px;
            margin-top: 12px;
            text-align: center;
        }

        /* Form */
        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #1e2a5e;
        }

        .form-group label i {
            width: 20px;
            color: #667eea;
        }

        .form-group select,
        .form-group textarea,
        .form-group input[type="file"] {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            font-size: 1rem;
            transition: 0.2s;
            font-family: 'Poppins', system-ui, sans-serif;
        }

        .form-group select:focus,
        .form-group textarea:focus,
        .form-group input[type="file"]:focus {
            outline: none;
            border-color: #1e2a5e;
            box-shadow: 0 0 0 3px rgba(30, 42, 94, 0.1);
        }

        .form-group small {
            display: block;
            margin-top: 6px;
            color: #6b7280;
            font-size: 0.7rem;
        }

        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-upload input[type="file"] {
            padding: 12px;
            cursor: pointer;
        }

        /* Button */
        .btn-upload {
            background: #1e2a5e;
            color: white;
            border: none;
            padding: 16px 28px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: 0.3s;
        }

        .btn-upload:hover {
            background: #0f1a42;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 42, 94, 0.3);
        }

        /* Alert Messages */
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
                padding: 24px;
            }

            .card-header h2 {
                font-size: 1.2rem;
            }

            .card-body {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .info-item.full-width {
                grid-column: span 1;
            }

            .bank-list {
                grid-template-columns: 1fr;
            }
        }

        /* Print */
        @media print {

            .navbar,
            .btn-back,
            .logout-btn,
            .bank-info,
            .btn-upload {
                display: none;
            }

            body {
                background: white;
            }

            .payment-card {
                box-shadow: none;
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
        <a href="riwayat.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Riwayat Pesanan
        </a>

        <div class="payment-card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-credit-card"></i>
                    Pembayaran Laundry
                </h2>
                <p>Lengkapi data pembayaran untuk menyelesaikan pesanan</p>
            </div>

            <div class="card-body">
                <?php echo $message; ?>

                <!-- Detail Pesanan -->
                <div class="order-info">
                    <h3>
                        <i class="fas fa-receipt"></i>
                        Detail Pesanan #<?php echo str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT); ?>
                    </h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Paket Laundry</span>
                            <span class="info-value"><?php echo htmlspecialchars($pesanan['nama_paket']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Berat</span>
                            <span class="info-value"><?php echo $pesanan['berat_kg']; ?> kg</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Harga per Kg</span>
                            <span class="info-value">Rp <?php echo number_format($pesanan['harga_per_kg'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tanggal Pesan</span>
                            <span class="info-value"><?php echo date('d F Y', strtotime($pesanan['tanggal_pesan'])); ?></span>
                        </div>
                        <div class="info-item full-width">
                            <span class="info-label">Total yang harus dibayar</span>
                            <span class="info-value total-amount">Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Informasi Bank -->
                <div class="bank-info">
                    <h3>
                        <i class="fas fa-university"></i>
                        Informasi Pembayaran
                    </h3>
                    <p>Silakan transfer ke rekening berikut sesuai total yang harus dibayar:</p>
                    <div class="bank-list">
                        <div class="bank-item">
                            <strong>🏦 Bank BRI</strong>
                            No. Rekening: - <br>
                            a.n. LaundryApp Official
                        </div>
                        <div class="bank-item">
                            <strong>🏦 Bank Mandiri</strong>
                            No. Rekening: - <br>
                            a.n. LaundryApp Official
                        </div>
                    </div>
                    <div class="qris-info">
                        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap; justify-content: center;">
                            <div style="text-align: center;">
                                <i class="fas fa-qrcode" style="font-size: 48px; margin-bottom: 8px; display: block;"></i>
                                <strong>QRIS</strong>
                            </div>
                            <div style="text-align: center;">
                                <img src="../uploads/qris/qris_code.png"
                                    alt="QRIS Code"
                                    style="width: 150px; height: 150px; border-radius: 16px; background: white; padding: 10px;">
                                <br>
                                <small>Scan QR Code di atas</small>
                            </div>
                            <p style="margin-top: 16px; font-size: 0.8rem; opacity: 0.9;">
                                <i class="fas fa-info-circle"></i>
                                Setelah transfer, upload bukti pembayaran di bawah ini.
                            </p>
                        </div>

                        <!-- Form Upload -->
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-money-bill-wave"></i>
                                    Metode Pembayaran
                                </label>
                                <select name="metode_pembayaran" required>
                                    <option value="">Pilih metode pembayaran</option>
                                    <option value="transfer">🏦 Transfer Bank</option>
                                    <option value="qris">📱 QRIS</option>
                                    <option value="cash">💵 Cash (Bayar di Tempat)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>
                                    <i class="fas fa-image"></i>
                                    Upload Bukti Pembayaran
                                </label>
                                <div class="file-upload">
                                    <input type="file" name="bukti_pembayaran" accept="image/*" required>
                                </div>
                                <small>
                                    <i class="fas fa-info-circle"></i>
                                    Format: JPG, JPEG, PNG, GIF (Maksimal 2MB)
                                </small>
                            </div>

                            <div class="form-group">
                                <label>
                                    <i class="fas fa-pen"></i>
                                    Catatan (Opsional)
                                </label>
                                <textarea name="catatan" rows="3" placeholder="Contoh: Nama pengirim, nomor referensi transfer, dll."></textarea>
                            </div>

                            <button type="submit" name="upload_pembayaran" class="btn-upload">
                                <i class="fas fa-upload"></i> Upload Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                </div>
            </div>
</body>

</html>