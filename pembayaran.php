<?php 
session_start();
include 'config.php';

// Proteksi Halaman: Hanya Admin atau Owner yang memiliki hak akses
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login" || ($_SESSION['role'] != "Admin" && $_SESSION['role'] != "Owner")) {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// PENANGANAN AKSI: Ketika Admin mengklik tombol verifikasi (OK)
if (isset($_POST['verifikasi_pembayaran'])) {
    $order_id = $_POST['order_id'];
    
    // Cek apakah data ini berasal dari simulasi mock data atau database nyata
    if (isset($_SESSION['mock_pembayaran_aktif']) && isset($_SESSION['mock_pembayaran_aktif'][$order_id])) {
        // Hapus dari daftar tunggu simulasi session
        unset($_SESSION['mock_pembayaran_aktif'][$order_id]);
        header("Location: pembayaran.php?pesan=verifikasi_sukses");
        exit();
    } else {
        // Update database nyata: Ubah status pesanan menjadi 'Pembayaran Terverifikasi'
        // dan ubah status proses pembuatan menjadi 'Perlu Diproses'
        $update = mysqli_query($conn, "UPDATE pesanan SET status = 'Pembayaran Terverifikasi', status_proses = 'Perlu Diproses' WHERE id = '$order_id'");
        if ($update) {
            header("Location: pembayaran.php?pesan=verifikasi_sukses");
            exit();
        }
    }
}

// Ambil data pesanan yang statusnya 'Menunggu Pembayaran' atau 'Pembayaran Terverifikasi' (opsional)
$query_pembayaran = mysqli_query($conn, "SELECT * FROM pesanan WHERE status = 'Menunggu Pembayaran' ORDER BY tanggal DESC");

$is_mock = false;
$pembayaran_list = [];

if (!$query_pembayaran || mysqli_num_rows($query_pembayaran) == 0) {
    $is_mock = true;
    
    // Inisialisasi mock data di session agar bisa disimulasikan hilang/terhapus saat dikonfirmasi
    if (!isset($_SESSION['mock_pembayaran_aktif'])) {
        $_SESSION['mock_pembayaran_aktif'] = [
            'ORD-081215003121' => [
                'id' => 'ORD-081215003121',
                'customer' => 'Maulana Rizqi',
                'tanggal' => '2026-05-27',
                'total' => 76000,
                'bukti_pembayaran' => 'bukti_transfer_maulana.png'
            ],
            'ORD-081215003555' => [
                'id' => 'ORD-081215003555',
                'customer' => 'Budi Utomo',
                'tanggal' => '2026-05-26',
                'total' => 45000,
                'bukti_pembayaran' => ''
            ]
        ];
    }
    $pembayaran_list = $_SESSION['mock_pembayaran_aktif'];
} else {
    // Membaca data nyata dari database MySQL
    while ($row = mysqli_fetch_assoc($query_pembayaran)) {
        $pembayaran_list[$row['id']] = [
            'id' => $row['id'],
            'customer' => $row['nama_penerima'],
            'tanggal' => $row['tanggal'],
            'total' => $row['total_harga'],
            'bukti_pembayaran' => $row['bukti_pembayaran']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Notifikasi Pembayaran - The Gift By Tia</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil sidebar modular yang ramping -->
    <?php include 'sidebar.php'; ?>

    <!-- Area Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Header Mobile Slim -->
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">The Gift By Tia</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <!-- Header Judul -->
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Notifikasi Pembayaran</h1>
                <p class="text-xs text-gray-400">Kelola data dan konten aplikasi &gt; Verifikasi bukti transfer pelanggan secara real-time.</p>
            </div>

            <!-- Notifikasi Toast Berhasil Verifikasi -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'verifikasi_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">Pembayaran pesanan berhasil diverifikasi! Status pesanan kini diupdate ke produksi.</p>
                </div>
            <?php endif; ?>

            <!-- Banners Mode Simulasi jika database pesanan kosong -->
            <?php if ($is_mock): ?>
                <div class="bg-blue-50 border border-blue-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-blue-500 text-lg">💡</span>
                    <p class="text-[11px] text-blue-700 font-medium">Mode Simulasi Aktif: Menampilkan ulasan bukti bayar sampel karena antrean verifikasi pembayaran nyata kamu masih kosong.</p>
                </div>
            <?php endif; ?>

            <!-- Daftar Tunggu Verifikasi (Figma Hal 28) -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b bg-gray-50/50">
                    <h3 class="text-sm font-bold text-gray-800">Daftar Tunggu Verifikasi</h3>
                </div>
                
                <div class="divide-y divide-gray-100">
                    <?php if (count($pembayaran_list) > 0): ?>
                        <?php foreach ($pembayaran_list as $pay): ?>
                        <div onclick="openPaymentModal('<?= $pay['id']; ?>', '<?= htmlspecialchars($pay['customer']); ?>', '<?= date('d F Y', strtotime($pay['tanggal'])); ?>', '<?= number_format($pay['total'], 0, ',', '.'); ?>', '<?= htmlspecialchars($pay['bukti_pembayaran']); ?>')" 
                             class="p-5 flex items-center justify-between hover:bg-gray-50/70 transition-all cursor-pointer group">
                            
                            <div class="flex gap-4 items-center">
                                <div class="w-10 h-10 bg-[#FAF9F6] text-[#8B4513] rounded-xl flex items-center justify-center group-hover:scale-105 transition-transform">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                </div>
                                <div>
                                    <h4 class="font-bold text-sm text-gray-800">#<?= $pay['id']; ?></h4>
                                    <p class="text-[10px] text-gray-400">Dari: <span class="text-gray-600 font-semibold"><?= htmlspecialchars($pay['customer']); ?></span> | <?= date('d F Y', strtotime($pay['tanggal'])); ?></p>
                                </div>
                            </div>
                            
                            <span class="px-3 py-1 bg-amber-50 text-[#8B4513] text-[9px] font-bold rounded-full uppercase tracking-wider">
                                Menunggu Verifikasi
                            </span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- State jika kosong -->
                        <div class="p-12 text-center text-gray-400">
                            <div class="w-16 h-16 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-4 font-black">
                                ✓
                            </div>
                            <p class="text-xs font-bold">Semua Bersih!</p>
                            <p class="text-[10px] text-gray-400 mt-1">Tidak ada bukti pembayaran baru yang mengantre untuk diverifikasi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Detail Pembayaran (Figma Hal. 29) -->
    <div id="paymentModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl overflow-hidden border border-gray-100 animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b bg-[#FAF9F6] flex justify-between items-center">
                <h3 class="font-bold text-gray-800 text-sm">Detail Konfirmasi Bukti</h3>
                <button onclick="closePaymentModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
            
            <form action="pembayaran.php" method="POST" class="p-6">
                <!-- Input ID Pesanan Tersembunyi -->
                <input type="hidden" name="order_id" id="form_order_id">

                <div class="space-y-2 mb-6 text-xs text-gray-500">
                    <p>No Pesanan: <span id="modalOrder" class="font-bold text-[#8B4513]">-</span></p>
                    <p>Username: <span id="modalUser" class="font-bold text-gray-700">-</span></p>
                    <p>Tanggal: <span id="modalDate" class="font-bold text-gray-700">-</span></p>
                    <p>Total Tagihan: <span id="modalTotal" class="font-bold text-green-600">-</span></p>
                </div>

                <!-- Area Gambar Bukti Transfer (Figma Hal 29) -->
                <div class="w-full h-48 bg-gray-50 rounded-2xl mb-6 flex flex-col items-center justify-center border-2 border-dashed border-gray-200 overflow-hidden">
                    <div id="no-photo-placeholder" class="text-center p-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-gray-300 mx-auto mb-2"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                        <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider block">Pelanggan Belum Unggah Bukti</span>
                    </div>
                    <img id="photo-preview" src="" alt="Bukti Transfer" class="hidden w-full h-full object-cover">
                </div>

                <div class="flex gap-3">
                    <button type="button" onclick="closePaymentModal()" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold rounded-xl transition-all">Cancel</button>
                    <button type="submit" name="verifikasi_pembayaran" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl shadow-lg shadow-orange-100 transition-all">OK</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Hamburger Menu & Operasi Modal -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');
        const modal = document.getElementById('paymentModal');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        // Pengendali Modal Detail Pembayaran
        function openPaymentModal(order, user, date, total, photo) {
            document.getElementById('form_order_id').value = order;
            document.getElementById('modalOrder').innerText = '#' + order;
            document.getElementById('modalUser').innerText = user;
            document.getElementById('modalDate').innerText = date;
            document.getElementById('modalTotal').innerText = 'Rp ' + total;
            
            const preview = document.getElementById('photo-preview');
            const placeholder = document.getElementById('no-photo-placeholder');

            if (photo && photo !== '') {
                // Jika data foto bukti transfer di database terisi
                preview.src = "uploads/" + photo;
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
            } else {
                // Tampilkan placeholder kosong jika data foto tidak terlampir
                preview.src = "";
                preview.classList.add('hidden');
                placeholder.classList.remove('hidden');
            }

            modal.classList.remove('hidden');
        }

        function closePaymentModal() {
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>