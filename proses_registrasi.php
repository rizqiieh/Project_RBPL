<?php
// 1. Mulai session dan hubungkan ke database
session_start();
include 'config.php';

// 2. Tangkap data dari form register.php
// Gunakan mysqli_real_escape_string untuk keamanan (mencegah SQL Injection)
$nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
$username     = mysqli_real_escape_string($conn, $_POST['username']);
$email        = mysqli_real_escape_string($conn, $_POST['email']);
$password     = mysqli_real_escape_string($conn, $_POST['password']);

// 3. Cek apakah username atau email sudah pernah terdaftar sebelumnya
$cek_user = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' OR email='$email'");

if (mysqli_num_rows($cek_user) > 0) {
    // Jika sudah ada, kembalikan ke register dengan pesan error
    header("Location: register.php?pesan=duplikat");
} else {
    // 4. Jika belum ada, masukkan data ke tabel users
    // PERHATIKAN: 'Pelanggan' kita tulis langsung di query agar tidak bisa diubah oleh user
    $query = "INSERT INTO users (username, email, password, role, nama_lengkap) 
              VALUES ('$username', '$email', '$password', 'Pelanggan', '$nama_lengkap')";
    
    $simpan = mysqli_query($conn, $query);

    if ($simpan) {
        // Jika berhasil, arahkan ke login dengan pesan sukses
        header("Location: login.php?pesan=berhasil_regis");
    } else {
        // Jika gagal karena error database
        echo "Gagal mendaftar: " . mysqli_error($conn);
    }
}
?>