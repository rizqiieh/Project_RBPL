<?php
$host = "localhost";
$user = "root";      
$pass = "";          
$db   = "giftshopdb"; 

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("koneksi ke database gagal: " . mysqli_connect_error());
}
?>