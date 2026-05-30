<?php
session_start();
include 'config.php';

// Proteksi Halaman: Hanya Pelanggan yang sudah login yang bisa masuk
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id']) ? $_SESSION['id'] : 7);
$nama_user = $_SESSION['username'] ?? 'Pelanggan';

// --- SISTEM AUTO-MIGRATION PINTAR ---
// 1. Memastikan kolom 'reviewed' ada di tabel pesanan
$check_reviewed = mysqli_query($conn, "SHOW COLUMNS FROM `pesanan` LIKE 'reviewed'");
if (mysqli_num_rows($check_reviewed) == 0) {
    mysqli_query($conn, "ALTER TABLE `pesanan` ADD COLUMN `reviewed` TINYINT(1) DEFAULT 0");
}
// 2. Memastikan tabel 'ulasan' sudah ada
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `ulasan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pesanan_id` VARCHAR(50),
    `nama_pelanggan` VARCHAR(100),
    `tanggal` DATE,
    `rating` INT,
    `ulasan` TEXT,
    `balasan` TEXT
)");

// --- PROSES AKSI PELANGGAN ---

// A. Proses Upload Bukti Pembayaran
if (isset($_POST['upload_bukti'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    // Cek apakah pelanggan benar-benar memilih file
    if (isset($_FILES['bukti_file']) && $_FILES['bukti_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['bukti_file']['tmp_name'];
        $file_name = $_FILES['bukti_file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $new_filename = "bukti_" . $order_id . "_" . time() . "." . $file_ext;
        
        // JURUS OTOMATIS: Gunakan path absolut & buat folder jika belum ada
        $upload_dir = __DIR__ . '/uploads/'; 
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true); // Sistem otomatis membuat folder 'uploads'
        }
        
        // Proses pindahkan foto
        if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
            mysqli_query($conn, "UPDATE pesanan SET status = 'Menunggu Verifikasi', bukti_pembayaran = '$new_filename' WHERE id = '$order_id'");
            header("Location: my_orders.php?pesan=bukti_sukses");
            exit();
        } else {
            // Jika masih gagal, biasanya karena file terlalu besar melebihi limit XAMPP
            echo "<script>alert('Sistem menolak file. Coba gunakan gambar dengan ukuran lebih kecil (di bawah 2MB).');</script>";
        }
    } else {
        echo "<script>alert('Terjadi kesalahan saat membaca file. Pastikan kamu mengunggah gambar yang valid.');</script>";
    }
}

// B. Proses Konfirmasi Pesanan Diterima
if (isset($_POST['pesanan_diterima'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    mysqli_query($conn, "UPDATE pesanan SET status = 'Selesai' WHERE id = '$order_id'");
    header("Location: my_orders.php?pesan=diterima_sukses");
    exit();
}

// C. Proses Kirim Ulasan
if (isset($_POST['kirim_ulasan'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $rating = (int)$_POST['rating'];
    $komentar = mysqli_real_escape_string($conn, $_POST['komentar']);
    $tanggal = date('Y-m-d');

    // Insert ke tabel ulasan
    $insert_ulasan = mysqli_query($conn, "INSERT INTO ulasan (pesanan_id, nama_pelanggan, tanggal, rating, ulasan) 
                                          VALUES ('$order_id', '$nama_user', '$tanggal', '$rating', '$komentar')");
    
    if ($insert_ulasan) {
        // Tandai pesanan ini sudah di-review
        mysqli_query($conn, "UPDATE pesanan SET reviewed = 1 WHERE id = '$order_id'");
        header("Location: my_orders.php?pesan=ulasan_sukses");
    }
    exit();
}

// AMBIL DATA PESANAN MILIK USER INI
$query_pesanan = mysqli_query($conn, "SELECT pesanan.*, produk.nama_produk 
                                      FROM pesanan 
                                      JOIN produk ON pesanan.produk_id = produk.id 
                                      WHERE pesanan.user_id = '$user_id' 
                                      ORDER BY pesanan.tanggal DESC, pesanan.id DESC");
$pesanan_list = [];
if ($query_pesanan) {
    while ($row = mysqli_fetch_assoc($query_pesanan)) {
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
    <title>Pesanan Saya - The Gift By Tia</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">The Gift By Tia</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-4xl mx-auto">
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Riwayat Pesanan Anda</h1>
                <p class="text-xs text-gray-400">Pantau proses pembuatan kado kustomisasimu dan berikan ulasan setelah barang diterima.</p>
            </div>

            <?php if (isset($_GET['pesan'])): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">
                        <?php 
                        if ($_GET['pesan'] == 'bukti_sukses') echo "Bukti pembayaran berhasil dikirim! Menunggu verifikasi admin.";
                        elseif ($_GET['pesan'] == 'diterima_sukses') echo "Terima kasih! Pesanan telah diselesaikan.";
                        elseif ($_GET['pesan'] == 'ulasan_sukses') echo "Ulasan Anda sangat berarti bagi kami. Terima kasih!";
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="space-y-6">
                <?php if (count($pesanan_list) > 0): ?>
                    <?php foreach ($pesanan_list as $order): ?>
                        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm flex flex-col md:flex-row justify-between gap-6">
                            <div class="flex-1">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">ID: <?= $order['id']; ?></span>
                                    
                                    <?php 
                                    $status = $order['status'];
                                    $bg_badge = "bg-gray-100 text-gray-600";
                                    if ($status == 'Menunggu Pembayaran') $bg_badge = "bg-red-50 text-red-500";
                                    elseif (strpos($status, 'Verifikasi') !== false || strpos($status, 'Diproses') !== false) $bg_badge = "bg-blue-50 text-blue-600";
                                    elseif ($status == 'Dikirim') $bg_badge = "bg-amber-50 text-amber-600";
                                    elseif ($status == 'Selesai') $bg_badge = "bg-green-50 text-green-600";
                                    ?>
                                    <span class="px-3 py-1 text-[9px] font-bold <?= $bg_badge; ?> rounded-full uppercase">
                                        <?= htmlspecialchars($status); ?>
                                    </span>
                                </div>
                                
                                <h3 class="font-bold text-gray-800 mb-1"><?= htmlspecialchars($order['nama_produk']); ?></h3>
                                <p class="text-[10px] text-gray-400 mb-4">Tanggal: <?= date('d M Y', strtotime($order['tanggal'])); ?> | Metode: <?= htmlspecialchars($order['metode']); ?></p>
                                
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase font-bold mb-1">Total Pembayaran</p>
                                    <p class="font-black text-[#8B4513] text-lg">Rp <?= number_format($order['total_harga'], 0, ',', '.'); ?></p>
                                </div>
                            </div>

                            <div class="md:w-48 flex flex-col justify-end gap-3 md:border-l border-gray-100 md:pl-6">
                                <?php if ($status == 'Menunggu Pembayaran'): ?>
                                    <button onclick="openBuktiModal('<?= $order['id']; ?>')" class="w-full py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                                        💳 Kirim Bukti Bayar
                                    </button>

                                <?php elseif ($status == 'Dikirim'): ?>
                                    <button onclick="openDiterimaModal('<?= $order['id']; ?>')" class="w-full py-2.5 bg-green-500 hover:bg-green-600 text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                                        📦 Konfirmasi Diterima
                                    </button>

                                <?php elseif ($status == 'Selesai'): ?>
                                    <?php if (isset($order['reviewed']) && $order['reviewed'] == 0): ?>
                                        <button onclick="openUlasanModal('<?= $order['id']; ?>', '<?= htmlspecialchars(addslashes($order['nama_produk'])); ?>')" class="w-full py-2.5 bg-yellow-400 hover:bg-yellow-500 text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                                            ⭐ Beri Ulasan
                                        </button>
                                    <?php else: ?>
                                        <div class="text-center p-2 bg-gray-50 rounded-xl border border-gray-100">
                                            <span class="text-xs font-bold text-gray-500 block">✓ Sudah Diulas</span>
                                            <span class="text-[9px] text-gray-400">Terima kasih!</span>
                                        </div>
                                    <?php endif; ?>

                                <?php else: ?>
                                    <div class="text-center p-3 bg-gray-50 rounded-xl border border-gray-100">
                                        <span class="text-xs font-bold text-gray-500">⏳ Sedang Diproses</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm">
                        <span class="text-5xl block mb-4">🛒</span>
                        <h3 class="text-sm font-bold text-gray-800 mb-1">Belum Ada Pesanan</h3>
                        <p class="text-xs text-gray-400 mb-6">Yuk, mulai kustomisasi kado spesial pertamamu!</p>
                        <a href="katalog.php" class="px-6 py-2.5 bg-[#8B4513] text-white text-xs font-bold rounded-full hover:bg-[#70360F]">Lihat Katalog</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div id="buktiModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl p-6">
            <h3 class="font-bold text-gray-800 text-sm mb-4">Upload Bukti Pembayaran</h3>
            <form action="my_orders.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="order_id" id="bukti_order_id">
    <div class="mb-4">
        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-2">Pilih File Bukti Transfer</label>
        <input type="file" name="bukti_file" accept="image/*" required class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-[#8B4513] hover:file:bg-orange-100 cursor-pointer">
    </div>
    <div class="flex gap-2">
        <button type="button" onclick="closeModals()" class="flex-1 py-2 bg-gray-100 text-gray-600 font-bold rounded-xl text-xs">Batal</button>
        <button type="submit" name="upload_bukti" class="flex-1 py-2 bg-[#8B4513] text-white font-bold rounded-xl text-xs">Kirim Bukti</button>
    </div>
</form>
        </div>
    </div>

    <div id="diterimaModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl p-6 text-center">
            <div class="w-16 h-16 bg-green-50 text-green-500 rounded-full flex items-center justify-center text-3xl mx-auto mb-4">📦</div>
            <h3 class="font-bold text-gray-800 text-sm mb-2">Pesanan Sudah Diterima?</h3>
            <p class="text-xs text-gray-400 mb-6">Pastikan barang yang kamu terima sesuai dengan pesanan sebelum menekan tombol konfirmasi.</p>
            <form action="my_orders.php" method="POST">
                <input type="hidden" name="order_id" id="diterima_order_id">
                <div class="flex gap-2">
                    <button type="button" onclick="closeModals()" class="flex-1 py-2.5 bg-gray-100 text-gray-600 font-bold rounded-xl text-xs">Belum</button>
                    <button type="submit" name="pesanan_diterima" class="flex-1 py-2.5 bg-green-500 text-white font-bold rounded-xl text-xs">Ya, Selesai</button>
                </div>
            </form>
        </div>
    </div>

    <div id="ulasanModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-6">
            <h3 class="font-bold text-gray-800 text-sm mb-1">Berikan Ulasan Pelayanan</h3>
            <p class="text-[10px] text-gray-400 mb-4" id="ulasan_nama_produk">-</p>
            
            <form action="my_orders.php" method="POST">
                <input type="hidden" name="order_id" id="ulasan_order_id">
                
                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-[#8B4513] uppercase mb-2">Beri Bintang</label>
                    <div class="flex flex-row-reverse justify-end gap-1 text-3xl text-gray-300 rating-stars">
                        <input type="radio" id="star5" name="rating" value="5" class="hidden" required><label for="star5" class="cursor-pointer hover:text-yellow-400 transition-colors">★</label>
                        <input type="radio" id="star4" name="rating" value="4" class="hidden"><label for="star4" class="cursor-pointer hover:text-yellow-400 transition-colors">★</label>
                        <input type="radio" id="star3" name="rating" value="3" class="hidden"><label for="star3" class="cursor-pointer hover:text-yellow-400 transition-colors">★</label>
                        <input type="radio" id="star2" name="rating" value="2" class="hidden"><label for="star2" class="cursor-pointer hover:text-yellow-400 transition-colors">★</label>
                        <input type="radio" id="star1" name="rating" value="1" class="hidden"><label for="star1" class="cursor-pointer hover:text-yellow-400 transition-colors">★</label>
                    </div>
                    <style>
                        .rating-stars label:hover, .rating-stars label:hover ~ label, .rating-stars input:checked ~ label { color: #facc15; } /* Tailwind yellow-400 */
                    </style>
                </div>

                <div class="mb-6">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-2">Ceritakan Kepuasanmu</label>
                    <textarea name="komentar" rows="3" required placeholder="Bungkusnya rapi, pengiriman cepat..." class="w-full p-3 bg-gray-50 border border-gray-100 rounded-xl text-xs outline-none focus:ring-1 focus:ring-[#8B4513]"></textarea>
                </div>

                <div class="flex gap-2">
                    <button type="button" onclick="closeModals()" class="flex-1 py-2.5 bg-gray-100 text-gray-600 font-bold rounded-xl text-xs">Batal</button>
                    <button type="submit" name="kirim_ulasan" class="flex-1 py-2.5 bg-yellow-400 hover:bg-yellow-500 text-white font-bold rounded-xl text-xs shadow-md">Kirim Ulasan</button>
                </div>
            </form>
        </div>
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

        // Kontrol Modal
        function closeModals() {
            document.getElementById('buktiModal').classList.add('hidden');
            document.getElementById('diterimaModal').classList.add('hidden');
            document.getElementById('ulasanModal').classList.add('hidden');
        }

        function openBuktiModal(id) {
            document.getElementById('bukti_order_id').value = id;
            document.getElementById('buktiModal').classList.remove('hidden');
        }

        function openDiterimaModal(id) {
            document.getElementById('diterima_order_id').value = id;
            document.getElementById('diterimaModal').classList.remove('hidden');
        }

        function openUlasanModal(id, nama_produk) {
            document.getElementById('ulasan_order_id').value = id;
            document.getElementById('ulasan_nama_produk').innerText = nama_produk;
            document.getElementById('ulasanModal').classList.remove('hidden');
        }
    </script>
</body>
</html>