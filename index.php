<?php 
session_start();
include 'config.php';

// Proteksi Halaman
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id']) ? $_SESSION['id'] : 0);

// Filter Status dari URL (Default: Baru)
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'Baru';

// Logika Pemilahan Data Berdasarkan Tab Status
$where_clause = "";
if ($status_filter == 'Baru') {
    // Pesanan baru masuk, belum disentuh tim produksi
    $where_clause = "pesanan.status IN ('Menunggu Pembayaran', 'Menunggu Verifikasi')";
} elseif ($status_filter == 'Berlangsung') {
    // Pesanan sedang dikerjakan tim produksi atau sedang dibawa kurir
    $where_clause = "pesanan.status IN ('Pembayaran Terverifikasi', 'Diproses', 'Dikirim')";
} elseif ($status_filter == 'Selesai') {
    // Pesanan sudah sampai di tangan pelanggan
    $where_clause = "pesanan.status = 'Selesai'";
}

// FILTER KEAMANAN PENTING: 
// Jika yang login adalah Pelanggan, JANGAN tampilkan pesanan orang lain!
if ($role == 'Pelanggan') {
    $where_clause .= " AND pesanan.user_id = '$user_id'";
}

// Ambil data dari database
$query = "SELECT pesanan.*, produk.nama_produk 
          FROM pesanan 
          LEFT JOIN produk ON pesanan.produk_id = produk.id 
          WHERE $where_clause 
          ORDER BY pesanan.tanggal DESC, pesanan.id DESC";

$pesanan_list = [];
$result = mysqli_query($conn, $query);
if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $pesanan_list[] = $row;
    }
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
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil Sidebar -->
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        <!-- Header Mobile -->
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">The Gift By Tia</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-3xl mx-auto">
            <!-- Ucapan Selamat Datang Dinamis -->
            <div class="mb-8">
                <h1 class="text-2xl font-black text-gray-800 tracking-tight">Halo, <?= htmlspecialchars($username); ?>!</h1>
                <p class="text-xs text-gray-400 mt-1">Kamu sedang melihat pantauan pesanan berstatus <span class="font-bold text-[#8B4513]"><?= htmlspecialchars($status_filter); ?></span>.</p>
            </div>

            <!-- Tab Navigasi Status (Pills) -->
            <div class="flex gap-3 mb-8 overflow-x-auto pb-2 hide-scrollbar">
                <a href="?status=Baru" class="px-5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition-all shadow-sm <?= $status_filter == 'Baru' ? 'bg-[#8B4513] text-white' : 'bg-white text-gray-400 border border-gray-100 hover:bg-gray-50' ?>">
                    Baru Masuk
                </a>
                <a href="?status=Berlangsung" class="px-5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition-all shadow-sm <?= $status_filter == 'Berlangsung' ? 'bg-[#8B4513] text-white' : 'bg-white text-gray-400 border border-gray-100 hover:bg-gray-50' ?>">
                    Sedang Berlangsung
                </a>
                <a href="?status=Selesai" class="px-5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition-all shadow-sm <?= $status_filter == 'Selesai' ? 'bg-[#8B4513] text-white' : 'bg-white text-gray-400 border border-gray-100 hover:bg-gray-50' ?>">
                    Selesai
                </a>
            </div>

            <!-- Area Daftar Pesanan -->
            <div class="space-y-4">
                <?php if (count($pesanan_list) > 0): ?>
                    <?php foreach ($pesanan_list as $row): ?>
                        <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 hover:shadow-md transition-shadow">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-wider">#<?= htmlspecialchars($row['id']); ?></span>
                                    
                                    <?php 
                                    // Pewarnaan Badge Status Otomatis
                                    $status = $row['status'];
                                    $badge_color = "bg-gray-100 text-gray-600";
                                    if (in_array($status, ['Menunggu Pembayaran', 'Menunggu Verifikasi'])) $badge_color = "bg-red-50 text-red-500";
                                    elseif (in_array($status, ['Pembayaran Terverifikasi', 'Diproses', 'Dikirim'])) $badge_color = "bg-blue-50 text-blue-600";
                                    elseif ($status == 'Selesai') $badge_color = "bg-green-50 text-green-600";
                                    ?>
                                    <span class="px-2 py-0.5 text-[8px] font-bold <?= $badge_color; ?> rounded-md uppercase">
                                        <?= htmlspecialchars($status); ?>
                                    </span>
                                </div>
                                
                                <h4 class="font-bold text-gray-800 text-sm"><?= htmlspecialchars($row['nama_produk'] ?? 'Produk Custom'); ?></h4>
                                
                                <?php if ($role != 'Pelanggan'): ?>
                                    <p class="text-[10px] text-gray-500 mt-1">Penerima: <strong class="text-gray-700"><?= htmlspecialchars($row['nama_penerima']); ?></strong></p>
                                <?php endif; ?>
                                
                                <p class="text-[9px] text-gray-400 mt-1.5">Dipesan pada: <?= date('d M Y', strtotime($row['tanggal'])); ?></p>
                            </div>
                            
                            <div class="text-left sm:text-right w-full sm:w-auto border-t border-gray-50 sm:border-0 pt-3 sm:pt-0">
                                <p class="text-[9px] text-gray-400 uppercase font-bold mb-1">Total Tagihan</p>
                                <p class="font-black text-[#8B4513]">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Tampilan Jika Kosong -->
                    <div class="text-center py-20 bg-white rounded-3xl border border-gray-100 shadow-sm flex flex-col items-center justify-center">
                        <div class="w-16 h-16 bg-gray-50 text-gray-300 rounded-full flex items-center justify-center text-3xl mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-800 mb-1">Belum Ada Data</h3>
                        <p class="text-xs text-gray-400 max-w-[200px] leading-relaxed">Belum ada pesanan dengan status <span class="font-bold text-[#8B4513]"><?= htmlspecialchars($status_filter); ?></span> saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Script Kontrol Sidebar -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });
    </script>
</body>
</html>