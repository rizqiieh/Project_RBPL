<?php
// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$role = $_SESSION['role'];
?>

<!-- Menyesuaikan lebar sidebar agar presisi dan elegan (w-52) -->
<div id="sidebar-main" class="fixed lg:static inset-y-0 left-0 z-50 w-52 bg-white h-screen shadow-2xl lg:shadow-none flex flex-col border-r border-gray-100 font-serif transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
    
    <!-- Header Sidebar -->
    <div class="p-5 border-b flex justify-between items-center bg-white">
        <div>
            <h2 class="text-sm font-bold text-[#8B4513] leading-tight">The Gift By Tia</h2>
            <p class="text-[7px] text-gray-400 uppercase tracking-widest"><?= $role; ?> Dashboard</p>
        </div>
        <!-- Tombol Close (Hanya Mobile) -->
        <button id="close-sidebar" class="lg:hidden text-gray-300 hover:text-[#8B4513] transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>

    <!-- Navigasi Menu -->
    <nav class="flex-1 p-3 space-y-1.5 text-gray-600 text-[11px] overflow-y-auto">
        <a href="index.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] hover:text-[#8B4513] rounded-xl transition-all duration-200">
            <span>Dashboard</span>
        </a>

        <?php if($role == 'Owner'): ?>
            <!-- Menu Laporan khusus Owner -->
            <div class="pt-4 pb-1 text-[8px] font-bold text-gray-400 uppercase tracking-widest px-3">Laporan</div>
            <a href="laporan_penjualan.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Kelola Penjualan</a>
            <a href="evaluasi.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Kelola Evaluasi</a>
            <!-- Bagian SISTEM (Kelola Akun & Pengaturan Toko) TELAH DIHAPUS karena Owner tidak memiliki hak akses ini -->
        <?php endif; ?>

        <?php if($role == 'Admin'): ?>
            <a href="pembayaran.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Notifikasi Bayar</a>
            <a href="stok.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Manajemen Stok</a>
        <?php endif; ?>

        <?php if($role == 'Tim Produksi'): ?>
            <a href="pesanan.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Proses Pesanan</a>
        <?php endif; ?>

        <?php if($role == 'Jasa Pengiriman'): ?>
            <a href="pengiriman.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Input Bukti Kirim</a>
        <?php endif; ?>

        <?php if($role == 'Pelanggan'): ?>
            <a href="katalog.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Katalog Produk</a>
            <a href="my_orders.php" class="flex items-center gap-2.5 px-3 py-3 hover:bg-[#FDF5E6] rounded-xl transition-all">Pesanan Saya</a>
        <?php endif; ?>
    </nav>

    <!-- Footer Sidebar -->
    <div class="p-4 border-t bg-gray-50/30">
        <a href="logout.php" class="flex justify-center py-2 text-red-500 hover:bg-red-50 rounded-xl transition-all text-[9px] font-bold uppercase tracking-widest">
            Keluar
        </a>
    </div>
</div>