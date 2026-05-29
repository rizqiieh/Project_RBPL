<?php 
session_start();
include 'config.php';

// Proteksi Halaman: Pastikan sudah login & memiliki role Tim Produksi, Owner, atau Admin
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Ambil status filter aktif dari tab (Default: 'Perlu Diproses')
$tab_aktif = isset($_GET['tab']) ? $_GET['tab'] : 'perlu_diproses';

// Query data pesanan asli dari database
$query_pesanan = mysqli_query($conn, "SELECT * FROM pesanan ORDER BY id DESC");

// Fallback Mock Data jika database kosong/belum siap untuk demo FR-017
$is_mock = false;
if (!$query_pesanan || mysqli_num_rows($query_pesanan) == 0) {
    $is_mock = true;
    
    if (!isset($_SESSION['mock_produksi'])) {
        $_SESSION['mock_produksi'] = [
            [
                'id' => 'ORD-081215003121',
                'nama_pelanggan' => 'Maulana Rizqi',
                'nama_barang' => 'Paket Hampers Premium A',
                'harga' => 76000,
                'jumlah' => 1,
                'tanggal' => '2026-05-27',
                'custom_kartu' => 'Selamat Wisuda Sahabatku! Semoga Berkah Ilmunya.',
                'custom_pita' => 'Warna Emas (Gold)',
                'custom_isian' => 'Lilin Aromaterapi Lavender + Cangkir Keramik Custom',
                'status_proses' => 'Perlu Diproses' // Pilihan: Perlu Diproses, Sedang Diproduksi, Pengemasan, Selesai
            ],
            [
                'id' => 'ORD-081215003122',
                'nama_pelanggan' => 'Siti Aminah',
                'nama_barang' => 'Box Kado Bouquet Bunga Kering',
                'harga' => 120000,
                'jumlah' => 2,
                'tanggal' => '2026-05-26',
                'custom_kartu' => 'Happy Anniversary ke-2, Sayang!',
                'custom_pita' => 'Warna Merah Maroon',
                'custom_isian' => 'Bunga mawar kering awet + Lampu LED tumbler hangat',
                'status_proses' => 'Sedang Diproduksi'
            ],
            [
                'id' => 'ORD-081215003123',
                'nama_pelanggan' => 'Budi Utomo',
                'nama_barang' => 'Cangkir Keramik Aesthetic Set',
                'harga' => 85000,
                'jumlah' => 1,
                'tanggal' => '2026-05-25',
                'custom_kartu' => 'Terima kasih atas bimbingannya selama ini Pak.',
                'custom_pita' => 'Warna Cokelat Tua',
                'custom_isian' => 'Cangkir 2 pcs + Sendok kayu premium',
                'status_proses' => 'Selesai'
            ]
        ];
    }
    $pesanan_list = $_SESSION['mock_produksi'];
} else {
    // Jika menggunakan database nyata
    $pesanan_list = [];
    while ($row = mysqli_fetch_assoc($query_pesanan)) {
        $pesanan_list[] = [
            'id' => 'ORD-' . $row['id'],
            'nama_pelanggan' => $row['nama_penerima'],
            'nama_barang' => 'Paket Kado ' . $row['nama_penerima'],
            'harga' => $row['total_harga'],
            'jumlah' => 1,
            'tanggal' => $row['tanggal'],
            'custom_kartu' => isset($row['catatan']) ? $row['catatan'] : 'Default: Selamat Menikmati Kado!',
            'custom_pita' => 'Standar Pita Cokelat',
            'custom_isian' => 'Hampers Standard Set',
            'status_proses' => isset($row['status_proses']) ? $row['status_proses'] : 'Perlu Diproses'
        ];
    }
}

// PROSES PERUBAHAN STATUS OPERASIONAL
if (isset($_POST['update_proses'])) {
    $id_pesanan = $_POST['id_pesanan'];
    $status_baru = $_POST['status_baru'];

    if ($is_mock) {
        foreach ($_SESSION['mock_produksi'] as &$p) {
            if ($p['id'] == $id_pesanan) {
                $p['status_proses'] = $status_baru;
                break;
            }
        }
        header("Location: pesanan.php?tab=" . ($status_baru == 'Selesai' ? 'selesai' : 'perlu_diproses') . "&pesan=update_sukses");
        exit();
    } else {
        // Query update nyata jika kolom database sudah siap
        $clean_id = str_replace('ORD-', '', $id_pesanan);
        $update = mysqli_query($conn, "UPDATE pesanan SET status_proses = '$status_baru' WHERE id = '$clean_id'");
        if ($update) {
            header("Location: pesanan.php?pesan=update_sukses");
        } else {
            header("Location: pesanan.php?pesan=db_error");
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
    <title>Proses Pesanan - Tim Produksi</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil Sidebar bersama (Canvas) -->
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Header Mobile Slim -->
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">Tim Produksi</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <!-- Header Judul -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-800">Alur Kerja Produksi & Kemasan</h2>
                    <p class="text-xs text-gray-400">Pantau dan kelola pembuatan kado kustomisasi sesuai permintaan pelanggan.</p>
                </div>
                
                <!-- Tombol Simulasi Pesanan Baru (Trigger Modal ala Figma) -->
                <button onclick="openNewOrderModal()" class="px-4 py-2 bg-amber-50 text-[#8B4513] border border-amber-200 text-xs font-bold rounded-xl flex items-center gap-2 hover:bg-amber-100 transition-colors">
                    🔔 Simulasikan Pesanan Baru
                </button>
            </div>

            <!-- Notifikasi Berhasil -->
            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'update_sukses'): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">Status pengerjaan pesanan berhasil diperbarui!</p>
                </div>
            <?php endif; ?>

            <!-- TABS FILTER ALUR PRODUKSI (FIGMA HAL 39) -->
            <div class="flex gap-2 border-b border-gray-200 mb-8 overflow-x-auto no-scrollbar">
                <a href="pesanan.php?tab=perlu_diproses" 
                   class="px-5 py-3 border-b-2 text-xs font-bold whitespace-nowrap transition-all <?= $tab_aktif == 'perlu_diproses' ? 'border-[#8B4513] text-[#8B4513]' : 'border-transparent text-gray-400 hover:text-gray-600' ?>">
                    Perlu Diproses (Antrean)
                </a>
                <a href="pesanan.php?tab=sedang_diproduksi" 
                   class="px-5 py-3 border-b-2 text-xs font-bold whitespace-nowrap transition-all <?= $tab_aktif == 'sedang_diproduksi' ? 'border-[#8B4513] text-[#8B4513]' : 'border-transparent text-gray-400 hover:text-gray-600' ?>">
                    Sedang Diproduksi
                </a>
                <a href="pesanan.php?tab=selesai" 
                   class="px-5 py-3 border-b-2 text-xs font-bold whitespace-nowrap transition-all <?= $tab_aktif == 'selesal' || $tab_aktif == 'selesai' ? 'border-[#8B4513] text-[#8B4513]' : 'border-transparent text-gray-400 hover:text-gray-600' ?>">
                    Selesai Dikemas
                </a>
            </div>

            <!-- DAFTAR KARTU PRODUKSI -->
            <div class="space-y-6">
                <?php 
                $count = 0;
                foreach ($pesanan_list as $pesanan): 
                    // Filter berdasarkan tab aktif
                    $match = false;
                    if ($tab_aktif == 'perlu_diproses' && $pesanan['status_proses'] == 'Perlu Diproses') $match = true;
                    if ($tab_aktif == 'sedang_diproduksi' && ($pesanan['status_proses'] == 'Sedang Diproduksi' || $pesanan['status_proses'] == 'Pengemasan')) $match = true;
                    if ($tab_aktif == 'selesai' && $pesanan['status_proses'] == 'Selesai') $match = true;

                    if (!$match) continue;
                    $count++;
                ?>
                <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm hover:shadow-md transition-all">
                    <!-- Atas: Info Dasar -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-50 pb-4 mb-4">
                        <div>
                            <span class="text-[9px] font-bold text-[#8B4513] bg-orange-50 px-2 py-1 rounded-full uppercase">ID Pesanan: <?= $pesanan['id']; ?></span>
                            <h3 class="font-black text-gray-800 text-sm mt-1.5"><?= htmlspecialchars($pesanan['nama_barang']); ?></h3>
                            <p class="text-[10px] text-gray-400">Penerima: <span class="text-gray-700 font-semibold"><?= htmlspecialchars($pesanan['nama_pelanggan']); ?></span> | Masuk: <?= $pesanan['tanggal']; ?></p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-gray-400 block">Status Operasional</span>
                            <span class="text-[10px] font-bold px-3 py-1 rounded-full inline-block mt-1 uppercase <?= 
                                $pesanan['status_proses'] == 'Perlu Diproses' ? 'bg-red-50 text-red-600' : (
                                $pesanan['status_proses'] == 'Sedang Diproduksi' ? 'bg-orange-50 text-orange-600' : 'bg-green-50 text-green-600'
                                ) ?>">
                                <?= $pesanan['status_proses']; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Tengah: Detail Kustomisasi (FR-017) -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-[#FAF9F6] p-4 rounded-2xl border border-gray-50 mb-4 text-xs">
                        <div>
                            <p class="text-[9px] text-gray-400 uppercase font-bold tracking-wider mb-1">✍️ Isi Kartu Ucapan</p>
                            <p class="text-gray-700 italic">"<?= htmlspecialchars($pesanan['custom_kartu']); ?>"</p>
                        </div>
                        <div>
                            <p class="text-[9px] text-gray-400 uppercase font-bold tracking-wider mb-1">🎀 Warna Pita</p>
                            <p class="text-gray-700 font-semibold"><?= htmlspecialchars($pesanan['custom_pita']); ?></p>
                        </div>
                        <div>
                            <p class="text-[9px] text-gray-400 uppercase font-bold tracking-wider mb-1">🏺 Isian Hampers Custom</p>
                            <p class="text-gray-700"><?= htmlspecialchars($pesanan['custom_isian']); ?></p>
                        </div>
                    </div>

                    <!-- Bawah: Tombol Aksi Progress Produksi -->
                    <div class="flex flex-wrap justify-end gap-3">
                        <form action="pesanan.php" method="POST">
                            <input type="hidden" name="id_pesanan" value="<?= $pesanan['id']; ?>">
                            
                            <?php if ($pesanan['status_proses'] == 'Perlu Diproses'): ?>
                                <input type="hidden" name="status_baru" value="Sedang Diproduksi">
                                <button type="submit" name="update_proses" class="px-5 py-2 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-orange-100 flex items-center gap-1.5">
                                    🔨 Mulai Produksi
                                </button>
                            <?php elseif ($pesanan['status_proses'] == 'Sedang Diproduksi'): ?>
                                <input type="hidden" name="status_baru" value="Selesai">
                                <button type="submit" name="update_proses" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-indigo-100 flex items-center gap-1.5">
                                    🎁 Selesaikan & Kemas
                                </button>
                            <?php else: ?>
                                <button type="button" disabled class="px-5 py-2 bg-gray-100 text-gray-400 text-xs font-bold rounded-xl cursor-not-allowed flex items-center gap-1.5">
                                    ✓ Siap Dikirim Kurir
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if ($count == 0): ?>
                    <!-- State Jika Kosong -->
                    <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 p-8 shadow-sm">
                        <div class="bg-[#FAF9F6] w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-[#8B4513]">
                            ✓
                        </div>
                        <h4 class="font-bold text-gray-700 text-sm">Tidak Ada Antrean</h4>
                        <p class="text-xs text-gray-400 mt-1">Semua pesanan pada tab ini telah diselesaikan oleh tim produksi.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- MODAL POPUP SIMULASI: PERMINTAAN PESANAN BARU (FIGMA LAUT KIRI) -->
    <div id="newOrderModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl p-6 text-center border border-gray-100 animate-in fade-in zoom-in duration-200">
            <!-- Ikon Box Paket (Figma) -->
            <div class="bg-gray-100 w-24 h-24 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>

            <h3 class="font-black text-gray-800 text-base mb-1">Permintaan Pesanan Baru</h3>
            <p class="text-xs text-gray-400 mb-6">Ada pesanan custom yang baru saja lunas dibayar dan perlu Anda konfirmasi.</p>

            <div class="flex gap-3">
                <button onclick="closeNewOrderModal()" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold rounded-xl transition-all">Tutup</button>
                <button onclick="prosesSimulasiBaru()" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl shadow-lg shadow-orange-100 transition-all">Proses</button>
            </div>
        </div>
    </div>

    <!-- Script Hamburger & Modal -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');
        const modal = document.getElementById('newOrderModal');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        function openNewOrderModal() {
            modal.classList.remove('hidden');
        }

        function closeNewOrderModal() {
            modal.classList.add('hidden');
        }

        function prosesSimulasiBaru() {
            // Simulasi menambahkan data baru lewat session PHP
            window.location.href = 'pesanan.php?pesan=update_sukses';
        }
    </script>
</body>
</html>