<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

// Proteksi Halaman
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Query untuk statistik singkat
$total_pelanggan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pelanggan"))['total'] ?? 0;
$total_pesanan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan"))['total'] ?? 0;
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'pending'"))['total'] ?? 0;
$total_selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM riwayat_pesanan WHERE status = 'selesai'"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storyboard - 3.3 Laundry</title>
    <meta name="description" content="Dokumentasi alur kerja aplikasi 3.3 Laundry - Alur Pelanggan dan Admin">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fb 0%, #eef2f7 100%);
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
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
        }
        
        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out forwards;
        }
        
        .flow-line {
            position: relative;
        }
        
        .flow-line::after {
            content: '';
            position: absolute;
            top: 50%;
            right: -20px;
            width: 40px;
            height: 2px;
            background: linear-gradient(90deg, #8b5cf6, #c4b5fd);
            transform: translateY(-50%);
        }
        
        .flow-line-last::after {
            display: none;
        }
        
        @media (max-width: 768px) {
            .flow-line::after {
                display: none;
            }
        }
        
        .step-number {
            background: linear-gradient(135deg, #8b5cf6, #6d28d9);
            box-shadow: 0 4px 10px rgba(124, 58, 237, 0.3);
        }
        
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .badge-database {
            background: linear-gradient(135deg, #059669, #047857);
        }
        
        .badge-user {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }
        
        .badge-admin {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
        }
    </style>
</head>
<body class="overflow-x-hidden">

    <!-- Navbar -->
    <nav class="bg-white border-b-2 border-purple-600 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-3">
                    <div class="bg-gradient-to-br from-purple-600 to-indigo-600 p-2 rounded-xl">
                        <i class="fas fa-tshirt text-white text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-purple-800">3.3 Laundry</h1>
                        <p class="text-xs text-gray-500">Storyboard & Dokumentasi Alur</p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-xs font-semibold">
                        <i class="fas fa-shield-alt mr-1"></i> ADMIN
                    </span>
                    <span class="text-gray-600 text-sm hidden md:block">
                        <i class="fas fa-user-circle mr-1"></i> <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin') ?>
                    </span>
                    <a href="dashboard.php" class="text-gray-500 hover:text-purple-600 transition">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header Section -->
        <div class="mb-8 animate-fadeInUp">
            <div class="bg-gradient-to-r from-purple-600 to-indigo-600 rounded-2xl p-8 text-white">
                <div class="flex items-center gap-3 mb-4">
                    <i class="fas fa-project-diagram text-3xl"></i>
                    <h1 class="text-3xl font-bold">Storyboard Aplikasi</h1>
                </div>
                <p class="text-purple-100 max-w-2xl">
                    Dokumentasi lengkap alur kerja aplikasi 3.3 Laundry - mulai dari pelanggan melakukan pemesanan 
                    hingga admin memproses dan membuat laporan keuangan.
                </p>
                <div class="flex gap-4 mt-6 flex-wrap">
                    <div class="bg-white/20 backdrop-blur rounded-full px-4 py-2 text-sm">
                        <i class="fas fa-users mr-2"></i> Alur Pelanggan
                    </div>
                    <div class="bg-white/20 backdrop-blur rounded-full px-4 py-2 text-sm">
                        <i class="fas fa-user-shield mr-2"></i> Alur Admin
                    </div>
                    <div class="bg-white/20 backdrop-blur rounded-full px-4 py-2 text-sm">
                        <i class="fas fa-database mr-2"></i> Database Terpusat
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistik Singkat -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8 animate-fadeInUp" style="animation-delay: 0.1s">
            <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-users text-blue-600"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Total Pelanggan</p>
                        <p class="text-xl font-bold text-gray-800"><?= number_format($total_pelanggan) ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-orange-600"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Total Pesanan</p>
                        <p class="text-xl font-bold text-gray-800"><?= number_format($total_pesanan) ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-600"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Pending</p>
                        <p class="text-xl font-bold text-gray-800"><?= number_format($total_pending) ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Selesai</p>
                        <p class="text-xl font-bold text-gray-800"><?= number_format($total_selesai) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- BAGIAN 1: ALUR PELANGGAN -->
        <!-- ============================================ -->
        <div class="mb-12 animate-fadeInUp" style="animation-delay: 0.2s">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-users text-blue-600 text-xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Alur Pelanggan</h2>
                    <p class="text-gray-500 text-sm">Proses dari pendaftaran hingga pemantauan pesanan</p>
                </div>
            </div>
            
            <!-- Flow Chart Pelanggan -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 mb-6">
                <div class="flex flex-wrap justify-between items-center gap-4">
                    <div class="flow-line flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-user-plus text-lg"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Register</h4>
                        <p class="text-xs text-gray-500">Pelanggan daftar akun</p>
                    </div>
                    <div class="text-purple-400 text-xl hidden md:block">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="flow-line flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-box"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Pilih Paket</h4>
                        <p class="text-xs text-gray-500">Memilih layanan laundry</p>
                    </div>
                    <div class="text-purple-400 text-xl hidden md:block">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="flow-line flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Upload Bukti</h4>
                        <p class="text-xs text-gray-500">Unggah bukti pembayaran</p>
                    </div>
                    <div class="text-purple-400 text-xl hidden md:block">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="flow-line-last flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Pantau Status</h4>
                        <p class="text-xs text-gray-500">Cek perkembangan pesanan</p>
                    </div>
                </div>
            </div>
            
            <!-- Detail Kartu Alur Pelanggan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Kartu 1: Pendaftaran -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-blue-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-user-plus text-blue-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-user text-white text-xs px-2 py-1 rounded-full">Langkah 1</span>
                                <h3 class="text-lg font-bold text-gray-800">Pendaftaran Akun</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Pelanggan melakukan registrasi akun baru melalui halaman <code class="bg-gray-100 px-1 rounded">register.php</code>. 
                                Data disimpan ke tabel <code class="bg-gray-100 px-1 rounded">pelanggan</code> di database.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-database text-green-600 mr-1"></i> INSERT INTO pelanggan (nama_lengkap, email, password, no_telepon, alamat)
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu 2: Pemesanan -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-orange-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-box text-orange-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-user text-white text-xs px-2 py-1 rounded-full">Langkah 2</span>
                                <h3 class="text-lg font-bold text-gray-800">Pemesanan Paket</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Pelanggan memilih paket laundry, memasukkan berat (kg), dan memilih metode pembayaran. 
                                Data pesanan disimpan ke tabel <code class="bg-gray-100 px-1 rounded">riwayat_pesanan</code>.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-calculator mr-1"></i> Total = berat_kg × harga_per_kg
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu 3: Upload Bukti -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-green-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-upload text-green-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-user text-white text-xs px-2 py-1 rounded-full">Langkah 3</span>
                                <h3 class="text-lg font-bold text-gray-800">Upload Bukti Pembayaran</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Pelanggan mengunggah foto bukti transfer ke folder 
                                <code class="bg-gray-100 px-1 rounded">uploads/bukti_pembayaran/</code>. Nama file disimpan di database.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-folder-open text-yellow-600 mr-1"></i> /uploads/bukti_pembayaran/bukti_[id]_[timestamp].jpg
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu 4: Pemantauan -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-purple-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-chart-line text-purple-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-user text-white text-xs px-2 py-1 rounded-full">Langkah 4</span>
                                <h3 class="text-lg font-bold text-gray-800">Pemantauan Status</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Pelanggan dapat memantau status pesanan (pending, dibayar, diproses, selesai) 
                                melalui halaman <code class="bg-gray-100 px-1 rounded">riwayat.php</code>.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-sync-alt text-blue-500 mr-1"></i> Status: pending → dibayar → diproses → selesai
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- BAGIAN 2: ALUR ADMIN -->
        <!-- ============================================ -->
        <div class="mb-12 animate-fadeInUp" style="animation-delay: 0.3s">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-user-shield text-purple-600 text-xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Alur Admin</h2>
                    <p class="text-gray-500 text-sm">Proses verifikasi hingga pembuatan laporan keuangan</p>
                </div>
            </div>
            
            <!-- Flow Chart Admin -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 mb-6">
                <div class="flex flex-wrap justify-between items-center gap-4">
                    <div class="flow-line flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-purple-500 to-purple-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Verifikasi</h4>
                        <p class="text-xs text-gray-500">Cek bukti bayar</p>
                    </div>
                    <div class="text-purple-400 text-xl hidden md:block">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="flow-line flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-purple-500 to-purple-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Update Status</h4>
                        <p class="text-xs text-gray-500">Ubah jadi Diproses</p>
                    </div>
                    <div class="text-purple-400 text-xl hidden md:block">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="flow-line flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-purple-500 to-purple-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Konfirmasi</h4>
                        <p class="text-xs text-gray-500">Tandai Selesai</p>
                    </div>
                    <div class="text-purple-400 text-xl hidden md:block">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="flow-line-last flex-1 text-center relative">
                        <div class="step-number w-12 h-12 rounded-full bg-gradient-to-r from-purple-500 to-purple-600 text-white flex items-center justify-center mx-auto mb-3 shadow-lg">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800">Laporan</h4>
                        <p class="text-xs text-gray-500">Rekap Keuangan</p>
                    </div>
                </div>
            </div>
            
            <!-- Detail Kartu Alur Admin -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Kartu 1: Verifikasi -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-purple-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-eye text-purple-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-admin text-white text-xs px-2 py-1 rounded-full">Langkah 1</span>
                                <h3 class="text-lg font-bold text-gray-800">Verifikasi Bukti Pembayaran</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Admin login ke panel <code class="bg-gray-100 px-1 rounded">admin/dashboard.php</code>, 
                                melihat daftar pesanan, dan mengecek bukti pembayaran yang diupload pelanggan.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-image text-blue-500 mr-1"></i> Cek file: /uploads/bukti_pembayaran/
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu 2: Update Status -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-indigo-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-sync-alt text-indigo-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-admin text-white text-xs px-2 py-1 rounded-full">Langkah 2</span>
                                <h3 class="text-lg font-bold text-gray-800">Update Status Pesanan</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Admin mengubah status pesanan melalui form dropdown di halaman 
                                <code class="bg-gray-100 px-1 rounded">admin/kelola_pesanan.php</code>.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-database text-green-600 mr-1"></i> UPDATE riwayat_pesanan SET status = 'diproses' WHERE id = ...
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu 3: Sinkronisasi Data -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-emerald-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-database text-emerald-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-admin text-white text-xs px-2 py-1 rounded-full">Sinkronisasi</span>
                                <h3 class="text-lg font-bold text-gray-800">Sinkron Data Real-time</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Database terpusat (<code class="bg-gray-100 px-1 rounded">riwayat_pesanan</code>) 
                                menyimpan semua perubahan status. Pelanggan dapat melihat update status secara langsung.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-exchange-alt text-purple-500 mr-1"></i> Admin update → Database → Pelanggan lihat
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu 4: Laporan -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-amber-100 rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-chart-bar text-amber-600 text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="badge-admin text-white text-xs px-2 py-1 rounded-full">Langkah 3</span>
                                <h3 class="text-lg font-bold text-gray-800">Laporan Keuangan</h3>
                            </div>
                            <p class="text-gray-600 text-sm mb-3">
                                Admin dapat melihat laporan pendapatan bulanan dan tahunan melalui filter 
                                di halaman <code class="bg-gray-100 px-1 rounded">admin/dashboard.php</code> dengan filter bulan/tahun.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-3 text-xs font-mono text-gray-600">
                                <i class="fas fa-filter text-blue-500 mr-1"></i> Filter: MONTH(tanggal_pesan) AND YEAR(tanggal_pesan)
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- BAGIAN 3: DIAGRAM DATABASE & ALUR DATA -->
        <!-- ============================================ -->
        <div class="animate-fadeInUp" style="animation-delay: 0.4s">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-diagram-project text-green-600 text-xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Diagram Alur Data & Database</h2>
                    <p class="text-gray-500 text-sm">Bagaimana data mengalir antara pelanggan, admin, dan database</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100">
                <!-- Database Center Diagram -->
                <div class="text-center mb-8">
                    <div class="inline-block badge-database text-white px-6 py-2 rounded-full text-sm font-semibold mb-4">
                        <i class="fas fa-database mr-2"></i> DATABASE TERPUSAT
                    </div>
                </div>
                
                <!-- Flow Diagram -->
                <div class="relative">
                    <!-- Pelanggan ke Database -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-center">
                        <!-- Pelanggan Side -->
                        <div class="text-center">
                            <div class="w-24 h-24 bg-blue-100 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-md">
                                <i class="fas fa-users text-blue-600 text-4xl"></i>
                            </div>
                            <h3 class="font-bold text-gray-800">Pelanggan</h3>
                            <p class="text-xs text-gray-500 mt-1">Registrasi, Pesan,<br>Upload Bukti, Pantau</p>
                        </div>
                        
                        <!-- Arrow to Database -->
                        <div class="relative flex justify-center">
                            <div class="hidden md:block w-full h-0.5 bg-gradient-to-r from-blue-400 to-green-500 absolute top-1/2 transform -translate-y-1/2"></div>
                            <div class="bg-green-100 rounded-full p-3 z-10 relative">
                                <i class="fas fa-arrow-right text-green-600 text-xl"></i>
                            </div>
                            <div class="md:hidden text-center">
                                <i class="fas fa-arrow-down text-green-500 text-2xl"></i>
                            </div>
                        </div>
                        
                        <!-- Database Center -->
                        <div class="text-center">
                            <div class="w-32 h-32 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-lg">
                                <i class="fas fa-database text-white text-4xl"></i>
                            </div>
                            <h3 class="font-bold text-white bg-green-600 px-3 py-1 rounded-full inline-block text-sm">MySQL Database</h3>
                            <p class="text-xs text-gray-500 mt-2">pelanggan<br>riwayat_pesanan<br>paket_layanan</p>
                        </div>
                        
                        <!-- Arrow to Admin -->
                        <div class="relative flex justify-center">
                            <div class="hidden md:block w-full h-0.5 bg-gradient-to-r from-green-500 to-purple-500 absolute top-1/2 transform -translate-y-1/2"></div>
                            <div class="bg-purple-100 rounded-full p-3 z-10 relative">
                                <i class="fas fa-arrow-right text-purple-600 text-xl"></i>
                            </div>
                            <div class="md:hidden text-center">
                                <i class="fas fa-arrow-down text-purple-500 text-2xl"></i>
                            </div>
                        </div>
                        
                        <!-- Admin Side -->
                        <div class="text-center">
                            <div class="w-24 h-24 bg-purple-100 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-md">
                                <i class="fas fa-user-shield text-purple-600 text-4xl"></i>
                            </div>
                            <h3 class="font-bold text-gray-800">Admin</h3>
                            <p class="text-xs text-gray-500 mt-1">Verifikasi, Update Status,<br>Lihat Laporan</p>
                        </div>
                    </div>
                    
                    <!-- Keterangan Alur -->
                    <div class="mt-8 pt-6 border-t border-gray-100">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-arrow-down text-blue-600 text-xs"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800">Alur Input (Pelanggan → Database)</p>
                                    <p class="text-gray-500 text-xs">Register, Pesan, Upload bukti → Data tersimpan di tabel</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-arrow-up text-purple-600 text-xs"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800">Alur Output (Admin → Database)</p>
                                    <p class="text-gray-500 text-xs">Update status, Verifikasi → Database berubah → Pelanggan lihat</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-sync-alt text-green-600 text-xs"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800">Sinkronisasi Real-time</p>
                                    <p class="text-gray-500 text-xs">Perubahan status langsung terlihat oleh pelanggan</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-chart-line text-amber-600 text-xs"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800">Laporan Keuangan</p>
                                    <p class="text-gray-500 text-xs">Filter bulan/tahun → SUM(total_harga) WHERE status selesai</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- TABEL STRUKTUR DATABASE -->
        <!-- ============================================ -->
        <div class="mt-8 animate-fadeInUp" style="animation-delay: 0.5s">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-table text-gray-600 text-xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Struktur Database</h2>
                    <p class="text-gray-500 text-sm">Tabel utama yang digunakan dalam aplikasi</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Tabel pelanggan -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100">
                    <div class="bg-blue-50 px-4 py-3 border-b border-blue-100">
                        <h3 class="font-bold text-blue-800"><i class="fas fa-users mr-2"></i> pelanggan</h3>
                    </div>
                    <div class="p-4">
                        <table class="w-full text-xs">
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">id</td>
                                <td class="py-2 text-gray-500">INT, PRIMARY KEY, AUTO_INCREMENT</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">nama_lengkap</td>
                                <td class="py-2 text-gray-500">VARCHAR(100)</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">email</td>
                                <td class="py-2 text-gray-500">VARCHAR(100), UNIQUE</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">password</td>
                                <td class="py-2 text-gray-500">VARCHAR(255)</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">no_telepon</td>
                                <td class="py-2 text-gray-500">VARCHAR(20)</td>
                            </tr>
                            <tr>
                                <td class="py-2 font-mono text-purple-600">alamat</td>
                                <td class="py-2 text-gray-500">TEXT</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Tabel riwayat_pesanan -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100">
                    <div class="bg-purple-50 px-4 py-3 border-b border-purple-100">
                        <h3 class="font-bold text-purple-800"><i class="fas fa-history mr-2"></i> riwayat_pesanan</h3>
                    </div>
                    <div class="p-4">
                        <table class="w-full text-xs">
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">id</td>
                                <td class="py-2 text-gray-500">INT, PRIMARY KEY, AUTO_INCREMENT</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">id_pelanggan</td>
                                <td class="py-2 text-gray-500">INT, FOREIGN KEY → pelanggan.id</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">id_paket</td>
                                <td class="py-2 text-gray-500">INT, FOREIGN KEY → paket_layanan.id</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">berat_kg</td>
                                <td class="py-2 text-gray-500">DECIMAL(10,2)</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">total_harga</td>
                                <td class="py-2 text-gray-500">DECIMAL(15,2)</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">status</td>
                                <td class="py-2 text-gray-500">ENUM('pending','dibayar','diproses','selesai','dibatalkan')</td>
                            </tr>
                            <tr>
                                <td class="py-2 font-mono text-purple-600">bukti_pembayaran</td>
                                <td class="py-2 text-gray-500">VARCHAR(255), NULL</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Tabel paket_layanan -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100">
                    <div class="bg-green-50 px-4 py-3 border-b border-green-100">
                        <h3 class="font-bold text-green-800"><i class="fas fa-tags mr-2"></i> paket_layanan</h3>
                    </div>
                    <div class="p-4">
                        <table class="w-full text-xs">
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">id</td>
                                <td class="py-2 text-gray-500">INT, PRIMARY KEY, AUTO_INCREMENT</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">nama_paket</td>
                                <td class="py-2 text-gray-500">VARCHAR(100)</td>
                            </tr>
                            <tr class="border-b border-gray-100">
                                <td class="py-2 font-mono text-purple-600">harga_per_kg</td>
                                <td class="py-2 text-gray-500">DECIMAL(10,2)</td>
                            </tr>
                            <tr>
                                <td class="py-2 font-mono text-purple-600">keterangan</td>
                                <td class="py-2 text-gray-500">TEXT, NULL</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-10 text-center text-gray-400 text-sm pt-6 border-t border-gray-200">
            <p>© 2024 3.3 Laundry - Dokumentasi Alur Aplikasi</p>
            <p class="text-xs mt-1">Database Terpusat | Real-time Synchronization | Multi-User Access</p>
        </div>
        
    </div>

</body>
</html>