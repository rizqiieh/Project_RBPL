<?php 
session_start();
include 'config.php';

// Jika user sudah login, langsung alihkan ke dashboard agar tidak bisa akses register lagi
if (isset($_SESSION['status']) && $_SESSION['status'] == "login") {
    header("Location: index.php");
    exit();
}

$error_message = "";

// PROSES REGISTRASI (Dijalankan saat tombol daftar diklik)
if (isset($_POST['register'])) {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    
    // Default Role untuk pendaftaran baru adalah 'Pelanggan' (Sesuai Syarat Tugas SI)
    $role = 'Pelanggan';

    // 1. Validasi: Periksa apakah username atau email sudah digunakan sebelumnya
    $cek_database = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' OR email = '$email'");
    
    if (mysqli_num_rows($cek_database) > 0) {
        $error_message = "Username atau Email sudah terdaftar! Gunakan yang lain.";
    } else {
        // 2. Insert ke Database (Menyesuaikan kolom pada tabel users kamu)
        $query_daftar = mysqli_query($conn, "INSERT INTO users (username, email, password, role, nama_lengkap) 
                                             VALUES ('$username', '$email', '$password', '$role', '$nama_lengkap')");

        if ($query_daftar) {
            // Berhasil! Alihkan ke halaman login dan kirimkan parameter sukses
            header("Location: login.php?pesan=berhasil_regis");
            exit();
        } else {
            $error_message = "Terjadi kesalahan sistem: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Daftar Akun Baru - The Gift By Tia</title>
</head>
<body class="bg-[#FDF5E6] min-h-screen flex flex-col items-center justify-center p-6 font-serif text-gray-800">
    
    <!-- Bagian Notifikasi Error jika registrasi gagal -->
    <?php if(!empty($error_message)): ?>
        <div class="bg-white p-4 rounded-2xl shadow-md border-l-4 border-red-500 mb-6 flex items-center gap-3 w-full max-w-xs animate-bounce">
            <div class="bg-red-500 text-white w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs italic">!</div>
            <div class="flex-1">
                <p class="text-[10px] font-black text-red-500 uppercase tracking-tighter">REGISTRASI GAGAL</p>
                <p class="text-xs text-gray-500"><?= $error_message; ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Logo Bulat Estetik (Sesuai dengan Desain Login) -->
    <div class="w-32 h-32 bg-[#FAF0E6] rounded-full flex flex-col items-center justify-center shadow-inner mb-6 border border-gray-200">
        <p class="text-lg font-bold text-gray-800 tracking-tighter">THE GIFT</p>
        <p class="text-[9px] italic text-gray-500">By Tia</p>
    </div>

    <h1 class="text-2xl mb-2 text-gray-700 tracking-tight font-black text-center">Buat Akun Baru</h1>
    <p class="text-xs text-gray-400 mb-8 text-center">Silakan lengkapi data diri untuk mulai memesan kado.</p>

    <!-- FORM REGISTER MANDIRI -->
    <form action="register.php" method="POST" class="w-full max-w-xs space-y-4">
        
        <!-- Input Nama Lengkap -->
        <div>
            <label class="block text-[9px] text-gray-400 font-bold uppercase tracking-wider mb-1 px-1">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" required placeholder="Nama Lengkap Anda" 
                   class="w-full p-3 bg-white rounded-xl border border-gray-100 shadow-sm outline-none focus:ring-2 focus:ring-[#8B4513] text-xs">
        </div>

        <!-- Input Username -->
        <div>
            <label class="block text-[9px] text-gray-400 font-bold uppercase tracking-wider mb-1 px-1">Username</label>
            <input type="text" name="username" required placeholder="Username" 
                   class="w-full p-3 bg-white rounded-xl border border-gray-100 shadow-sm outline-none focus:ring-2 focus:ring-[#8B4513] text-xs">
        </div>

        <!-- Input Email -->
        <div>
            <label class="block text-[9px] text-gray-400 font-bold uppercase tracking-wider mb-1 px-1">Email</label>
            <input type="email" name="email" required placeholder="alamat@email.com" 
                   class="w-full p-3 bg-white rounded-xl border border-gray-100 shadow-sm outline-none focus:ring-2 focus:ring-[#8B4513] text-xs">
        </div>

        <!-- Input Password -->
        <div>
            <label class="block text-[9px] text-gray-400 font-bold uppercase tracking-wider mb-1 px-1">Password</label>
            <input type="password" name="password" required placeholder="Buat kata sandi" 
                   class="w-full p-3 bg-white rounded-xl border border-gray-100 shadow-sm outline-none focus:ring-2 focus:ring-[#8B4513] text-xs">
        </div>

        <!-- Tombol Submit Pendaftaran -->
        <button type="submit" name="register" class="w-full py-3 mt-4 bg-[#8B4513] text-white rounded-xl font-bold shadow-lg shadow-orange-200 hover:bg-[#5C4033] transition-all text-xs uppercase tracking-wider">
            Daftar Sekarang
        </button>
    </form>

    <!-- Tautan Kembali ke Login -->
    <p class="mt-8 text-xs text-gray-500">
        Sudah punya akun? <a href="login.php" class="text-[#8B4513] font-bold hover:underline">Masuk</a>
    </p>

    <!-- Footer Identitas Kampus -->
    <p class="mt-12 text-[9px] text-gray-400 text-center">© 2026 Maulana Rizqi Ma'rufi - UPN 'Veteran' Yogyakarta</p>
</body>
</html>