<?php 
session_start();
include 'config.php';

// Proteksi Halaman: Hanya Jasa Pengiriman, Owner, atau Admin yang bisa masuk
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Ambil data pesanan yang berstatus 'Sedang Dikirim' atau 'Menunggu Pengiriman'
$query_pengiriman = mysqli_query($conn, "SELECT * FROM pesanan WHERE status_proses = 'Sedang Dikirim' OR status = 'Menunggu Pengiriman' ORDER BY tanggal DESC");

$is_mock = false;
$pengiriman_list = [];

if (!$query_pengiriman || mysqli_num_rows($query_pengiriman) == 0) {
    $is_mock = true;
    
    // Inisialisasi Mock Data di Session untuk simulasi kelancaran demo
    if (!isset($_SESSION['mock_kurir'])) {
        $_SESSION['mock_kurir'] = [
            [
                'id' => 'ORD-081215003121',
                'customer' => 'Rusdi',
                'alamat_toko' => 'Jalan Ace No 65 A, Dabag Condongcatur Yogyakarta, KAB. SLEMAN - DEPOK, DI YOGYAKARTA, ID 55283',
                'alamat_tujuan' => 'Dabag, Condongcatur, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55281',
                'total_harga' => 76000,
                'nama_barang' => 'Paket Hampers Premium A (Custom)',
                'tanggal' => '2026-05-27',
                'status_proses' => 'Siap Diantar'
            ],
            [
                'id' => 'ORD-081215003555',
                'customer' => 'Budi Utomo',
                'alamat_toko' => 'Jalan Ace No 65 A, Dabag Condongcatur Yogyakarta, KAB. SLEMAN - DEPOK, DI YOGYAKARTA, ID 55283',
                'alamat_tujuan' => 'Jl. Padjajaran 104 (Lingkar Utara), Condongcatur, Depok, Sleman, Yogyakarta 55283',
                'total_harga' => 120000,
                'nama_barang' => 'Box Kado Bunga Flanel',
                'tanggal' => '2026-05-26',
                'status_proses' => 'Siap Diantar'
            ]
        ];
    }
    $pengiriman_list = $_SESSION['mock_kurir'];
} else {
    // Jika menggunakan database nyata
    while ($row = mysqli_fetch_assoc($query_pengiriman)) {
        $pengiriman_list[] = [
            'id' => $row['id'],
            'customer' => $row['nama_penerima'],
            'alamat_toko' => 'Jalan Ace No 65 A, Dabag Condongcatur Yogyakarta, KAB. SLEMAN - DEPOK, DI YOGYAKARTA, ID 55283',
            'alamat_tujuan' => $row['alamat'],
            'total_harga' => $row['total_harga'],
            'nama_barang' => 'Paket Kado ' . $row['nama_penerima'],
            'tanggal' => $row['tanggal'],
            'status_proses' => 'Siap Diantar'
        ];
    }
}

// PROSES SUBMIT BUKTI KIRIM
if (isset($_POST['submit_bukti_kirim'])) {
    $order_id = $_POST['order_id'];
    $nama_penerima = mysqli_real_escape_string($conn, $_POST['nama_penerima']);
    $tipe_penerima = $_POST['tipe_penerima']; // 'Pembeli' atau 'Orang lain'
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    
    // Logika upload foto bukti kirim
    $file_name = $_FILES['foto_bukti']['name'];
    $tmp_name = $_FILES['foto_bukti']['tmp_name'];
    $ekstensi = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_file_name = "KIRIM_" . $order_id . "_" . time() . "." . $ekstensi;
    $target_dir = "uploads/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (move_uploaded_file($tmp_name, $target_dir . $new_file_name)) {
        if ($is_mock) {
            // Hapus dari antrean simulasi session
            foreach ($_SESSION['mock_kurir'] as $key => $val) {
                if ($val['id'] == $order_id) {
                    unset($_SESSION['mock_kurir'][$key]);
                }
            }
            $_SESSION['mock_kurir'] = array_values($_SESSION['mock_kurir']);
            
            // Simulasikan status selesai di pesanan pelanggan agar sinkron
            if (isset($_SESSION['mock_pesanan_user'])) {
                foreach ($_SESSION['mock_pesanan_user'] as &$o) {
                    if ($o['id'] == $order_id) {
                        $o['status'] = 'Selesai';
                    }
                }
            }
            header("Location: pengiriman.php?pesan=kirim_sukses");
            exit();
        } else {
            // PERBAIKAN: Menyimpan bukti ke kolom baru 'bukti_pengiriman', bukan 'bukti_pembayaran'
            $update = mysqli_query($conn, "UPDATE pesanan SET status = 'Selesai', status_proses = 'Selesai', bukti_pengiriman = '$new_file_name' WHERE id = '$order_id'");
            if ($update) {
                header("Location: pengiriman.php?pesan=kirim_sukses");
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Input Bukti Kirim - Kurir</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil sidebar modular -->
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

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <!-- Header Judul -->
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Input Bukti Kirim</h1>
                <p class="text-xs text-gray-400">Atur pengiriman kado dan dokumentasikan bukti paket tiba pelanggan.</p>
            </div>

            <!-- Toast Success Message -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'kirim_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">Bukti pengiriman berhasil dikirim! Status pesanan kini diubah menjadi "Selesai".</p>
                </div>
            <?php endif; ?>

            <!-- Banners Mode Simulasi jika database pesanan kosong -->
            <?php if ($is_mock): ?>
                <div class="bg-blue-50 border border-blue-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-blue-500 text-lg">💡</span>
                    <p class="text-[11px] text-blue-700 font-medium">Mode Simulasi Aktif: Menampilkan tugas antar sampel (Mock Data) karena antrean pengiriman nyata di database kamu masih kosong.</p>
                </div>
            <?php endif; ?>

            <!-- --- PANEL 1: DAFTAR TUGAS ANTAR (FIGMA HAL 31 KIRI) --- -->
            <div id="panel-list-tugas" class="space-y-6">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b bg-gray-50/50 flex justify-between items-center">
                        <h3 class="text-sm font-bold text-gray-800">Antrean Pengiriman Paket</h3>
                        <span class="text-xs font-bold text-[#8B4513] bg-orange-50 px-2.5 py-1 rounded-full"><?= count($pengiriman_list); ?> Paket Siap</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <?php if (count($pengiriman_list) > 0): ?>
                            <?php foreach ($pengiriman_list as $kirim): ?>
                            <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-gray-50/30 transition-all">
                                <div class="flex gap-4 items-center">
                                    <div class="w-12 h-12 bg-orange-50 text-[#8B4513] rounded-2xl flex items-center justify-center text-xl">
                                        📦
                                    </div>
                                    <div>
                                        <span class="text-[9px] font-bold text-[#8B4513] uppercase bg-orange-50 px-2 py-0.5 rounded"><?= $kirim['id']; ?></span>
                                        <h4 class="font-bold text-sm text-gray-800 mt-1"><?= htmlspecialchars($kirim['nama_barang']); ?></h4>
                                        <p class="text-[10px] text-gray-400">Penerima: <span class="text-gray-600 font-semibold"><?= htmlspecialchars($kirim['customer']); ?></span> | Masuk: <?= date('d M Y', strtotime($kirim['tanggal'])); ?></p>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button onclick="alert('Pengantaran dibatalkan/ditolak.')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold rounded-xl transition-all">Tolak</button>
                                    <!-- Menuju ke Panel 2 (Detail Navigasi) -->
                                    <button onclick="bukaDetailAntar('<?= $kirim['id']; ?>', '<?= htmlspecialchars($kirim['customer']); ?>', '<?= htmlspecialchars($kirim['alamat_toko']); ?>', '<?= htmlspecialchars($kirim['alamat_tujuan']); ?>')" 
                                            class="px-5 py-2 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-orange-100">
                                        Antar Pesanan
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-12 text-center text-gray-400">
                                <div class="w-16 h-16 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-4 text-xl">✓</div>
                                <h4 class="font-bold text-sm">Semua Paket Terkirim!</h4>
                                <p class="text-xs text-gray-400 mt-1">Tidak ada paket yang mengantre untuk dikirim oleh kurir saat ini.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- --- PANEL 2: DETAIL NAVIGASI & ALAMAT (FIGMA HAL 31 TENGAH) --- -->
            <div id="panel-detail-antar" class="hidden space-y-6">
                <button onclick="kembaliKeList()" class="text-xs font-bold text-[#8B4513] hover:underline flex items-center gap-1.5 mb-2">
                    ← Kembali ke Daftar Antrean
                </button>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b bg-gray-50/50">
                        <h3 class="text-sm font-bold text-gray-800">Antar Pesanan (<span id="txt-detail-id">#</span>)</h3>
                    </div>

                    <!-- Area Simulasi Peta (Yogyakarta/Depok/Sleman) -->
                    <div class="w-full h-64 bg-slate-100 relative overflow-hidden flex items-center justify-center border-b">
                        <div class="absolute inset-0 opacity-20 bg-[radial-gradient(#8b4513_1px,transparent_1px)] [background-size:16px_16px]"></div>
                        <div class="text-center z-10 p-4">
                            <span class="text-3xl block mb-2">🗺️</span>
                            <h4 class="font-bold text-sm text-gray-800">Yogyakarta - Sleman - Depok Map</h4>
                            <p class="text-[10px] text-gray-400 mt-1">Simulasi rute pengiriman paket kado real-time.</p>
                        </div>
                        <div class="absolute bottom-4 right-4 bg-white/90 backdrop-blur px-3 py-1.5 rounded-xl border text-[9px] font-bold text-[#8B4513]">
                            📍 Sleman, DIY
                        </div>
                    </div>

                    <div class="p-6 space-y-6">
                        <!-- Alur Rute Titik Asal & Tujuan -->
                        <div class="relative pl-6 border-l-2 border-dashed border-[#8B4513]/30 space-y-6 text-xs">
                            <!-- Titik 1: Alamat Toko -->
                            <div class="relative">
                                <span class="absolute -left-[31px] top-0 bg-[#8B4513] text-white w-5 h-5 rounded-full flex items-center justify-center font-bold text-[9px]">1</span>
                                <h4 class="font-bold text-[#8B4513]">Alamat Toko (Asal Penjemputan)</h4>
                                <p class="text-gray-500 mt-1" id="txt-detail-asal">-</p>
                            </div>

                            <!-- Titik 2: Alamat Tujuan -->
                            <div class="relative">
                                <span class="absolute -left-[31px] top-0 bg-orange-400 text-white w-5 h-5 rounded-full flex items-center justify-center font-bold text-[9px]">2</span>
                                <h4 class="font-bold text-orange-600">Alamat Tujuan Pengiriman</h4>
                                <p class="text-gray-500 mt-1" id="txt-detail-tujuan">-</p>
                            </div>
                        </div>

                        <!-- Info Penerima & Aksi -->
                        <div class="pt-6 border-t border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs">
                            <div>
                                <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider block">Pelanggan</span>
                                <span class="font-black text-sm text-gray-800 block mt-1" id="txt-detail-penerima">Rusdi</span>
                            </div>
                            <div class="flex gap-2">
                                <a href="tel:08123456" class="p-3 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl transition-all">📞 Hubungi</a>
                                <button onclick="bukaFormBukti()" class="px-6 py-3 bg-[#8B4513] hover:bg-[#70360F] text-white font-bold rounded-xl transition-all shadow-md shadow-orange-100">
                                    Konfirmasi Pengiriman
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- --- PANEL 3: FORM UNTUK UNGGAH BUKTI KIRIM (FIGMA HAL 32) --- -->
            <div id="panel-form-bukti" class="hidden space-y-6">
                <button onclick="kembaliKeDetail()" class="text-xs font-bold text-[#8B4513] hover:underline flex items-center gap-1.5 mb-2">
                    ← Kembali ke Navigasi Rute
                </button>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden max-w-lg mx-auto">
                    <div class="p-5 border-b bg-gray-50/50">
                        <h3 class="text-sm font-bold text-gray-800">Unggah Bukti Kirim</h3>
                    </div>

                    <form action="pengiriman.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
                        <input type="hidden" name="order_id" id="form-bukti-id">

                        <!-- Input Nama Penerima -->
                        <div>
                            <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Nama Penerima Paket</label>
                            <input type="text" name="nama_penerima" id="form-bukti-nama" required placeholder="Masukkan nama penerima di sini" 
                                   class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513] font-medium">
                        </div>

                        <!-- Toggle Tipe Penerima -->
                        <div>
                            <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Hubungan Penerima</label>
                            <div class="grid grid-cols-2 gap-2 bg-gray-50 p-1 rounded-xl">
                                <label class="flex items-center justify-center gap-1.5 py-2 rounded-lg cursor-pointer transition-all bg-white shadow-sm font-bold" id="lbl-pembeli">
                                    <input type="radio" name="tipe_penerima" value="Pembeli" checked class="hidden" onclick="setTipePenerima('Pembeli')">
                                    <span>Pembeli</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 py-2 rounded-lg cursor-pointer transition-all font-bold text-gray-400" id="lbl-oranglain">
                                    <input type="radio" name="tipe_penerima" value="Orang lain" class="hidden" onclick="setTipePenerima('Orang lain')">
                                    <span>Orang Lain</span>
                                </label>
                            </div>
                        </div>

                        <!-- Upload Area Proof -->
                        <div>
                            <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Unggah Foto Bukti Paket Tiba (Wajib)</label>
                            <div class="w-full h-40 bg-gray-50 rounded-2xl flex flex-col items-center justify-center border-2 border-dashed border-gray-200 overflow-hidden relative">
                                <div id="upload-placeholder" class="text-center p-4">
                                    <span class="text-2xl block mb-1">📷</span>
                                    <span class="text-[9px] text-gray-400 font-bold uppercase tracking-wider block">Ambil / Unggah Foto</span>
                                    <span class="text-[8px] text-gray-400 block mt-0.5">Foto paket tiba di alamat atau bersama penerima</span>
                                </div>
                                <img id="preview-image" src="" alt="Pratinjau Foto" class="hidden w-full h-full object-cover">
                                <input type="file" name="foto_bukti" id="input-file-foto" required accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewFoto(this)">
                            </div>
                        </div>

                        <!-- Catatan Kurir -->
                        <div>
                            <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-2">Catatan Tambahan Kurir</label>
                            <textarea name="catatan" rows="3" placeholder="Masukkan catatan tambahan di sini (misal: ditaruh di rak sepatu)" 
                                      class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]"></textarea>
                        </div>

                        <!-- Tombol Submit -->
                        <div class="pt-2 flex gap-3">
                            <button type="button" onclick="kembaliKeDetail()" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold rounded-xl transition-all">Batal</button>
                            <button type="submit" name="submit_bukti_kirim" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white font-bold rounded-xl shadow-lg shadow-orange-100 transition-all">
                                Ajukan Bukti Kirim
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Script Hamburger Menu, Navigasi Panel & Preview Gambar -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        // --- SISTEM NAVIGASI TAB PANEL BERTAHAP ---
        let currentOrderId = '';
        let currentCustomer = '';
        let currentAsal = '';
        let currentTujuan = '';

        function bukaDetailAntar(id, customer, asal, tujuan) {
            currentOrderId = id;
            currentCustomer = customer;
            currentAsal = asal;
            currentTujuan = tujuan;

            // Update isi text di Panel 2
            document.getElementById('txt-detail-id').innerText = id;
            document.getElementById('txt-detail-penerima').innerText = customer;
            document.getElementById('txt-detail-asal').innerText = asal;
            document.getElementById('txt-detail-tujuan').innerText = tujuan;

            // Sembunyikan Panel 1, Tampilkan Panel 2
            document.getElementById('panel-list-tugas').classList.add('hidden');
            document.getElementById('panel-detail-antar').classList.remove('hidden');
        }

        function kembaliKeList() {
            document.getElementById('panel-detail-antar').classList.add('hidden');
            document.getElementById('panel-list-tugas').classList.remove('hidden');
        }

        function bukaFormBukti() {
            // Isikan nilai awal di form Panel 3
            document.getElementById('form-bukti-id').value = currentOrderId;
            document.getElementById('form-bukti-nama').value = currentCustomer;

            // Sembunyikan Panel 2, Tampilkan Panel 3
            document.getElementById('panel-detail-antar').classList.add('hidden');
            document.getElementById('panel-form-bukti').classList.remove('hidden');
        }

        function kembaliKeDetail() {
            document.getElementById('panel-form-bukti').classList.add('hidden');
            document.getElementById('panel-detail-antar').classList.remove('hidden');
        }

        // --- LOGIKA TOGGLE TIPE PENERIMA ---
        function setTipePenerima(tipe) {
            const lblPembeli = document.getElementById('lbl-pembeli');
            const lblOranglain = document.getElementById('lbl-oranglain');

            if (tipe === 'Pembeli') {
                lblPembeli.className = "flex items-center justify-center gap-1.5 py-2 rounded-lg cursor-pointer transition-all bg-white shadow-sm font-bold text-gray-800";
                lblOranglain.className = "flex items-center justify-center gap-1.5 py-2 rounded-lg cursor-pointer transition-all font-bold text-gray-400";
            } else {
                lblPembeli.className = "flex items-center justify-center gap-1.5 py-2 rounded-lg cursor-pointer transition-all font-bold text-gray-400";
                lblOranglain.className = "flex items-center justify-center gap-1.5 py-2 rounded-lg cursor-pointer transition-all bg-white shadow-sm font-bold text-gray-800";
            }
        }

        // --- LOGIKA PRATINJAU FOTO YANG DIUPLOAD ---
        function previewFoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-image').src = e.target.result;
                    document.getElementById('preview-image').classList.remove('hidden');
                    document.getElementById('upload-placeholder').classList.add('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>