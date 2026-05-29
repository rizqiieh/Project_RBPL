<?php
// Memulai session
session_start();

// Menghapus semua variabel session
session_unset();

// Menghancurkan session
session_destroy();

// Mengarahkan kembali ke halaman login (Figma Hal. 12)
header("Location: login.php");
exit();
?>