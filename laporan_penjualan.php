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
$tgl_mulai = isset($_GET['tgl_mulai']) ? mysqli_real_escape_string($conn, $_GET['tgl_mulai']) : date('Y-m-d', strtotime('-30 days'));
$tgl_selesai = isset($_GET['tgl_selesai']) ? mysqli_real_escape_string($conn, $_GET['tgl_selesai']) : date('Y-m-d');

// Query ambil data asli dari database
$query_sales = mysqli_query($conn, "SELECT * FROM pesanan WHERE tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai' ORDER BY tanggal DESC");

// Variabel untuk Statistik Dinamis
$pesanan_data = [];
$total_pendapatan = 0;
$total_transaksi = 0;

// Variabel penampung untuk menghitung Metode Pembayaran Dinamis
$metode_count = [
    'Transfer Bank' => 0,
    'Gopay' => 0,
    'Shopee Pay' => 0,
    'COD' => 0
];

if ($query_sales && mysqli_num_rows($query_sales) > 0) {
    while ($row = mysqli_fetch_assoc($query_sales)) {
        $pesanan_data[] = $row;
        
        // Kita hitung semua pesanan sebagai transaksi (kecuali jika kamu ingin memfilter hanya yang 'Selesai')
        $total_pendapatan += $row['total_harga'];
        $total_transaksi++;
        
        // Menghitung frekuensi metode pembayaran
        $metode = $row['metode'] ?? 'Lainnya';
        if (isset($metode_count[$metode])) {
            $metode_count[$metode]++;
        } elseif ($metode == 'Bank Transfer') {
            $metode_count['Transfer Bank']++; // Normalisasi nama jika berbeda di DB
        } else {
            // Jika ada metode di luar list
            $metode_count[$metode] = 1;
        }
    }
}

// Menghitung Rata-rata dan Persentase Metode Pembayaran
$rata_rata = $total_transaksi > 0 ? $total_pendapatan / $total_transaksi : 0;

$persen_transfer = $total_transaksi > 0 ? round(($metode_count['Transfer Bank'] / $total_transaksi) * 100) : 0;
$persen_gopay = $total_transaksi > 0 ? round(($metode_count['Gopay'] / $total_transaksi) * 100) : 0;
$persen_cod = $total_transaksi > 0 ? round(($metode_count['COD'] / $total_transaksi) * 100) : 0;
$persen_shopee = $total_transaksi > 0 ? round(($metode_count['Shopee Pay'] / $total_transaksi) * 100) : 0;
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
                        <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($tgl_mulai); ?>" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl text-xs focus:ring-1 focus:ring-[#8B4513] focus:outline-none">
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-[10px] text-gray-400 font-bold uppercase mb-1.5 tracking-wider">Tanggal Selesai</label>
                        <input type="date" name="tgl_selesai" value="<?= htmlspecialchars($tgl_selesai); ?>" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl text-xs focus:ring-1 focus:ring-[#8B4513] focus:outline-none">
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
                    <span class="text-[9px] text-gray-400 font-semibold">Berdasarkan filter tanggal aktif</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Jumlah Transaksi</p>
                    <h2 class="text-2xl font-black text-gray-800"><?= $total_transaksi; ?> Pesanan</h2>
                    <span class="text-[9px] text-gray-400">Total pesanan riil</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Rata-Rata Belanja</p>
                    <h2 class="text-2xl font-black text-[#1E3A8A]">Rp <?= number_format($rata_rata, 0, ',', '.'); ?></h2>
                    <span class="text-[9px] text-gray-400">Rerata nilai keranjang pelanggan</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                <!-- Grafik Ringkas Visual Pembayaran Terpopuler -->
                <div class="lg:col-span-1 bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <h3 class="text-sm font-bold text-gray-800 mb-4">Statistik Metode Bayar</h3>
                    <div class="space-y-4">
                        <!-- Transfer Bank -->
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-gray-600">Transfer Bank</span>
                                <span class="font-bold text-gray-800"><?= $persen_transfer; ?>%</span>
                            </div>
                            <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-[#8B4513] h-full rounded-full transition-all duration-1000" style="width: <?= $persen_transfer; ?>%"></div>
                            </div>
                        </div>
                        <!-- Gopay -->
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-gray-600">Gopay</span>
                                <span class="font-bold text-gray-800"><?= $persen_gopay; ?>%</span>
                            </div>
                            <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-[#1E3A8A] h-full rounded-full transition-all duration-1000" style="width: <?= $persen_gopay; ?>%"></div>
                            </div>
                        </div>
                        <!-- Shopee Pay -->
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-gray-600">Shopee Pay</span>
                                <span class="font-bold text-gray-800"><?= $persen_shopee; ?>%</span>
                            </div>
                            <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-orange-500 h-full rounded-full transition-all duration-1000" style="width: <?= $persen_shopee; ?>%"></div>
                            </div>
                        </div>
                        <!-- COD -->
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-gray-600">COD (Di Tempat)</span>
                                <span class="font-bold text-gray-800"><?= $persen_cod; ?>%</span>
                            </div>
                            <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-green-600 h-full rounded-full transition-all duration-1000" style="width: <?= $persen_cod; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Transaksi Detail -->
                <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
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
                                <?php if (count($pesanan_data) > 0): ?>
                                    <?php foreach ($pesanan_data as $row): ?>
                                    <tr class="hover:bg-[#FAF9F6]/50 transition-colors">
                                        <td class="p-4 font-bold text-gray-700">#<?= htmlspecialchars($row['id']); ?></td>
                                        <td class="p-4 font-medium text-gray-800"><?= htmlspecialchars($row['nama_penerima']); ?></td>
                                        <td class="p-4"><?= date('d M Y', strtotime($row['tanggal'])); ?></td>
                                        <td class="p-4 text-gray-600"><?= htmlspecialchars($row['metode'] ?? '-'); ?></td>
                                        <td class="p-4 font-bold text-[#8B4513]">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                        <td class="p-4">
                                            <?php 
                                            // Pengaturan Warna Dinamis berdasarkan Status Pesanan
                                            $status = $row['status'] ?? '';
                                            $bg_color = "bg-gray-50"; $text_color = "text-gray-600";
                                            if (strpos($status, 'Menunggu Pembayaran') !== false) { $bg_color = "bg-red-50"; $text_color = "text-red-500"; }
                                            elseif (strpos($status, 'Verifikasi') !== false) { $bg_color = "bg-blue-50"; $text_color = "text-blue-600"; }
                                            elseif (strpos($status, 'Diproses') !== false || strpos($status, 'Produksi') !== false) { $bg_color = "bg-amber-50"; $text_color = "text-amber-600"; }
                                            elseif (strpos($status, 'Selesai') !== false || strpos($status, 'Terkirim') !== false) { $bg_color = "bg-green-50"; $text_color = "text-green-600"; }
                                            ?>
                                            <span class="px-2.5 py-1 text-[9px] font-bold <?= $bg_color . ' ' . $text_color; ?> rounded-full uppercase text-center block max-w-max">
                                                <?= htmlspecialchars($status); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-gray-400">
                                            Belum ada data transaksi pada rentang tanggal tersebut.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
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