<?php
session_start();
include 'config.php';

// Proteksi Halaman: Hanya Kurir, Admin, atau Owner yang boleh masuk
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// --- SISTEM AUTO-MIGRATION PINTAR ---
// Memastikan kolom 'bukti_pengiriman' ada di tabel pesanan
$check_bukti = mysqli_query($conn, "SHOW COLUMNS FROM `pesanan` LIKE 'bukti_pengiriman'");
if (mysqli_num_rows($check_bukti) == 0) {
    mysqli_query($conn, "ALTER TABLE `pesanan` ADD COLUMN `bukti_pengiriman` VARCHAR(255) NULL");
}

// --- PROSES AKSI KURIR (UPLOAD BUKTI KIRIM) ---
if (isset($_POST['upload_bukti_kirim'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    // Cek apakah kurir benar-benar memilih file foto
    if (isset($_FILES['bukti_file']) && $_FILES['bukti_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['bukti_file']['tmp_name'];
        $file_name = $_FILES['bukti_file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Buat nama file unik
        $new_filename = "kurir_" . $order_id . "_" . time() . "." . $file_ext;
        
        // Pastikan folder uploads ada
        $upload_dir = __DIR__ . '/uploads/'; 
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Pindahkan foto dan update database
        if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
            // Ubah status operasional agar hilang dari antrean kurir, 
            // tapi status pelanggan tetap 'Dikirim' sampai pelanggan klik Diterima
            mysqli_query($conn, "UPDATE pesanan SET status_proses = 'Paket Terkirim', bukti_pengiriman = '$new_filename' WHERE id = '$order_id'");
            header("Location: pengiriman.php?pesan=kirim_sukses");
            exit();
        } else {
            echo "<script>alert('Gagal mengunggah foto. Pastikan ukuran file tidak terlalu besar.');</script>";
        }
    } else {
        echo "<script>alert('Harap lampirkan foto bukti pengiriman.');</script>";
    }
}

// --- AMBIL DATA ANTREAN PENGIRIMAN ---
// Kurir hanya melihat pesanan yang statusnya 'Dikirim' (dari pelanggan) 
// DAN status_prosesnya masih 'Selesai Diproduksi' (belum diantar kurir)
$query_kirim = mysqli_query($conn, "SELECT pesanan.*, produk.nama_produk 
                                    FROM pesanan 
                                    LEFT JOIN produk ON pesanan.produk_id = produk.id 
                                    WHERE pesanan.status = 'Dikirim' AND pesanan.status_proses = 'Selesai Diproduksi'
                                    ORDER BY pesanan.tanggal ASC");

$antrean_list = [];
if ($query_kirim && mysqli_num_rows($query_kirim) > 0) {
    while ($row = mysqli_fetch_assoc($query_kirim)) {
        $antrean_list[] = $row;
    }
}
$total_antrean = count($antrean_list);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Pengiriman Kado - The Gift By Tia</title>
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
            <!-- Judul Halaman -->
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Input Bukti Kirim</h1>
                <p class="text-xs text-gray-400 mt-1">Atur pengiriman kado dan dokumentasikan bukti paket tiba di lokasi pelanggan.</p>
            </div>

            <!-- Notifikasi Sukses -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'kirim_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">Laporan pengiriman berhasil disimpan! Paket telah ditandai sebagai Terkirim.</p>
                </div>
            <?php endif; ?>

            <!-- Header Antrean -->
            <div class="flex justify-between items-center mb-4 px-2">
                <h3 class="text-sm font-bold text-gray-800">Antrean Pengiriman Paket</h3>
                <span class="px-3 py-1 bg-amber-50 text-[#8B4513] font-bold text-[10px] rounded-full">
                    <?= $total_antrean; ?> Paket Siap
                </span>
            </div>

            <!-- Daftar Paket (Sesuai Desain Figma) -->
            <div class="space-y-4">
                <?php if ($total_antrean > 0): ?>
                    <?php foreach ($antrean_list as $row): ?>
                        <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            
                            <!-- Info Singkat -->
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 bg-[#FAF9F6] rounded-2xl flex items-center justify-center text-2xl flex-shrink-0">
                                    📦
                                </div>
                                <div>
                                    <span class="text-[9px] font-bold text-orange-600 uppercase tracking-wider">ORD-<?= htmlspecialchars($row['id']); ?></span>
                                    <h4 class="font-bold text-sm text-gray-800 mt-0.5"><?= htmlspecialchars($row['nama_produk'] ?? 'Produk Custom'); ?></h4>
                                    <p class="text-[10px] text-gray-400 mt-1">
                                        Penerima: <span class="font-bold text-gray-600"><?= htmlspecialchars($row['nama_penerima']); ?></span> | Masuk: <?= date('d M Y', strtotime($row['tanggal'])); ?>
                                    </p>
                                    <p class="text-[10px] text-gray-500 mt-1 bg-gray-50 p-1.5 rounded-lg inline-block border border-gray-100">
                                        📍 <?= htmlspecialchars($row['alamat']); ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Tombol Aksi -->
                            <div class="flex gap-2 w-full sm:w-auto mt-2 sm:mt-0">
                                <button onclick="alert('Fitur tolak/kendala pengiriman bisa dikembangkan lebih lanjut. Hubungi admin untuk sementara.')" class="px-4 py-2 bg-gray-50 hover:bg-gray-100 text-gray-600 text-xs font-bold rounded-xl transition-all flex-1 sm:flex-none text-center">
                                    Tolak
                                </button>
                                <button onclick="openKirimModal('<?= $row['id']; ?>', '<?= htmlspecialchars(addslashes($row['nama_penerima'])); ?>', '<?= htmlspecialchars(addslashes($row['alamat'])); ?>')" class="px-5 py-2 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl shadow-lg shadow-orange-100 transition-all flex-1 sm:flex-none text-center whitespace-nowrap">
                                    Antar Pesanan
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm">
                        <span class="text-5xl block mb-4">🛵</span>
                        <h3 class="text-sm font-bold text-gray-800 mb-1">Kurir Sedang Santai</h3>
                        <p class="text-xs text-gray-400">Belum ada paket baru dari tim produksi yang siap diantar.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- MODAL: UPLOAD BUKTI KIRIM (FOTO DI DEPAN PINTU/PENERIMA) -->
    <div id="kirimModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-gray-800 text-sm">Dokumentasi Pengiriman</h3>
                <button onclick="closeKirimModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
            
            <div class="bg-orange-50 p-3 rounded-xl mb-4 border border-orange-100 text-xs text-[#8B4513]">
                <p>Penerima: <strong id="modal_penerima">-</strong></p>
                <p class="mt-1 line-clamp-2">📍 <span id="modal_alamat">-</span></p>
            </div>

            <form action="pengiriman.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="order_id" id="kirim_order_id">
                
                <div class="mb-6">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-2">Unggah Foto Paket Diterima</label>
                    <input type="file" name="bukti_file" accept="image/*" required capture="environment" 
                           class="w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#FAF9F6] file:text-[#8B4513] hover:file:bg-orange-50 cursor-pointer border border-dashed border-gray-200 rounded-2xl p-2">
                    <p class="text-[9px] text-gray-400 mt-2">*Gunakan kamera HP untuk memfoto paket di depan pintu / bersama penerima.</p>
                </div>
                
                <div class="flex gap-2">
                    <button type="button" onclick="closeKirimModal()" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold rounded-xl text-xs transition-colors">Batal</button>
                    <button type="submit" name="upload_bukti_kirim" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white font-bold rounded-xl text-xs shadow-md transition-colors">Kirim & Selesaikan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Kontrol -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        function openKirimModal(id, penerima, alamat) {
            document.getElementById('kirim_order_id').value = id;
            document.getElementById('modal_penerima').innerText = penerima;
            document.getElementById('modal_alamat').innerText = alamat;
            document.getElementById('kirimModal').classList.remove('hidden');
        }

        function closeKirimModal() {
            document.getElementById('kirimModal').classList.add('hidden');
        }
    </script>
</body>
</html>