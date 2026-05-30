<?php
session_start();
include 'config.php';

// Proteksi Halaman: Hanya Tim Produksi, Admin, atau Owner yang boleh masuk
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}
// (Opsional) Jika kamu punya role spesifik untuk produksi, bisa ditambahkan filter role di sini

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// --- PROSES AKSI TIM PRODUKSI ---

// 1. Aksi: Mulai Produksi
if (isset($_POST['mulai_produksi'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    // Update status internal ke 'Sedang Diproduksi' dan status pelanggan ke 'Diproses'
    mysqli_query($conn, "UPDATE pesanan SET status_proses = 'Sedang Diproduksi', status = 'Diproses' WHERE id = '$order_id'");
    header("Location: pesanan.php?tab=sedang_diproduksi&pesan=mulai_sukses");
    exit();
}

// 2. Aksi: Selesai Produksi (Siap Kirim)
if (isset($_POST['selesai_produksi'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    // Update status internal ke 'Selesai Diproduksi' dan status pelanggan otomatis menjadi 'Dikirim'
    mysqli_query($conn, "UPDATE pesanan SET status_proses = 'Selesai Diproduksi', status = 'Dikirim' WHERE id = '$order_id'");
    header("Location: pesanan.php?tab=selesai&pesan=selesai_sukses");
    exit();
}

// --- PENGATURAN TAB AKTIF & AMBIL DATA DARI DATABASE ---
$tab_aktif = isset($_GET['tab']) ? $_GET['tab'] : 'perlu_diproses';

// Menentukan filter query berdasarkan tab yang diklik
$filter_status = "Perlu Diproses"; // Default
if ($tab_aktif == 'sedang_diproduksi') {
    $filter_status = "Sedang Diproduksi";
} elseif ($tab_aktif == 'selesai') {
    $filter_status = "Selesai Diproduksi";
}

// Mengambil data pesanan yang sesuai dengan tab aktif, di-join dengan tabel produk untuk nama produknya
$query_produksi = mysqli_query($conn, "SELECT pesanan.*, produk.nama_produk 
                                       FROM pesanan 
                                       LEFT JOIN produk ON pesanan.produk_id = produk.id 
                                       WHERE pesanan.status_proses = '$filter_status' 
                                       ORDER BY pesanan.tanggal ASC, pesanan.id ASC"); // ASC agar yang pesan duluan dikerjakan duluan

$antrean_list = [];
if ($query_produksi && mysqli_num_rows($query_produksi) > 0) {
    while ($row = mysqli_fetch_assoc($query_produksi)) {
        $antrean_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Tim Produksi - The Gift By Tia</title>
    <style>
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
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
             <span class="font-bold text-[#8B4513] text-sm">Tim Produksi</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-4xl mx-auto">
            <!-- Judul Halaman -->
            <div class="mb-6">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Alur Kerja Produksi & Kemasan</h1>
                <p class="text-xs text-gray-400 mt-1">Pantau dan kelola pembuatan kado kustomisasi sesuai permintaan pelanggan.</p>
            </div>

            <!-- Notifikasi Aksi -->
            <?php if (isset($_GET['pesan'])): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">
                        <?php 
                        if ($_GET['pesan'] == 'mulai_sukses') echo "Pesanan berhasil dipindahkan ke tahap produksi!";
                        elseif ($_GET['pesan'] == 'selesai_sukses') echo "Kerja bagus! Kado telah selesai dikemas dan siap untuk dikirim kurir.";
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Navigasi Tab -->
            <div class="flex border-b border-gray-200 mb-6 overflow-x-auto hide-scrollbar">
                <a href="pesanan.php?tab=perlu_diproses" class="px-4 py-3 text-xs font-bold whitespace-nowrap transition-colors <?= $tab_aktif == 'perlu_diproses' ? 'text-[#8B4513] border-b-2 border-[#8B4513]' : 'text-gray-400 hover:text-gray-600' ?>">
                    Perlu Diproses (Antrean)
                </a>
                <a href="pesanan.php?tab=sedang_diproduksi" class="px-4 py-3 text-xs font-bold whitespace-nowrap transition-colors <?= $tab_aktif == 'sedang_diproduksi' ? 'text-orange-500 border-b-2 border-orange-500' : 'text-gray-400 hover:text-gray-600' ?>">
                    Sedang Diproduksi
                </a>
                <a href="pesanan.php?tab=selesai" class="px-4 py-3 text-xs font-bold whitespace-nowrap transition-colors <?= $tab_aktif == 'selesai' ? 'text-green-600 border-b-2 border-green-600' : 'text-gray-400 hover:text-gray-600' ?>">
                    Selesai Diproduksi
                </a>
            </div>

            <!-- Area Daftar Pesanan (Card Layout) -->
            <div class="space-y-6">
                <?php if (count($antrean_list) > 0): ?>
                    <?php foreach ($antrean_list as $row): ?>
                        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                            
                            <!-- Header Info Card -->
                            <div class="flex justify-between items-start mb-4 border-b border-gray-50 pb-4">
                                <div>
                                    <span class="text-[9px] font-bold text-orange-600 uppercase tracking-wider bg-orange-50 px-2.5 py-1 rounded-md">ID: <?= htmlspecialchars($row['id']); ?></span>
                                    <h3 class="font-bold text-gray-800 mt-2 text-sm"><?= htmlspecialchars($row['nama_produk'] ?? 'Produk Custom'); ?></h3>
                                    <p class="text-[10px] text-gray-400 mt-1">
                                        Penerima: <span class="font-bold text-gray-600"><?= htmlspecialchars($row['nama_penerima']); ?></span> | 
                                        Masuk: <?= date('d M Y', strtotime($row['tanggal'])); ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="text-[9px] text-gray-400 uppercase font-bold block mb-1">Status Operasional</span>
                                    <?php
                                    // Warna dinamis untuk status operasional
                                    $color_class = "text-red-500";
                                    if ($row['status_proses'] == 'Sedang Diproduksi') $color_class = "text-orange-500";
                                    if ($row['status_proses'] == 'Selesai Diproduksi') $color_class = "text-green-500";
                                    ?>
                                    <span class="text-[10px] font-black <?= $color_class; ?> uppercase tracking-wider bg-gray-50 px-2 py-1 rounded">
                                        <?= htmlspecialchars($row['status_proses']); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Area Catatan Kustomisasi (Briefing Produksi) -->
                            <div class="bg-[#FAF9F6] p-4 rounded-2xl mb-4 border border-orange-100/30">
                                <h4 class="text-[9px] font-bold text-[#8B4513] uppercase mb-2 flex items-center gap-1.5">
                                    <span></span> Catatan Kustomisasi Pelanggan
                                </h4>
                                <p class="text-xs text-gray-700 leading-relaxed whitespace-pre-wrap"><?= htmlspecialchars($row['catatan'] ?: 'Tidak ada catatan atau permintaan khusus dari pelanggan.'); ?></p>
                            </div>

                            <!-- Area Tombol Aksi -->
                            <div class="flex justify-end">
                                <?php if ($row['status_proses'] == 'Perlu Diproses'): ?>
                                    <form action="pesanan.php" method="POST">
                                        <input type="hidden" name="order_id" value="<?= $row['id']; ?>">
                                        <button type="submit" name="mulai_produksi" class="px-6 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl shadow-lg shadow-orange-100 transition-all flex items-center gap-2">
                                            Mulai Produksi
                                        </button>
                                    </form>
                                <?php elseif ($row['status_proses'] == 'Sedang Diproduksi'): ?>
                                    <form action="pesanan.php" method="POST">
                                        <input type="hidden" name="order_id" value="<?= $row['id']; ?>">
                                        <button type="submit" name="selesai_produksi" class="px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold rounded-xl shadow-lg shadow-orange-100 transition-all flex items-center gap-2">
                                            ✓ Selesai & Siap Kirim
                                        </button>
                                    </form>
                                <?php elseif ($row['status_proses'] == 'Selesai Diproduksi'): ?>
                                    <div class="px-6 py-2 bg-green-50 border border-green-100 text-green-600 text-xs font-bold rounded-xl flex items-center gap-2 cursor-default">
                                        <span>📦</span> Sudah Diserahkan ke Kurir
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Tampilan Kosong (Empty State) -->
                    <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm">
                        <span class="text-5xl block mb-4">✨</span>
                        <h3 class="text-sm font-bold text-gray-800 mb-1">Antrean Kosong</h3>
                        <p class="text-xs text-gray-400">Tidak ada kado yang perlu dikerjakan pada tab ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Script Hamburger Menu -->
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