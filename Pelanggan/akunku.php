<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'];

// Ambil data profil
$query = "SELECT * FROM pelanggan WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$profil = mysqli_fetch_assoc($result);

$message = '';

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $no_telepon = mysqli_real_escape_string($conn, $_POST['no_telepon']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    
    // Update password jika diisi
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $query_update = "UPDATE pelanggan SET nama_lengkap = '$nama_lengkap', no_telepon = '$no_telepon', alamat = '$alamat', password = '$password' WHERE id = $user_id";
    } else {
        $query_update = "UPDATE pelanggan SET nama_lengkap = '$nama_lengkap', no_telepon = '$no_telepon', alamat = '$alamat' WHERE id = $user_id";
    }
    
    if (mysqli_query($conn, $query_update)) {
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        $message = '<div class="alert-success"><i class="fas fa-check-circle"></i> Profil berhasil diupdate!</div>';
        // Refresh data
        $query = "SELECT * FROM pelanggan WHERE id = $user_id";
        $result = mysqli_query($conn, $query);
        $profil = mysqli_fetch_assoc($result);
    } else {
        $message = '<div class="alert-error"><i class="fas fa-exclamation-circle"></i> Gagal update profil!</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akunku - LaundryApp</title>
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
        }

        /* Container */
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 24px;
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
        .profile-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #eef2ff;
        }

        /* Header */
        .profile-header {
            background: linear-gradient(135deg, #1e2a5e, #2d3a6e);
            color: white;
            padding: 32px;
            text-align: center;
        }

        .avatar {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 48px;
        }

        .profile-header h2 {
            font-size: 1.5rem;
            margin-bottom: 4px;
        }

        .profile-header p {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        /* Content */
        .profile-content {
            padding: 32px;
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
            margin-bottom: 8px;
            color: #1e2a5e;
        }

        .form-group label i {
            width: 20px;
            color: #667eea;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            font-size: 1rem;
            transition: 0.2s;
            font-family: 'Poppins', system-ui, sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1e2a5e;
            box-shadow: 0 0 0 3px rgba(30,42,94,0.1);
        }

        .form-group input:disabled {
            background: #f8fafc;
            color: #6b7280;
            cursor: not-allowed;
        }

        .info-text {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .info-text i {
            font-size: 0.7rem;
        }

        /* Button */
        .btn-save {
            background: #1e2a5e;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s;
        }

        .btn-save:hover {
            background: #0f1a42;
            transform: translateY(-2px);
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
            animation: slideDown 0.3s ease-out;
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
            animation: slideDown 0.3s ease-out;
        }

        /* Info Card */
        .info-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 20px;
            margin-top: 24px;
            border: 1px solid #eef2ff;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .info-card-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-card-icon {
            width: 48px;
            height: 48px;
            background: #eef2ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #1e2a5e;
        }

        .info-card-text h4 {
            color: #1e2a5e;
            font-size: 0.9rem;
            margin-bottom: 4px;
        }

        .info-card-text p {
            color: #6b7280;
            font-size: 0.8rem;
        }

        .btn-help {
            background: #25d366;
            color: white;
            padding: 10px 20px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }

        .btn-help:hover {
            background: #128c7e;
            transform: translateY(-2px);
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

            .profile-header {
                padding: 24px;
            }

            .avatar {
                width: 80px;
                height: 80px;
                font-size: 36px;
            }

            .profile-header h2 {
                font-size: 1.2rem;
            }

            .profile-content {
                padding: 20px;
            }

            .info-card {
                flex-direction: column;
                text-align: center;
            }

            .info-card-content {
                flex-direction: column;
                text-align: center;
            }
        }

        /* Print */
        @media print {
            .navbar, .back-btn, .logout-btn, .info-card, .btn-save {
                display: none;
            }
            body {
                background: white;
            }
            .profile-card {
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
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>

        <div class="profile-card">
            <!-- Header -->
            <div class="profile-header">
                <div class="avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h2><?php echo htmlspecialchars($profil['nama_lengkap']); ?></h2>
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($profil['email']); ?></p>
            </div>

            <!-- Content -->
            <div class="profile-content">
                <?php echo $message; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-user"></i> 
                            Nama Lengkap
                        </label>
                        <input type="text" name="nama_lengkap" value="<?php echo htmlspecialchars($profil['nama_lengkap']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-envelope"></i> 
                            Email
                        </label>
                        <input type="email" value="<?php echo htmlspecialchars($profil['email']); ?>" disabled>
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Email tidak dapat diubah
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-phone"></i> 
                            No. Telepon
                        </label>
                        <input type="text" name="no_telepon" value="<?php echo htmlspecialchars($profil['no_telepon']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-map-marker-alt"></i> 
                            Alamat Lengkap
                        </label>
                        <textarea name="alamat" rows="3" required><?php echo htmlspecialchars($profil['alamat']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-lock"></i> 
                            Password Baru
                        </label>
                        <input type="password" name="password" placeholder="Masukkan password baru (kosongkan jika tidak ingin mengubah)">
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Minimal 6 karakter untuk keamanan
                        </div>
                    </div>

                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </form>

                <!-- Info Bantuan -->
                <div class="info-card">
                    <div class="info-card-content">
                        <div class="info-card-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="info-card-text">
                            <h4>Butuh Bantuan?</h4>
                            <p>Hubungi customer service kami jika ada kendala</p>
                        </div>
                    </div>
                    <a href="https://wa.me/" target="_blank" class="btn-help">
                        <i class="fab fa-whatsapp"></i> Chat Admin
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>