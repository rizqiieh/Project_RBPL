<?php
$host = "localhost";
$user = "root";      // Default user XAMPP
$pass = "";          // Default password XAMPP (kosong)
$db   = "giftshopdb"; // Nama database yang kamu buat tadi

$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi, buat jaga-jaga kalau XAMPP belum nyala
if (!$conn) {
    die("koneksi ke database gagal: " . mysqli_connect_error());
}
?>