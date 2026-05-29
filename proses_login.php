<?php
session_start();
include 'config.php';

$username = mysqli_real_escape_string($conn, $_POST['username']);
$password = mysqli_real_escape_string($conn, $_POST['password']);

$query = mysqli_query($conn, "SELECT * FROM users WHERE (username='$username' OR email='$username') AND password='$password'");

if (mysqli_num_rows($query) > 0) {
    $data = mysqli_fetch_assoc($query);
    $_SESSION['username'] = $data['username'];
    $_SESSION['role']     = $data['role']; // Mengambil 'Owner', 'Admin', dll.
    $_SESSION['status']   = "login";

    // Pengalihan otomatis (Opsional jika ingin dashboard terpisah)
    header("Location: index.php");
} else {
    header("Location: login.php?pesan=gagal");
}
?>