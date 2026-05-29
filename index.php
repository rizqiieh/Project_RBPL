<?php 
session_start();

// 1. Hubungkan ke database (Pastikan config.php mendefinisikan variabel $conn)
include 'config.php';

// 2. Proteksi Halaman: Pastikan user sudah login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

// 3. Ambil data dari session dengan aman
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'User';
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';

// 4. Ambil status dari URL, default-nya adalah 'Baru'
$status_aktif = isset($_GET['status']) ? $_GET['status'] : 'Baru';

// 5. Query Pesanan (Gunakan $conn, bukan $db)
// mysqli_query membutuhkan koneksi ($conn) sebagai argumen pertama
$query_pesanan = mysqli_query($conn, "SELECT * FROM pesanan WHERE status = '$status_aktif' ORDER BY id DESC");

// Cek jika query gagal (Opsional untuk debugging)
if (!$query_pesanan) {
    die("Query Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Dashboard - The Gift By Tia</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen overflow-x-hidden text-gray-800">

    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Header Mobile Slim -->
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">The Gift By Tia</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full">
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Halo, <?= htmlspecialchars($username); ?>!</h1>
                <p class="text-xs text-gray-400">Kamu sedang melihat pesanan berstatus <span class="font-bold text-[#8B4513]"><?= htmlspecialchars($status_aktif); ?></span>.</p>
            </div>

            <!-- Kartu Statistik -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                <?php if($role == 'Owner' || $role == 'Admin'): ?>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Total Pendapatan</p>
                    <h2 class="text-2xl font-black text-[#8B4513]">Rp 2.500.000</h2>
                </div>
                <?php endif; ?>

                <?php if($role != 'Pelanggan' && $role != 'Jasa Pengiriman'): ?>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Total Transaksi</p>
                    <h2 class="text-2xl font-black text-[#1E3A8A]">42 Pesanan</h2>
                </div>
                <?php endif; ?>
            </div>

            <!-- TAB FILTER -->
            <div class="flex gap-3 mb-8 overflow-x-auto pb-2 no-scrollbar">
                <a href="index.php?status=Baru" 
                   class="px-6 py-2 rounded-full text-xs font-bold transition-all <?= $status_aktif == 'Baru' ? 'bg-[#8B4513] text-white shadow-lg shadow-orange-200' : 'bg-white border border-gray-100 text-gray-400 hover:bg-gray-50' ?>">
                    Baru
                </a>
                <a href="index.php?status=Berlangsung" 
                   class="px-6 py-2 rounded-full text-xs font-bold transition-all <?= $status_aktif == 'Berlangsung' ? 'bg-[#8B4513] text-white shadow-lg shadow-orange-200' : 'bg-white border border-gray-100 text-gray-400 hover:bg-gray-50' ?>">
                    Berlangsung
                </a>
                <a href="index.php?status=Selesai" 
                   class="px-6 py-2 rounded-full text-xs font-bold transition-all <?= $status_aktif == 'Selesai' ? 'bg-[#8B4513] text-white shadow-lg shadow-orange-200' : 'bg-white border border-gray-100 text-gray-400 hover:bg-gray-50' ?>">
                    Selesai
                </a>
            </div>

            <!-- DAFTAR PESANAN -->
            <div class="space-y-4">
                <?php if(mysqli_num_rows($query_pesanan) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($query_pesanan)): ?>
                        <div class="bg-white p-5 rounded-3xl shadow-sm border border-gray-50 flex justify-between items-center hover:shadow-md transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-orange-50 rounded-2xl flex items-center justify-center text-[#8B4513]">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </div>
                                <div>
                                    <h4 class="font-bold text-sm text-gray-800">Order #<?= $row['id']; ?></h4>
                                    <p class="text-[10px] text-gray-400"><?= htmlspecialchars($row['nama_penerima']); ?> - <?= $row['tanggal']; ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-[#8B4513] text-xs">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></p>
                                <span class="text-[8px] px-2 py-1 bg-orange-100 text-[#8B4513] rounded-full font-bold uppercase"><?= htmlspecialchars($row['status']); ?></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-10">
                        <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <p class="text-xs text-gray-400">Belum ada pesanan dengan status <br><span class="font-bold"><?= htmlspecialchars($status_aktif); ?></span>.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        const btn = document.getElementById('hamburger-btn');
        const closeBtn = document.getElementById('close-sidebar');
        const sidebar = document.getElementById('sidebar-main');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');
        if(closeBtn) closeBtn.onclick = () => sidebar.classList.add('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });
    </script>

    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</body>
</html>