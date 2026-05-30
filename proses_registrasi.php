<?php
session_start();
include 'config.php';

$nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
$username     = mysqli_real_escape_string($conn, $_POST['username']);
$email        = mysqli_real_escape_string($conn, $_POST['email']);
$password     = mysqli_real_escape_string($conn, $_POST['password']);

$cek_user = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' OR email='$email'");

if (mysqli_num_rows($cek_user) > 0) {
    header("Location: register.php?pesan=duplikat");
} else {
    
    $query = "INSERT INTO users (username, email, password, role, nama_lengkap) 
              VALUES ('$username', '$email', '$password', 'Pelanggan', '$nama_lengkap')";
    
    $simpan = mysqli_query($conn, $query);

    if ($simpan) {
        header("Location: login.php?pesan=berhasil_regis");
    } else {
        echo "Gagal mendaftar: " . mysqli_error($conn);
    }
}
?>