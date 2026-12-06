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
$selected_paket_id = isset($_GET['paket_id']) ? intval($_GET['paket_id']) : 0;

// Ambil paket layanan untuk dropdown
$query_paket = "SELECT * FROM paket_layanan";
$result_paket = mysqli_query($conn, $query_paket);

// Ambil promo aktif
$query_promo = "SELECT * FROM promo WHERE status = 'aktif' LIMIT 1";
$result_promo = mysqli_query($conn, $query_promo);
$promo = mysqli_fetch_assoc($result_promo);

// Proses pesan laundry
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pesan_laundry'])) {
    $id_paket = intval($_POST['id_paket']);
    $berat_kg = floatval($_POST['berat_kg']);
    
    // Validasi berat minimal
    if ($berat_kg < 1) {
        $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Minimal berat 1 kg!</div>';
    } else {
        // Ambil harga paket
        $query_harga = "SELECT harga_per_kg, nama_paket FROM paket_layanan WHERE id = $id_paket";
        $result_harga = mysqli_query($conn, $query_harga);
        
        if (mysqli_num_rows($result_harga) > 0) {
            $paket = mysqli_fetch_assoc($result_harga);
            $total_harga = $berat_kg * $paket['harga_per_kg'];
            
            // Insert ke database
            $query_insert = "INSERT INTO riwayat_pesanan (id_pelanggan, id_paket, berat_kg, total_harga, status, tanggal_pesan) 
                             VALUES ($user_id, $id_paket, $berat_kg, $total_harga, 'menunggu_pembayaran', NOW())";
            
            if (mysqli_query($conn, $query_insert)) {
                $pesanan_id = mysqli_insert_id($conn);
                $message = '<div class="alert-success"><i class="fas fa-check-circle"></i> Pesanan berhasil dibuat! Silakan lanjutkan ke pembayaran.</div>';
                
                // Redirect ke halaman pembayaran
                echo "<script>setTimeout(function() { window.location.href = 'pembayaran.php?id=$pesanan_id'; }, 1500);</script>";
            } else {
                $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Gagal memesan: ' . mysqli_error($conn) . '</div>';
            }
        } else {
            $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Paket tidak ditemukan!</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Laundry - LaundryApp</title>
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
        .order-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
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

        /* Form */
        .form-group {
            margin-bottom: 28px;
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
        .form-group input {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            font-size: 1rem;
            transition: 0.2s;
            background: white;
            font-family: 'Poppins', system-ui, sans-serif;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #1e2a5e;
            box-shadow: 0 0 0 3px rgba(30,42,94,0.1);
        }

        /* Info Box */
        .info-box {
            background: #f8fafc;
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 28px;
            border: 1px solid #eef2ff;
        }

        .info-box h4 {
            color: #1e2a5e;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box ul {
            list-style: none;
        }

        .info-box li {
            padding: 6px 0;
            color: #4b5563;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
        }

        .info-box li i {
            color: #10b981;
            font-size: 0.7rem;
        }

        /* Promo Box */
        .promo-box {
            background: linear-gradient(135deg, #f59e0b, #f97316);
            color: white;
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .promo-box .promo-icon {
            font-size: 28px;
        }

        .promo-box .promo-text h4 {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .promo-box .promo-text p {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        .promo-badge {
            background: rgba(255,255,255,0.2);
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Total Harga */
        .total-box {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            padding: 24px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 28px;
            border: 1px solid #eef2ff;
        }

        .total-box p {
            color: #6b7280;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }

        .total-box .total-amount {
            font-size: 2rem;
            font-weight: 700;
            color: #f97316;
        }

        .total-box .total-amount small {
            font-size: 0.9rem;
            font-weight: normal;
        }

        /* Button */
        .btn-submit {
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

        .btn-submit:hover {
            background: #0f1a42;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30,42,94,0.3);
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

        .order-card {
            animation: fadeInUp 0.5s ease-out;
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

            .total-box .total-amount {
                font-size: 1.5rem;
            }

            .promo-box {
                flex-direction: column;
                text-align: center;
            }
        }

        /* Print */
        @media print {
            .navbar, .btn-back, .logout-btn, .promo-box {
                display: none;
            }
            body {
                background: white;
            }
            .order-card {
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
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>

        <div class="order-card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-shopping-cart"></i> 
                    Form Pemesanan Laundry
                </h2>
                <p>Isi form di bawah untuk memesan layanan laundry</p>
            </div>

            <div class="card-body">
                <?php echo $message; ?>

                <!-- Promo Box -->
                <?php if ($promo): ?>
                <div class="promo-box">
                    <div class="promo-icon">
                        <i class="fas fa-gift"></i>
                    </div>
                    <div class="promo-text">
                        <h4>Promo Spesial!</h4>
                        <p><?php echo htmlspecialchars($promo['deskripsi']); ?></p>
                    </div>
                    <div class="promo-badge">
                        <i class="fas fa-tags"></i> 
                    </div>
                </div>
                <?php endif; ?>

                <!-- Info Box -->
                <div class="info-box">
                    <h4>
                        <i class="fas fa-info-circle" style="color: #667eea;"></i>
                        Informasi Pemesanan
                    </h4>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Minimal pemesanan 1 kg</li>
                        <li><i class="fas fa-check-circle"></i> Bebas pilih paket sesuai kebutuhan</li>
                        <li><i class="fas fa-check-circle"></i> Lakukan pembayaran setelah pesanan dibuat</li>
                    </ul>
                </div>

                <form method="POST" action="" id="formPesan">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-box"></i> 
                            Pilih Paket Laundry
                        </label>
                        <select name="id_paket" id="id_paket" required>
                            <option value="">-- Pilih Paket --</option>
                            <?php 
                            mysqli_data_seek($result_paket, 0);
                            while ($paket = mysqli_fetch_assoc($result_paket)): 
                                $selected = ($selected_paket_id == $paket['id']) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $paket['id']; ?>" data-harga="<?php echo $paket['harga_per_kg']; ?>" <?php echo $selected; ?>>
                                    <?php echo $paket['nama_paket']; ?> - Rp <?php echo number_format($paket['harga_per_kg'], 0, ',', '.'); ?>/kg
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-weight-hanging"></i> 
                            Berat Laundry (kg)
                        </label>
                        <input type="number" name="berat_kg" id="berat_kg" step="0.5" min="1" placeholder="Masukkan berat laundry (kg)" required>
                    </div>
                    
                    <div class="total-box">
                        <p>Total yang harus dibayar</p>
                        <div class="total-amount">
                            Rp <span id="total_harga_display">0</span>
                        </div>
                        <small style="color: #6b7280;">*Belum termasuk biaya pengiriman</small>
                    </div>
                    
                    <button type="submit" name="pesan_laundry" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Buat Pesanan & Lanjut Pembayaran
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const selectPaket = document.getElementById('id_paket');
        const beratInput = document.getElementById('berat_kg');
        const totalDisplay = document.getElementById('total_harga_display');
        
        function hitungTotal() {
            const selectedOption = selectPaket.options[selectPaket.selectedIndex];
            const hargaPerKg = selectedOption.getAttribute('data-harga');
            const berat = parseFloat(beratInput.value);
            
            if (hargaPerKg && berat && berat > 0) {
                const total = hargaPerKg * berat;
                totalDisplay.innerHTML = total.toLocaleString('id-ID');
            } else {
                totalDisplay.innerHTML = '0';
            }
        }
        
        selectPaket.addEventListener('change', hitungTotal);
        beratInput.addEventListener('input', hitungTotal);
    </script>
</body>
</html>