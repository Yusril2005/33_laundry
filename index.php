<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>3.3 Laundry Digital Care</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="font-sans">

    <header class="bg-white/80 shadow-sm p-4 flex justify-between items-center px-10 sticky top-0 z-50">
        <h1 class="text-xl font-bold text-blue-600">3.3 Laundry Digital Care</h1>
        <a href="admin/admin_login.php" class="border border-blue-600 text-blue-600 px-4 py-1 rounded hover:bg-blue-600 hover:text-white transition">Login Admin</a>
    </header>

    <main class="max-w-6xl mx-auto mt-12 px-6 grid md:grid-cols-2 gap-12 items-center">
        <div>
            <h2 class="text-4xl font-extrabold text-gray-800 leading-tight">
                Selamat Datang di <br> 
                <span class="text-blue-600">3.3 Laundry Digital Care</span>
            </h2>
            <p class="text-gray-600 mt-4 text-lg font-medium">Solusi Mudah Untuk Pemesanan Laundry di Wilayah Ini.</p>
            <button class="mt-8 bg-blue-600 text-white px-8 py-3 rounded-lg shadow-lg hover:bg-blue-700 transition">Lihat Layanan</button>
        </div>

        <div class="login-card p-8 rounded-xl shadow-2xl border border-gray-100">
            <form action="Pelanggan/login.php" method="POST">
                <div class="mb-4">
                    <label class="block text-gray-700 font-bold mb-2">Email :</label>
                    <input type="email" name="email" class="w-full border p-3 rounded bg-white/50 outline-none focus:border-blue-500" required>
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 font-bold mb-2">Password :</label>
                    <input type="password" name="password" class="w-full border p-3 rounded bg-white/50 outline-none focus:border-blue-500" required>
                </div>
                
                <div class="flex items-center justify-between mt-4">
                    <span class="text-sm text-gray-500">Sudah Punya Akun?</span>
                    <div class="space-x-2 flex">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded font-bold hover:bg-blue-700 transition">Login</button>
                        <a href="Pelanggan/register.php" class="border border-gray-300 px-6 py-2 rounded inline-block bg-white hover:bg-gray-100 transition">Daftar</a>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <section class="max-w-6xl mx-auto mt-24 px-6 pb-20">
        <h3 class="text-center text-3xl font-bold text-slate-800 mb-12">Mengapa Memilih Kami?</h3>
        <div class="grid md:grid-cols-3 gap-8 text-center">
            <div class="glass-card p-8 rounded-2xl border-b-4 border-blue-500">
                <div class="text-4xl mb-4">✨</div>
                <h4 class="font-bold text-xl mb-2">Mudah Digunakan</h4>
                <p class="text-slate-600">Antarmuka yang simpel dan mudah dipahami oleh siapa saja.</p>
            </div>
            <div class="glass-card p-8 rounded-2xl border-b-4 border-green-500">
                <div class="text-4xl mb-4">⚡</div>
                <h4 class="font-bold text-xl mb-2">Cepat dan Efisien</h4>
                <p class="text-slate-600">Proses manajemen laundry jadi lebih cepat dan hemat waktu.</p>
            </div>
            <div class="glass-card p-8 rounded-2xl border-b-4 border-orange-500">
                <div class="text-4xl mb-4">🎧</div>
                <h4 class="font-bold text-xl mb-2">Dukungan Pelanggan</h4>
                <p class="text-slate-600">Tim kami siap membantu Anda kapan saja jika ada kendala.</p>
            </div>
        </div>
    </section>

</body>
</html>