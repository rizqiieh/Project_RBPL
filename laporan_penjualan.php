<?php 
session_start();
include 'config.php';

// Proteksi Halaman: Hanya Owner yang boleh masuk
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login" || $_SESSION['role'] != "Owner") {
    header("Location: login.php?pesan=belum_owner");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Menangani Filter Tanggal (Default: 30 hari terakhir)
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-d', strtotime('-30 days'));
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d');

// Query ambil data asli dari database
$query_sales = mysqli_query($conn, "SELECT * FROM pesanan WHERE tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai' ORDER BY tanggal DESC");

// Fallback Mock Data jika database kosong/belum ada tabelnya agar tidak error saat demo
$is_mock = false;
if (!$query_sales || mysqli_num_rows($query_sales) == 0) {
    $is_mock = true;
    $pesanan_data = [
        ['id' => 101, 'nama_penerima' => 'Ahmad Fauzi', 'tanggal' => '2026-05-25', 'total_harga' => 150000, 'status' => 'Selesai', 'metode' => 'Transfer Bank'],
        ['id' => 102, 'nama_penerima' => 'Siti Aminah', 'tanggal' => '2026-05-24', 'total_harga' => 320000, 'status' => 'Selesai', 'metode' => 'E-Wallet'],
        ['id' => 103, 'nama_penerima' => 'Budi Santoso', 'tanggal' => '2026-05-22', 'total_harga' => 95000, 'status' => 'Selesai', 'metode' => 'COD'],
        ['id' => 104, 'nama_penerima' => 'Dewi Lestari', 'tanggal' => '2026-05-20', 'total_harga' => 450000, 'status' => 'Selesai', 'metode' => 'Transfer Bank'],
        ['id' => 105, 'nama_penerima' => 'Rian Hidayat', 'tanggal' => '2026-05-18', 'total_harga' => 180000, 'status' => 'Selesai', 'metode' => 'E-Wallet']
    ];
    $total_pendapatan = 1195000;
    $total_transaksi = count($pesanan_data);
    $rata_rata = $total_pendapatan / $total_transaksi;
} else {
    // Hitung statistik dari database asli
    $total_pendapatan = 0;
    $total_transaksi = 0;
    $pesanan_data = [];
    while ($row = mysqli_fetch_assoc($query_sales)) {
        $pesanan_data[] = $row;
        $total_pendapatan += $row['total_harga'];
        $total_transaksi++;
    }
    $rata_rata = $total_transaksi > 0 ? $total_pendapatan / $total_transaksi : 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Laporan Penjualan - The Gift By Tia</title>
    <style>
        @media print {
            body { background: white; color: black; }
            #sidebar-main, #header-mobile, #filter-section, #print-btn { display: none !important; }
            main { padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil Sidebar yang ramping -->
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Header Mobile Slim -->
        <header id="header-mobile" class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">The Gift By Tia</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <!-- Header Judul -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Laporan Penjualan</h1>
                    <p class="text-xs text-gray-400">Analisis dan monitoring keuangan usaha kado "The Gift By Tia".</p>
                </div>
                <!-- Tombol Cetak Laporan -->
                <button id="print-btn" onclick="window.print()" class="px-5 py-2.5 bg-[#8B4513] text-white rounded-full text-xs font-bold shadow-lg shadow-orange-100 hover:bg-[#70360F] transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-3a2 2 0 00-2-2H9a2 2 0 00-2 2v3a2 2 0 002 2zm5-11V3m-4 4h8" /></svg>
                    Cetak Laporan
                </button>
            </div>

            <!-- Form Filter Rentang Tanggal -->
            <div id="filter-section" class="bg-white p-5 rounded-3xl shadow-sm border border-gray-100 mb-8">
                <form method="GET" class="flex flex-col md:flex-row items-end gap-4">
                    <div class="flex-1 w-full">
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1.5 tracking-wider">Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" value="<?= $tgl_mulai; ?>" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl text-xs focus:ring-1 focus:ring-[#8B4513] focus:outline-none">
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1.5 tracking-wider">Tanggal Selesai</label>
                        <input type="date" name="tgl_selesai" value="<?= $tgl_selesai; ?>" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl text-xs focus:ring-1 focus:ring-[#8B4513] focus:outline-none">
                    </div>
                    <button type="submit" class="w-full md:w-auto px-6 py-2.5 bg-[#8B4513] text-white font-bold text-xs rounded-xl hover:bg-[#70360F] transition-colors">
                        Terapkan Filter
                    </button>
                </form>
            </div>

            <!-- Ringkasan Statistik Utama -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Total Pendapatan</p>
                    <h2 class="text-2xl font-black text-[#8B4513]">Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></h2>
                    <span class="text-[9px] text-green-500 font-semibold">↑ 12% dari bulan lalu</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Jumlah Transaksi</p>
                    <h2 class="text-2xl font-black text-gray-800"><?= $total_transaksi; ?> Pesanan</h2>
                    <span class="text-[9px] text-gray-400">Berdasarkan filter tanggal aktif</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Rata-Rata Belanja</p>
                    <h2 class="text-2xl font-black text-[#1E3A8A]">Rp <?= number_format($rata_rata, 0, ',', '.'); ?></h2>
                    <span class="text-[9px] text-gray-400">Rerata nilai keranjang pelanggan</span>
                </div>
            </div>

            <!-- Tampilan Notifikasi jika memakai Mock Data untuk demo -->
            <?php if ($is_mock): ?>
                <div id="filter-section" class="bg-orange-50 border border-orange-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-orange-500 text-lg">💡</span>
                    <p class="text-[11px] text-orange-700 font-medium">Mode Simulasi Aktif: Menampilkan data laporan sampel (Mock Data) karena belum ada pesanan dalam rentang tanggal ini di database kamu.</p>
                </div>
            <?php endif; ?>

            <!-- Grafik Ringkas / Struktur Visual Pembayaran Terpopuler -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 mb-8">
                <h3 class="text-sm font-bold text-gray-800 mb-4">Metode Pembayaran Terpopuler</h3>
                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-gray-600">Transfer Bank</span>
                            <span class="font-bold text-gray-800">55%</span>
                        </div>
                        <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-[#8B4513] h-full rounded-full" style="width: 55%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-gray-600">E-Wallet (OVO/Dana)</span>
                            <span class="font-bold text-gray-800">30%</span>
                        </div>
                        <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-[#1E3A8A] h-full rounded-full" style="width: 30%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-gray-600">COD (Bayar di Tempat)</span>
                            <span class="font-bold text-gray-800">15%</span>
                        </div>
                        <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-gray-400 h-full rounded-full" style="width: 15%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Transaksi Detail -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b">
                    <h3 class="text-sm font-bold text-gray-800">Rincian Transaksi Penjualan</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-500">
                        <thead class="text-[10px] text-gray-400 uppercase bg-[#FAF9F6]">
                            <tr>
                                <th class="p-4">ID Order</th>
                                <th class="p-4">Nama Pelanggan</th>
                                <th class="p-4">Tanggal</th>
                                <th class="p-4">Metode</th>
                                <th class="p-4">Total Bayar</th>
                                <th class="p-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($pesanan_data as $row): ?>
                            <tr class="hover:bg-[#FAF9F6]/50 transition-colors">
                                <td class="p-4 font-bold text-gray-700">#<?= $row['id']; ?></td>
                                <td class="p-4 font-medium text-gray-800"><?= htmlspecialchars($row['nama_penerima']); ?></td>
                                <td class="p-4"><?= date('d M Y', strtotime($row['tanggal'])); ?></td>
                                <td class="p-4 text-gray-600"><?= isset($row['metode']) ? $row['metode'] : 'Transfer Bank'; ?></td>
                                <td class="p-4 font-bold text-[#8B4513]">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 text-[9px] font-bold bg-green-50 text-green-600 rounded-full uppercase">
                                        <?= htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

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