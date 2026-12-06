<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

// Proteksi Halaman: Hanya admin yang sudah login bisa masuk
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$success = "";
$error = "";

// 1. Proses Tambah Paket Baru
if (isset($_POST['tambah_paket'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_paket']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga_per_kg']);
    $ket = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    if (!empty($nama) && !empty($harga)) {
        $query = "INSERT INTO paket_layanan (nama_paket, harga_per_kg, keterangan) VALUES ('$nama', '$harga', '$ket')";
        if (mysqli_query($conn, $query)) {
            $success = "Paket baru berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan paket!";
        }
    } else {
        $error = "Nama paket dan harga harus diisi!";
    }
}

// 2. Proses Edit Paket
if (isset($_POST['edit_paket'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id_paket']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_paket']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga_per_kg']);
    $ket = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    $query = "UPDATE paket_layanan SET nama_paket='$nama', harga_per_kg='$harga', keterangan='$ket' WHERE id='$id'";
    if (mysqli_query($conn, $query)) {
        $success = "Paket berhasil diperbarui!";
    } else {
        $error = "Gagal memperbarui paket!";
    }
}

// 3. Proses Hapus Paket
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    if (mysqli_query($conn, "DELETE FROM paket_layanan WHERE id = $id_hapus")) {
        header("Location: kelola_paket.php?pesan=terhapus");
        exit();
    }
}

// Ambil semua data paket untuk ditampilkan di tabel
$result = mysqli_query($conn, "SELECT * FROM paket_layanan ORDER BY id DESC");

// Statistik untuk total pending (untuk badge di sidebar)
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status IN ('pending', 'menunggu_pembayaran')"))['total'] ?? 0;

// Untuk edit, ambil data paket yang akan diedit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $edit_query = mysqli_query($conn, "SELECT * FROM paket_layanan WHERE id = $id_edit");
    $edit_data = mysqli_fetch_assoc($edit_query);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Paket - 3.3 Admin</title>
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
        
        /* Header Section */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .header-section h2 {
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .btn-tambah {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
            font-size: 0.9rem;
        }
        
        .btn-tambah:hover {
            background: #6d28d9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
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
        .stats-mini {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .stat-mini-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
            transition: all 0.3s ease;
        }
        
        .stat-mini-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            border-color: #c4b5fd;
        }
        
        .stat-mini-icon {
            width: 52px;
            height: 52px;
            background: #f3e8ff;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-mini-icon i {
            font-size: 24px;
            color: #7c3aed;
        }
        
        .stat-mini-info h4 {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
            margin-bottom: 4px;
        }
        
        .stat-mini-info .number {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
        }
        
        /* Layout */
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
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr:hover {
            background: #faf5ff;
        }
        
        /* Package Card Style for Mobile */
        .package-card-mobile {
            display: none;
        }
        
        /* Buttons */
        .btn-edit {
            background: none;
            border: none;
            color: #7c3aed;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: 0.2s;
            margin: 0 4px;
        }
        
        .btn-edit:hover {
            background: #f3e8ff;
            color: #6d28d9;
        }
        
        .btn-delete {
            background: none;
            border: none;
            color: #ef4444;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: 0.2s;
            margin: 0 4px;
        }
        
        .btn-delete:hover {
            background: #fee2e2;
            color: #dc2626;
        }
        
        /* Modal */
        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .modal.show {
            opacity: 1;
            visibility: visible;
        }
        
        .modal-content {
            background: white;
            border-radius: 24px;
            max-width: 500px;
            width: 100%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        
        .modal.show .modal-content {
            transform: scale(1);
        }
        
        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid #eef2ff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #9ca3af;
            transition: 0.2s;
        }
        
        .modal-close:hover {
            color: #ef4444;
        }
        
        .modal-body {
            padding: 24px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.2s;
            outline: none;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }
        
        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #eef2ff;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        
        .btn-cancel {
            background: #f3f4f6;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            color: #374151;
        }
        
        .btn-cancel:hover {
            background: #e5e7eb;
        }
        
        .btn-submit {
            background: #7c3aed;
            border: none;
            padding: 10px 24px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            color: white;
        }
        
        .btn-submit:hover {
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
        
        /* Harga styling */
        .harga-text {
            font-weight: 700;
            color: #7c3aed;
            font-size: 1rem;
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
            
            .table-wrapper {
                display: none;
            }
            
            .package-card-mobile {
                display: block;
            }
            
            .package-card-mobile .package-item {
                background: #f8fafc;
                border-radius: 16px;
                padding: 16px;
                margin-bottom: 12px;
                border: 1px solid #eef2ff;
            }
            
            .package-card-mobile .package-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 12px;
            }
            
            .package-card-mobile .package-name {
                font-weight: 700;
                font-size: 1rem;
                color: #1f2937;
            }
            
            .package-card-mobile .package-actions {
                display: flex;
                gap: 8px;
            }
            
            .package-card-mobile .package-price {
                color: #7c3aed;
                font-weight: 700;
                font-size: 1.1rem;
                margin-bottom: 8px;
            }
            
            .package-card-mobile .package-desc {
                font-size: 0.8rem;
                color: #6b7280;
            }
        }
        
        @media (min-width: 769px) {
            .package-card-mobile {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar - Sama dengan Dashboard -->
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
            <h1><i class="fas fa-tags"></i> Kelola Paket Layanan</h1>
            <p>Atur dan kelola paket laundry yang tersedia untuk pelanggan.</p>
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
        
        <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'terhapus'): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle" style="font-size: 20px;"></i>
                <span>Paket berhasil dihapus!</span>
            </div>
        <?php endif; ?>

        <!-- Mini Stats -->
        <?php 
            $total_paket = mysqli_num_rows($result);
            $termahal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(harga_per_kg) as max FROM paket_layanan"))['max'] ?? 0;
            $termurah = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MIN(harga_per_kg) as min FROM paket_layanan"))['min'] ?? 0;
            // Reset result
            mysqli_data_seek($result, 0);
        ?>
        <div class="stats-mini">
            <div class="stat-mini-card">
                <div class="stat-mini-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-mini-info">
                    <h4>Total Paket</h4>
                    <div class="number"><?= $total_paket ?> Paket</div>
                </div>
            </div>
            <div class="stat-mini-card">
                <div class="stat-mini-icon">
                    <i class="fas fa-arrow-up"></i>
                </div>
                <div class="stat-mini-info">
                    <h4>Harga Tertinggi</h4>
                    <div class="number">Rp <?= number_format($termahal, 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="stat-mini-card">
                <div class="stat-mini-icon">
                    <i class="fas fa-arrow-down"></i>
                </div>
                <div class="stat-mini-info">
                    <h4>Harga Terendah</h4>
                    <div class="number">Rp <?= number_format($termurah, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <!-- Main Layout -->
        <div class="dashboard-layout">
            <!-- Sidebar - SINKRON dengan dashboard.php -->
            <div class="sidebar">
                <ul>
                    <li>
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
                    <li class="active">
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
                <!-- Header dengan tombol tambah -->
                <div class="header-section">
                    <h2><i class="fas fa-list" style="color: #7c3aed;"></i> Daftar Paket Laundry</h2>
                    <button onclick="openModalTambah()" class="btn-tambah">
                        <i class="fas fa-plus"></i> Tambah Paket Baru
                    </button>
                </div>

                <!-- Table View (Desktop) -->
                <div class="card">
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Paket</th>
                                    <th>Harga / Kg</th>
                                    <th>Keterangan</th>
                                    <th style="text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($total_paket > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php mysqli_data_seek($result, 0); ?>
                                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td style="width: 60px;"><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($row['nama_paket']) ?></strong>
                                        </td>
                                        <td>
                                            <span class="harga-text">Rp <?= number_format($row['harga_per_kg'], 0, ',', '.') ?></span>
                                        </td>
                                        <td style="max-width: 300px;">
                                            <?= htmlspecialchars($row['keterangan'] ?? '-') ?>
                                         </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <button onclick="openModalEdit(<?= $row['id'] ?>)" class="btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus paket <?= htmlspecialchars($row['nama_paket']) ?>?')" class="btn-delete" title="Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                          </td
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <p>Belum ada paket layanan yang ditambahkan.</p>
                                            <button onclick="openModalTambah()" class="btn-tambah" style="margin-top: 16px; display: inline-flex;">
                                                <i class="fas fa-plus"></i> Tambah Paket Sekarang
                                            </button>
                                          </td
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="package-card-mobile">
                        <?php if ($total_paket > 0): ?>
                            <?php mysqli_data_seek($result, 0); ?>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <div class="package-item">
                                    <div class="package-header">
                                        <span class="package-name"><?= htmlspecialchars($row['nama_paket']) ?></span>
                                        <div class="package-actions">
                                            <button onclick="openModalEdit(<?= $row['id'] ?>)" class="btn-edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Hapus paket ini?')" class="btn-delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="package-price">Rp <?= number_format($row['harga_per_kg'], 0, ',', '.') ?> / Kg</div>
                                    <div class="package-desc"><?= htmlspecialchars($row['keterangan'] ?? 'Tidak ada keterangan') ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p>Belum ada paket layanan</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 3.3 Laundry Dashboard. All rights reserved.</p>
        </div>
    </div>

    <!-- Modal Tambah Paket -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus" style="color: #7c3aed;"></i> Tambah Paket Baru</h3>
                <button class="modal-close" onclick="closeModalTambah()">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Paket <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="nama_paket" placeholder="Contoh: Cuci Kering Setrika" required>
                    </div>
                    <div class="form-group">
                        <label>Harga per Kg (Rp) <span style="color: #ef4444;">*</span></label>
                        <input type="number" name="harga_per_kg" placeholder="Contoh: 8000" required>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" rows="3" placeholder="Deskripsi singkat tentang paket ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModalTambah()">Batal</button>
                    <button type="submit" name="tambah_paket" class="btn-submit">Simpan Paket</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Paket -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit" style="color: #7c3aed;"></i> Edit Paket</h3>
                <button class="modal-close" onclick="closeModalEdit()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_paket" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Paket <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="nama_paket" id="edit_nama" required>
                    </div>
                    <div class="form-group">
                        <label>Harga per Kg (Rp) <span style="color: #ef4444;">*</span></label>
                        <input type="number" name="harga_per_kg" id="edit_harga" required>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" id="edit_keterangan" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModalEdit()">Batal</button>
                    <button type="submit" name="edit_paket" class="btn-submit">Update Paket</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Data paket untuk edit (dari PHP)
        const paketData = {
            <?php 
            mysqli_data_seek($result, 0);
            $first = true;
            while($row = mysqli_fetch_assoc($result)) {
                if(!$first) echo ',';
                echo '"' . $row['id'] . '": {';
                echo '"nama": "' . addslashes($row['nama_paket']) . '",';
                echo '"harga": "' . $row['harga_per_kg'] . '",';
                echo '"keterangan": "' . addslashes($row['keterangan'] ?? '') . '"';
                echo '}';
                $first = false;
            }
            ?>
        };
        
        function openModalTambah() {
            document.getElementById('modalTambah').classList.add('show');
        }
        
        function closeModalTambah() {
            document.getElementById('modalTambah').classList.remove('show');
        }
        
        function openModalEdit(id) {
            if (paketData[id]) {
                document.getElementById('edit_id').value = id;
                document.getElementById('edit_nama').value = paketData[id].nama;
                document.getElementById('edit_harga').value = paketData[id].harga;
                document.getElementById('edit_keterangan').value = paketData[id].keterangan;
                document.getElementById('modalEdit').classList.add('show');
            }
        }
        
        function closeModalEdit() {
            document.getElementById('modalEdit').classList.remove('show');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modalTambah = document.getElementById('modalTambah');
            const modalEdit = document.getElementById('modalEdit');
            if (event.target === modalTambah) {
                closeModalTambah();
            }
            if (event.target === modalEdit) {
                closeModalEdit();
            }
        }
    </script>
</body>
</html>