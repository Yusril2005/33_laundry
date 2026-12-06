<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php'; // PERBAIKI PATH INI

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$nama = $_SESSION['nama_lengkap'];

$query = "SELECT * FROM paket_layanan";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket Layanan - LaundryApp</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', system-ui, sans-serif;
        }
        body {
            background: #f0f2f5;
        }
        .navbar {
            background: white;
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo h2 { color: #1e2a5e; }
        .logo span { color: #f97316; }
        .logout-btn {
            background: #dc2626;
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            text-decoration: none;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px;
        }
        .card {
            background: white;
            border-radius: 24px;
            padding: 24px;
        }
        .card h2 {
            color: #1e2a5e;
            margin-bottom: 20px;
        }
        .btn-back {
            background: #6b7280;
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }
        .paket-grid {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }
        .paket-card {
            background: #f8fafc;
            padding: 24px;
            border-radius: 20px;
            flex: 1;
            min-width: 250px;
            text-align: center;
            transition: 0.3s;
        }
        .paket-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .paket-card h3 {
            color: #1e2a5e;
            font-size: 1.5rem;
        }
        .paket-card .harga {
            color: #f97316;
            font-size: 2rem;
            font-weight: bold;
            margin: 16px 0;
        }
        .paket-card .keterangan {
            color: #6b7280;
            margin-bottom: 20px;
        }
        .btn-pesan {
            background: #1e2a5e;
            color: white;
            padding: 10px 24px;
            border-radius: 30px;
            text-decoration: none;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2><i class="fas fa-tshirt"></i> Laundry<span>App</span></h2>
        </div>
        <div>
            <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($nama); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
            <h2><i class="fas fa-tag"></i> Paket Layanan Laundry</h2>
            <div class="paket-grid">
                <?php while ($paket = mysqli_fetch_assoc($result)): ?>
                    <div class="paket-card">
                        <h3><?php echo $paket['nama_paket']; ?></h3>
                        <div class="harga">Rp <?php echo number_format($paket['harga_per_kg'], 0, ',', '.'); ?><span style="font-size: 1rem;">/kg</span></div>
                        <div class="keterangan"><?php echo $paket['keterangan']; ?></div>
                        <a href="pesan.php?paket_id=<?php echo $paket['id']; ?>" class="btn-pesan"><i class="fas fa-shopping-cart"></i> Pesan Sekarang</a>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</body>
</html>