<?php
session_start();
require_once dirname(__DIR__) . '/config/database.php'; // PERBAIKI PATH INI

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

// Proses Register
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $no_telepon = mysqli_real_escape_string($conn, $_POST['no_telepon']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($nama_lengkap) || empty($email) || empty($no_telepon) || empty($alamat) || empty($password)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password != $confirm_password) {
        $error = "Password dan Konfirmasi Password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Cek email sudah terdaftar atau belum
        $check_email = mysqli_query($conn, "SELECT id FROM pelanggan WHERE email = '$email'");
        if (mysqli_num_rows($check_email) > 0) {
            $error = "Email sudah terdaftar! Gunakan email lain.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert ke database
            $query = "INSERT INTO pelanggan (nama_lengkap, email, no_telepon, alamat, password) 
                      VALUES ('$nama_lengkap', '$email', '$no_telepon', '$alamat', '$hashed_password')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Pendaftaran berhasil! Silakan login.";
                // Kosongkan form
                $nama_lengkap = $email = $no_telepon = $alamat = '';
            } else {
                $error = "Pendaftaran gagal: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - LaundryApp</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', system-ui, sans-serif;
        }
        body {
            background: linear-gradient(145deg, #1e2a5e 0%, #0f1a42 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-container {
            max-width: 550px;
            width: 100%;
            background: white;
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            overflow: hidden;
        }
        .brand {
            background: linear-gradient(135deg, #1e2a5e, #2a3a7e);
            padding: 24px;
            text-align: center;
            color: white;
        }
        .brand h1 {
            font-size: 1.8rem;
            margin-bottom: 4px;
        }
        .form-box {
            padding: 32px;
        }
        .form-box h2 {
            color: #1e2a5e;
            margin-bottom: 20px;
            font-size: 1.4rem;
        }
        .input-group {
            margin-bottom: 16px;
        }
        .input-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
            font-size: 0.9rem;
        }
        .input-group input, .input-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 28px;
            font-size: 0.95rem;
            transition: 0.2s;
            font-family: inherit;
        }
        .input-group textarea {
            border-radius: 20px;
            resize: vertical;
        }
        .input-group input:focus, .input-group textarea:focus {
            outline: none;
            border-color: #1e2a5e;
            box-shadow: 0 0 0 3px rgba(30,42,94,0.2);
        }
        .btn-register {
            background: #1e2a5e;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 40px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            transition: 0.2s;
            margin-top: 8px;
        }
        .btn-register:hover {
            background: #0f1a42;
            transform: scale(0.98);
        }
        .error-msg {
            background: #fee2e2;
            color: #dc2626;
            padding: 10px;
            border-radius: 28px;
            margin-bottom: 16px;
            text-align: center;
            font-size: 0.85rem;
        }
        .success-msg {
            background: #dcfce7;
            color: #16a34a;
            padding: 10px;
            border-radius: 28px;
            margin-bottom: 16px;
            text-align: center;
            font-size: 0.85rem;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #eee;
        }
        .login-link a {
            color: #1e2a5e;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .row-2col {
            display: flex;
            gap: 12px;
        }
        .row-2col .input-group {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="brand">
            <i class="fas fa-user-plus" style="font-size: 36px; margin-bottom: 8px;"></i>
            <h1>LaundryApp</h1>
            <p>Daftar Akun Baru</p>
        </div>
        <div class="form-box">
            <h2><i class="fas fa-edit"></i> Form Pendaftaran</h2>
            
            <?php if ($error): ?>
                <div class="error-msg">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-msg">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <br><a href="login.php" style="color: #16a34a; font-weight: bold;">Klik disini untuk Login</a>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="input-group">
                    <label><i class="fas fa-user"></i> Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" value="<?php echo isset($nama_lengkap) ? $nama_lengkap : ''; ?>" required>
                </div>
                <div class="input-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>" required>
                </div>
                <div class="row-2col">
                    <div class="input-group">
                        <label><i class="fas fa-phone"></i> No. Telepon</label>
                        <input type="text" name="no_telepon" value="<?php echo isset($no_telepon) ? $no_telepon : ''; ?>" required>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-map-marker-alt"></i> Alamat</label>
                        <textarea name="alamat" rows="2" required><?php echo isset($alamat) ? $alamat : ''; ?></textarea>
                    </div>
                </div>
                <div class="row-2col">
                    <div class="input-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-lock"></i> Konfirmasi Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                </button>
            </form>
            <div class="login-link">
                Sudah punya akun? <a href="../index.php">Login disini</a>
            </div>
        </div>
    </div>
</body>
</html>