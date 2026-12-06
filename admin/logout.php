<?php
// admin/logout.php
session_start();

// 1. Kosongkan semua data di variabel $_SESSION
$_SESSION = array();

// 2. Jika login menggunakan cookie session, hapus cookie tersebut dari browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Hancurkan session di sisi server
session_destroy();

// 4. Arahkan kembali ke halaman index utama (di luar folder admin)
header("Location: ../index.php");
exit();
?>