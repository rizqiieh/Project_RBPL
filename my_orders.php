<?php
session_start();
include 'config.php';

// Proteksi Halaman: Pastikan sudah login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id']) ? $_SESSION['id'] : 7);

// Cek apakah tabel pesanan ada di database
$query_pesanan = mysqli_query($conn, "SELECT * FROM pesanan WHERE user_id = '$user_id' ORDER BY tanggal DESC");

$is_mock = false;
if (!$query_pesanan || mysqli_num_rows($query_pesanan) == 0) {
    $is_mock = true;
    
    // Inisialisasi Mock Data jika database kosong
    if (!isset($_SESSION['mock_pesanan_pelanggan'])) {
        $_SESSION['mock_pesanan_pelanggan'] = [
            [
                'id' => 'ORD-081215003121',
                'nama_penerima' => 'Maulana Rizqi',
                'nama_barang' => 'Paket Hampers Premium A',
                'total_harga' => 76000,
                'tanggal' => '2026-05-27',
                'status' => 'Menunggu Pembayaran',
                'metode' => 'Transfer Bank',
                'detail_item' => 'Hampers Premium A (x1)',
                'bukti_pembayaran' => '',
                'reviewed' => false
            ],
            [
                'id' => 'ORD-081215003555',
                'nama_penerima' => 'Maulana Rizqi',
                'nama_barang' => 'Lilin Aromaterapi Lavender',
                'total_harga' => 45000,
                'tanggal' => '2026-05-20',
                'status' => 'Selesai',
                'metode' => 'Gopay',
                'detail_item' => 'Lilin Lavender (x1)',
                'bukti_pembayaran' => 'bukti_transaksi_dummy.jpg',
                'reviewed' => false
            ]
        ];
    }
    $pesanan_list = &$_SESSION['mock_pesanan_pelanggan'];
} else {
    $pesanan_list = [];
    while ($row = mysqli_fetch_assoc($query_pesanan)) {
        $pesanan_list[] = $row;
    }
}

// PROSES UPLOAD BUKTI PEMBAYARAN (FR-015)
if (isset($_POST['upload_bukti'])) {
    $id_pesanan = $_POST['id_pesanan'];
    
    // Simulasi penanganan nama file
    $bukti_nama = 'bukti_' . $id_pesanan . '.jpg';

    if ($is_mock) {
        foreach ($pesanan_list as &$p) {
            if ($p['id'] == $id_pesanan) {
                $p['bukti_pembayaran'] = $bukti_nama;
                $p['status'] = 'Pembayaran Terverifikasi';
                break;
            }
        }
        header("Location: my_orders.php?pesan=bukti_sukses");
        exit();
    } else {
        // Query update nyata jika DB siap
        $query_update = mysqli_query($conn, "UPDATE pesanan SET bukti_pembayaran = '$bukti_nama', status = 'Pembayaran Terverifikasi' WHERE id = '$id_pesanan'");
        if ($query_update) {
            header("Location: my_orders.php?pesan=bukti_sukses");
        } else {
            header("Location: my_orders.php?pesan=db_error");
        }
        exit();
    }
}

// PROSES POSTING ULASAN / TESTIMONI (FR-021 / FIGMA HAL. 11)
if (isset($_POST['kirim_ulasan'])) {
    $id_pesanan = $_POST['id_pesanan'];
    $rating = $_POST['rating_bintang'];
    $komentar = mysqli_real_escape_string($conn, $_POST['isi_ulasan']);
    $tanggal_ulasan = date('Y-m-d');

    if ($is_mock) {
        // Simpan ke ulasan session
        if (!isset($_SESSION['mock_ulasan'])) {
            $_SESSION['mock_ulasan'] = [];
        }
        $_SESSION['mock_ulasan'][] = [
            'id' => rand(10, 99),
            'pelanggan' => $username,
            'tanggal' => $tanggal_ulasan,
            'bintang' => $rating,
            'komentar' => $komentar,
            'balasan' => ''
        ];
        
        // Tandai pesanan sebagai telah diulas
        foreach ($pesanan_list as &$p) {
            if ($p['id'] == $id_pesanan) {
                $p['reviewed'] = true;
                break;
            }
        }
        header("Location: my_orders.php?pesan=ulasan_sukses");
        exit();
    } else {
        // Query insert dinamis ke database asli jika tabel ulasan siap
        $query_insert = "INSERT INTO ulasan (nama_pelanggan, rating, ulasan, tanggal) VALUES ('$username', '$rating', '$komentar', '$tanggal_ulasan')";
        $run_insert = mysqli_query($conn, $query_insert);
        if ($run_insert) {
            header("Location: my_orders.php?pesan=ulasan_sukses");
        } else {
            header("Location: my_orders.php?pesan=db_error");
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Pesanan Saya - The Gift By Tia</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Header Mobile Slim -->
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">Pesanan Saya</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Riwayat Pesanan Anda</h1>
                <p class="text-xs text-gray-400">Pantau proses pembuatan kado kustomisasimu dan lakukan pembayaran di sini.</p>
            </div>

            <!-- Notifikasi Toast Berhasil -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'bukti_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 text-xs font-bold text-green-700 flex items-center gap-2">
                    ✓ Bukti pembayaran Anda berhasil diunggah! Mohon tunggu konfirmasi admin.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'ulasan_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 text-xs font-bold text-green-700 flex items-center gap-2">
                    ✓ Terima kasih! Ulasan serta rating Anda telah berhasil dipublikasikan.
                </div>
            <?php endif; ?>

            <!-- DAFTAR KARTU PESANAN PELANGGAN -->
            <div class="space-y-4">
                <?php foreach ($pesanan_list as $order): ?>
                <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between gap-4">
                    <div class="flex justify-between items-start border-b pb-4">
                        <div>
                            <span class="text-[9px] font-bold text-[#8B4513] bg-orange-50 px-2 py-1 rounded-full uppercase">ID: <?= $order['id']; ?></span>
                            <h3 class="font-bold text-gray-800 text-sm mt-2">
                                <?php 
                                if (isset($order['detail_item'])) {
                                    echo htmlspecialchars($order['detail_item']);
                                } elseif (isset($order['nama_barang'])) {
                                    echo htmlspecialchars($order['nama_barang']);
                                } else {
                                    echo "Paket Kado Cantik"; 
                                }
                                ?>
                            </h3>
                            <p class="text-[10px] text-gray-400">Tanggal: <?= $order['tanggal']; ?> | Metode: <?= htmlspecialchars($order['metode']); ?></p>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold px-3 py-1 rounded-full uppercase <?= 
                                $order['status'] == 'Menunggu Pembayaran' ? 'bg-orange-50 text-orange-600' : 'bg-green-50 text-green-600'
                            ?>"><?= $order['status']; ?></span>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-between items-center text-xs pt-2">
                        <div>
                            <p class="text-gray-400 text-[10px] uppercase font-bold tracking-wider">Total Pembayaran</p>
                            <p class="text-[#8B4513] font-black text-sm">Rp <?= number_format($order['total_harga'], 0, ',', '.'); ?></p>
                        </div>

                        <!-- Aksi Dinamis berdasarkan status pesanan -->
                        <div class="flex gap-2">
                            <?php if ($order['status'] == 'Menunggu Pembayaran'): ?>
                                <button onclick="openUploadModal('<?= $order['id']; ?>')" 
                                        class="px-4 py-2 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-orange-100 flex items-center gap-1.5">
                                    💳 Bayar & Kirim Bukti
                                </button>
                            <?php elseif ($order['status'] == 'Selesai' && !($order['reviewed'] ?? false)): ?>
                                <button onclick="openReviewModal('<?= $order['id']; ?>', '<?= htmlspecialchars($order['nama_barang'] ?? $order['detail_item']); ?>')" 
                                        class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-bold rounded-xl transition-all flex items-center gap-1.5">
                                    ⭐ Beri Ulasan & Rating
                                </button>
                            <?php else: ?>
                                <button disabled class="px-4 py-2 bg-gray-50 text-gray-400 text-xs font-medium rounded-xl cursor-not-allowed">
                                    ✓ Selesai Diproses
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <!-- MODAL UPLOAD BUKTI PEMBAYARAN (FIGMA HAL. 10) -->
    <div id="uploadModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 border border-gray-100">
            <div class="flex justify-between items-center border-b pb-4 mb-4">
                <h3 class="font-bold text-gray-800 text-sm">📤 Unggah Bukti Transaksi</h3>
                <button onclick="closeUploadModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            <form action="my_orders.php" method="POST" class="space-y-4">
                <input type="hidden" name="id_pesanan" id="form_upload_id">

                <div class="w-full h-44 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200 flex flex-col items-center justify-center p-4">
                    <span class="text-3xl mb-1">📸</span>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Pilih File Bukti Pembayaran</p>
                    <input type="file" required class="text-xs text-gray-500 file:mr-4 file:py-1 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-[#8B4513] hover:file:bg-orange-100">
                </div>

                <div class="flex gap-3 pt-4 border-t">
                    <button type="button" onclick="closeUploadModal()" class="flex-1 py-2 bg-gray-100 text-gray-600 font-bold text-xs rounded-xl">Batal</button>
                    <button type="submit" name="upload_bukti" class="flex-1 py-2 bg-[#8B4513] text-white font-bold text-xs rounded-xl shadow-md">Kirim Bukti</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ULASAN / REVIEW PRODUK (FIGMA HAL. 11) -->
    <div id="reviewModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 border border-gray-100 text-center">
            <div class="flex justify-between items-center border-b pb-4 mb-4">
                <h3 class="font-bold text-gray-800 text-sm">⭐ Bagikan Pengalaman Belanja</h3>
                <button onclick="closeReviewModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            <form action="my_orders.php" method="POST" class="space-y-4 text-xs text-left">
                <input type="hidden" name="id_pesanan" id="form_review_id">

                <div>
                    <p class="text-[10px] text-gray-400 uppercase font-bold tracking-wider mb-1">Produk Yang Diulas</p>
                    <p class="font-bold text-gray-700 text-sm" id="review_nama_barang">-</p>
                </div>

                <!-- Input Bintang interaktif -->
                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Berikan Rating Bintang</label>
                    <div class="flex gap-2 justify-center py-2 bg-gray-50 rounded-2xl">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <label class="cursor-pointer text-2xl hover:scale-110 transition-transform">
                                <input type="radio" name="rating_bintang" value="<?= $i; ?>" required class="hidden peer">
                                <span class="text-gray-300 peer-checked:text-yellow-400 transition-colors">★</span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Input Textarea Testimoni -->
                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Tulis Testimoni Anda</label>
                    <textarea name="isi_ulasan" required rows="3" placeholder="Bagikan ulasan mengenai kualitas kado, kemasan, atau kecepatan pelayanan kami..." 
                              class="w-full p-3 bg-gray-50 border rounded-2xl outline-none focus:ring-1 focus:ring-[#8B4513] leading-relaxed"></textarea>
                </div>

                <div class="flex gap-3 pt-4 border-t">
                    <button type="button" onclick="closeReviewModal()" class="flex-1 py-2 bg-gray-100 text-gray-600 font-bold rounded-xl">Batal</button>
                    <button type="submit" name="kirim_ulasan" class="flex-1 py-2 bg-[#8B4513] text-white font-bold rounded-xl shadow-md">Posting Ulasan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Hamburger & Modals -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');
        
        const uploadModal = document.getElementById('uploadModal');
        const reviewModal = document.getElementById('reviewModal');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        // Modal Bukti Bayar
        function openUploadModal(id) {
            document.getElementById('form_upload_id').value = id;
            uploadModal.classList.remove('hidden');
        }

        function closeUploadModal() {
            uploadModal.classList.add('hidden');
        }

        // Modal Rating & Ulasan
        function openReviewModal(id, namaBarang) {
            document.getElementById('form_review_id').value = id;
            document.getElementById('review_nama_barang').innerText = namaBarang;
            reviewModal.classList.remove('hidden');
        }

        function closeReviewModal() {
            reviewModal.classList.add('hidden');
        }
    </script>
</body>
</html>