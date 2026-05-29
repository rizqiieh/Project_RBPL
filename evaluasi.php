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

// Ambil rating dari database jika tabel evaluasi sudah ada
$query_rating = mysqli_query($conn, "SELECT * FROM ulasan ORDER BY id DESC");

// --- SOLUSI: Definisikan data evaluasi tim di luar block IF agar selalu terbaca dan tidak menimbulkan warning ---
$produksi_eval = [
    ['nama' => 'Sri Utami (Produksi 1)', 'selesai' => 28, 'kecepatan' => 'Sangat Cepat', 'error_rate' => '0%'],
    ['nama' => 'Bambang (Produksi 2)', 'selesai' => 22, 'kecepatan' => 'Cepat', 'error_rate' => '4%']
];

$kurir_eval = [
    ['nama' => 'Wahyu (Kurir Internal)', 'pengiriman' => 18, 'rating_avg' => '4.8/5.0', 'on_time' => '100%'],
    ['nama' => 'JNE / J&T Express', 'pengiriman' => 15, 'rating_avg' => '4.2/5.0', 'on_time' => '85%']
];

// Deteksi apakah kita menggunakan data simulasi (Mock Data) untuk ulasan pelanggan
$is_mock = false;
if (!$query_rating || mysqli_num_rows($query_rating) == 0) {
    $is_mock = true;
    
    // Inisialisasi data simulasi di session agar balasan bisa disimpan sementara saat demo
    if (!isset($_SESSION['mock_ulasan'])) {
        $_SESSION['mock_ulasan'] = [
            [
                'id' => 1, 
                'pelanggan' => 'Syafira Putri', 
                'tanggal' => '2026-05-25', 
                'bintang' => 5, 
                'komentar' => 'Suka banget sama bungkus kadonya, rapi dan elegan banget! Sangat direkomendasikan.',
                'balasan' => ''
            ],
            [
                'id' => 2, 
                'pelanggan' => 'Reza Fahlevi', 
                'tanggal' => '2026-05-23', 
                'bintang' => 4, 
                'komentar' => 'Isian box kado lengkap, pengerjaan cepat. Cuma kurirnya agak sore kirimnya.',
                'balasan' => 'Terima kasih banyak Mas Reza atas ulasan dan masukannya! Kami akan segera mengevaluasi tim pengiriman agar dapat mengantar kado lebih awal ke depannya.'
            ],
            [
                'id' => 3, 
                'pelanggan' => 'Mega Utami', 
                'tanggal' => '2026-05-21', 
                'bintang' => 5, 
                'komentar' => 'Fast respon adminnya ramah banget. Sukses terus The Gift By Tia!',
                'balasan' => ''
            ],
            [
                'id' => 4, 
                'pelanggan' => 'Andika Prasetya', 
                'tanggal' => '2026-05-18', 
                'bintang' => 3, 
                'komentar' => 'Kertas kado luar ada sobek dikit di ujungnya, tapi dalamnya aman. Semoga bisa ditingkatkan.',
                'balasan' => ''
            ]
        ];
    }
    $rating_data = $_SESSION['mock_ulasan'];
} else {
    // Jika menggunakan database asli, kita parsing datanya
    $rating_data = [];
    while ($row = mysqli_fetch_assoc($query_rating)) {
        $rating_data[] = [
            'id' => $row['id'],
            'pelanggan' => $row['nama_pelanggan'],
            'tanggal' => $row['tanggal'],
            'bintang' => $row['rating'],
            'komentar' => $row['ulasan'],
            'balasan' => isset($row['balasan']) ? $row['balasan'] : ''
        ];
    }
}

// PROSES PENYIMPANAN BALASAN (Form Handlers)
if (isset($_POST['kirim_balasan'])) {
    $id_ulasan = $_POST['id_ulasan'];
    $balasan_teks = $_POST['isi_balasan'];

    if ($is_mock) {
        // Simpan balasan ke dalam session simulasi
        foreach ($_SESSION['mock_ulasan'] as &$ulasan) {
            if ($ulasan['id'] == $id_ulasan) {
                $ulasan['balasan'] = $balasan_teks;
                break;
            }
        }
        header("Location: evaluasi.php?pesan=balasan_sukses");
        exit();
    } else {
        // Simpan ke database nyata (Membutuhkan kolom 'balasan' pada tabel 'ulasan')
        $balasan_db = mysqli_real_escape_string($conn, $balasan_teks);
        $id_db = mysqli_real_escape_string($conn, $id_ulasan);
        
        // Jalankan query update
        $update = mysqli_query($conn, "UPDATE ulasan SET balasan = '$balasan_db' WHERE id = '$id_db'");
        if ($update) {
            header("Location: evaluasi.php?pesan=balasan_sukses");
        } else {
            // Jika kolom balasan belum dibuat di DB, kita buat alert/pesan error yang aman
            header("Location: evaluasi.php?pesan=db_error");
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
    <title>Evaluasi Pelayanan - The Gift By Tia</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil Sidebar yang ramping -->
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
            <!-- Judul Laporan -->
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Laporan Evaluasi Pelayanan</h1>
                <p class="text-xs text-gray-400">Evaluasi kepuasan pelanggan dan produktivitas kinerja tim operasional.</p>
            </div>

            <!-- Toast Notification / Notifikasi Berhasil Balas -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'balasan_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-8 flex items-center gap-3 animate-pulse">
                    <span class="text-green-500 text-lg">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">Balasan ulasan berhasil disimpan dan ditampilkan ke pelanggan!</p>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'db_error'): ?>
                <div class="bg-red-50 border border-red-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-red-500 text-lg">⚠️</span>
                    <p class="text-[11px] text-red-700 font-bold">Gagal menyimpan ke database! Pastikan kolom 'balasan' (VARCHAR/TEXT) sudah kamu tambahkan di tabel 'ulasan' phpMyAdmin.</p>
                </div>
            <?php endif; ?>

            <!-- Tampilan Notifikasi jika memakai Mock Data untuk demo -->
            <?php if ($is_mock): ?>
                <div class="bg-blue-50 border border-blue-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-blue-500 text-lg">💡</span>
                    <p class="text-[11px] text-blue-700 font-medium">Mode Simulasi Aktif: Menampilkan data statistik kinerja & ulasan sampel karena database ulasan kamu belum dikonfigurasi.</p>
                </div>
            <?php endif; ?>

            <!-- Scorecard Kepuasan & Rating -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 text-center">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-2">Rata-Rata Kepuasan</p>
                    <h2 class="text-3xl font-black text-[#8B4513]">4.7 <span class="text-lg font-normal text-gray-400">/ 5.0</span></h2>
                    <div class="flex justify-center gap-1 mt-2 text-yellow-400">
                        ★★★★★
                    </div>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 text-center">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-2">Ketepatan Pengiriman</p>
                    <h2 class="text-3xl font-black text-[#1E3A8A]">92.5%</h2>
                    <span class="text-[9px] text-green-500 font-semibold mt-1 inline-block">Sangat Baik (Tepat Waktu)</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 text-center">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-2">Akurasi Kemasan</p>
                    <h2 class="text-3xl font-black text-gray-800">98.0%</h2>
                    <span class="text-[9px] text-gray-400 mt-1 inline-block">Sesuai Permintaan Pelanggan</span>
                </div>
            </div>

            <!-- KINERJA OPERASIONAL TIM -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Tim Produksi Card -->
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <h3 class="text-sm font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <span class="p-1 bg-amber-50 rounded-lg text-[#8B4513]">📦</span> Kinerja Tim Produksi (Pengemasan)
                    </h3>
                    <div class="space-y-4">
                        <?php foreach($produksi_eval as $prod): ?>
                            <div class="p-3 bg-[#FAF9F6] rounded-2xl flex justify-between items-center">
                                <div>
                                    <h4 class="font-bold text-xs text-gray-700"><?= $prod['nama']; ?></h4>
                                    <p class="text-[9px] text-gray-400">Kecepatan: <span class="text-gray-600 font-semibold"><?= $prod['kecepatan']; ?></span></p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold text-[#8B4513] block"><?= $prod['selesai']; ?> Kado Selesai</span>
                                    <span class="text-[8px] px-1.5 py-0.5 bg-red-50 text-red-600 rounded font-semibold">Tingkat Error: <?= $prod['error_rate']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Kurir / Jasa Pengiriman Card -->
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <h3 class="text-sm font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <span class="p-1 bg-blue-50 rounded-lg text-[#1E3A8A]">🚚</span> Kinerja Kurir & Pengiriman
                    </h3>
                    <div class="space-y-4">
                        <?php foreach($kurir_eval as $kurir): ?>
                            <div class="p-3 bg-[#FAF9F6] rounded-2xl flex justify-between items-center">
                                <div>
                                    <h4 class="font-bold text-xs text-gray-700"><?= $kurir['nama']; ?></h4>
                                    <p class="text-[9px] text-gray-400">Ketepatan Waktu: <span class="text-green-600 font-semibold"><?= $kurir['on_time']; ?></span></p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold text-[#1E3A8A] block"><?= $kurir['pengiriman']; ?> Pengantaran</span>
                                    <span class="text-[8px] px-1.5 py-0.5 bg-yellow-50 text-yellow-700 rounded font-semibold">Rating Pelayanan: <?= $kurir['rating_avg']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- SEKSI ULASAN & MASUKAN PELANGGAN -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b">
                    <h3 class="text-sm font-bold text-gray-800">Ulasan & Masukan Pelanggan</h3>
                </div>
                
                <div class="p-5 space-y-6">
                    <?php foreach($rating_data as $ulasan): ?>
                        <div class="p-5 bg-white rounded-2xl border-l-4 border-[#8B4513] shadow-sm hover:shadow-md transition-all flex flex-col justify-between gap-4">
                            
                            <!-- Header Ulasan -->
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-bold text-sm text-gray-800"><?= htmlspecialchars($ulasan['pelanggan']); ?></h4>
                                    <span class="text-[9px] text-gray-400"><?= date('d M Y', strtotime($ulasan['tanggal'])); ?></span>
                                </div>
                                <div class="text-yellow-400 text-xs tracking-wider">
                                    <?= str_repeat('★', $ulasan['bintang']) . str_repeat('☆', 5 - $ulasan['bintang']); ?>
                                </div>
                            </div>
                            
                            <!-- Isi Komentar -->
                            <p class="text-xs text-gray-600 italic leading-relaxed">"<?= htmlspecialchars($ulasan['komentar']); ?>"</p>

                            <!-- Menampilkan Balasan Owner jika sudah ada -->
                            <?php if (!empty($ulasan['balasan'])): ?>
                                <div class="mt-2 p-3 bg-amber-50/50 rounded-xl border border-amber-100/50">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="text-[10px] font-bold text-[#8B4513]">Tanggapan Toko:</span>
                                        <span class="text-[8px] bg-amber-100 text-[#8B4513] font-bold px-1.5 py-0.5 rounded-full">Owner</span>
                                    </div>
                                    <p class="text-xs text-gray-700"><?= htmlspecialchars($ulasan['balasan']); ?></p>
                                </div>
                            <?php endif; ?>

                            <!-- Tombol Berikan Balasan -->
                            <div class="flex justify-end mt-2">
                                <button onclick="openReplyModal(<?= $ulasan['id']; ?>, '<?= htmlspecialchars($ulasan['pelanggan']); ?>', '<?= htmlspecialchars(addslashes($ulasan['komentar'])); ?>')" 
                                        class="px-5 py-2 bg-[#FDF5E6] hover:bg-[#FBE9D0] text-[#8B4513] text-xs font-bold rounded-xl transition-all flex items-center gap-1.5 border border-[#8B4513]/10">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" /></svg>
                                    <?= empty($ulasan['balasan']) ? 'Berikan Balasan' : 'Ubah Balasan' ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL POPUP: BERIKAN BALASAN -->
    <div id="replyModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden border border-gray-100 animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center bg-[#FAF9F6]">
                <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                    <span class="p-1 bg-amber-50 rounded-lg text-[#8B4513]">💬</span> Tanggapi Ulasan Pelanggan
                </h3>
                <button onclick="closeReplyModal()" class="text-gray-400 hover:text-gray-600 text-lg">✕</button>
            </div>
            
            <form action="evaluasi.php" method="POST" class="p-6 space-y-4">
                <!-- ID Ulasan Tersembunyi -->
                <input type="hidden" name="id_ulasan" id="modal_id_ulasan">

                <!-- Detail Ulasan Pelanggan -->
                <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1" id="modal_nama_pelanggan">Ulasan Pelanggan</p>
                    <p class="text-xs text-gray-600 italic" id="modal_komentar_pelanggan">"Komentar"</p>
                </div>

                <!-- Input Textarea Balasan -->
                <div>
                    <label class="block text-[10px] text-[#8B4513] font-bold uppercase tracking-wider mb-2">Tulis Tanggapan Resmi Toko</label>
                    <textarea name="isi_balasan" id="modal_isi_balasan" rows="4" required placeholder="Tulis ucapan terima kasih atau solusi untuk pelanggan..." class="w-full p-3 bg-gray-50/50 border border-gray-100 rounded-2xl text-xs focus:ring-1 focus:ring-[#8B4513] focus:border-[#8B4513] outline-none transition-all leading-relaxed"></textarea>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeReplyModal()" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold rounded-xl transition-all">Batal</button>
                    <button type="submit" name="kirim_balasan" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl shadow-lg shadow-orange-100 transition-all">Kirim Tanggapan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Hamburger & Modal -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        // Logika Pengoperasian Modal Balasan
        function openReplyModal(id, nama, komentar) {
            document.getElementById('modal_id_ulasan').value = id;
            document.getElementById('modal_nama_pelanggan').innerText = 'Ulasan dari: ' + nama;
            document.getElementById('modal_komentar_pelanggan').innerText = '"' + komentar + '"';
            
            // Cari apakah sudah ada balasan lama untuk di-edit
            const replyModal = document.getElementById('replyModal');
            replyModal.classList.remove('hidden');
        }

        function closeReplyModal() {
            document.getElementById('replyModal').classList.add('hidden');
            document.getElementById('modal_isi_balasan').value = '';
        }
    </script>
</body>
</html>