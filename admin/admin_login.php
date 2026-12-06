<?php
session_start();
// Pastikan path ke database.php benar (keluar folder admin dulu)
require_once dirname(__DIR__) . '/config/database.php'; // PERBAIKI PATH INI

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    // Mencari data di tabel admin berdasarkan username
    $query = "SELECT * FROM admin WHERE username = '$username'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $admin = mysqli_fetch_assoc($result);
        
        /** * LOGIKA LOGIN GANDA: 
         * 1. Mengecek jika password di database adalah Hash (Aman)
         * 2. Mengecek jika password di database adalah Teks Biasa (Untuk memudahkan testing)
         */
        $is_hash_match = password_verify($password, $admin['password']);
        $is_plain_match = ($password === $admin['password']);

        if ($is_hash_match || $is_plain_match) {
            // Set session untuk menandai admin sudah login
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama_lengkap'];
            
            // Berhasil login, langsung arahkan ke halaman dashboard admin
            header("Location: dashboard.php"); 
            exit();
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak terdaftar!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - 3.3 Laundry</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-slate-900 flex items-center justify-center min-h-screen p-4">

    <div class="bg-white p-8 rounded-2xl shadow-2xl w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-blue-600">3.3 Laundry</h1>
            <p class="text-gray-500 font-medium">Panel Administrator</p>
        </div>

        <?php if($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-3 mb-4 text-sm flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">
                    <i class="fas fa-user mr-1 text-gray-400"></i> Username
                </label>
                <input type="text" name="username" 
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition" 
                       placeholder="Masukkan username" required>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">
                    <i class="fas fa-lock mr-1 text-gray-400"></i> Password
                </label>
                <input type="password" name="password" 
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition" 
                       placeholder="********" required>
            </div>

            <button type="submit" 
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-lg transition duration-200 shadow-md flex justify-center items-center">
                <i class="fas fa-sign-in-alt mr-2"></i> Login Admin
            </button>
        </form>
        
        <div class="mt-8 text-center border-t pt-4">
            <a href="../index.php" class="text-sm text-gray-400 hover:text-blue-600 underline transition"> 
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Beranda Pelanggan
            </a>
        </div>
    </div>

</body>
</html>