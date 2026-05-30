<?php
session_start();
include 'config.php';

// Pastikan user sudah login sebelum memesan
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['submit_pesan'])) {
    $user_id = $_SESSION['user_id']; // Mengambil ID pengguna yang sedang aktif
    $produk_id = $_POST['produk_id'];
    $total_harga = $_POST['total_harga'];
    $tanggal = date('Y-m-d H:i:s');
    $status = 'Menunggu Pembayaran';
    
    // Membuat ID pesanan unik otomatis, misal: ORD-20260530XXXX
    $id_pesanan = "ORD-" . date('dmY') . rand(1000, 9999);

    // Query untuk memasukkan data pesanan baru secara dinamis
    $query_insert = "INSERT INTO pesanan (id, user_id, produk_id, total_harga, status, tanggal) 
                     VALUES ('$id_pesanan', '$user_id', '$produk_id', '$total_harga', '$status', '$tanggal')";
    
    if (mysqli_query($conn, $query_insert)) {
        // Jika berhasil, langsung lempar user ke halaman riwayat pesanan
        header("Location: my_orders.php");
        exit();
    } else {
        echo "Gagal membuat pesanan: " . mysqli_error($conn);
    }
}
?>