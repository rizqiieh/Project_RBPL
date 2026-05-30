<?php
session_start();
include 'config.php';

// Proteksi Halaman yang Stabil
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("Location: login.php?pesan=belum_login");
    exit();
}

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['id']) ? $_SESSION['id'] : 7);

// PROSES INPUT DATABASE
// Memastikan data diproses saat tombol "Bayar Sekarang" (buat_pesanan) ditekan di Modal
if (isset($_POST['buat_pesanan'])) {
    $id_produk = $_POST['id_produk']; 
    $harga_satuan = $_POST['harga_produk']; 
    $penerima = mysqli_real_escape_string($conn, $_POST['penerima']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $tanggal_sekarang = date('Y-m-d');
    
    // Generate No Pesanan unik
    $no_pesanan = 'ORD-' . date('dmy') . rand(100, 999);

    $query_insert = "INSERT INTO pesanan (id, user_id, produk_id, nama_penerima, alamat, no_telp, catatan, total_harga, status, metode, tanggal, status_proses) 
                     VALUES ('$no_pesanan', '$user_id', '$id_produk', '$penerima', '$alamat', '$phone', '$catatan', '$harga_satuan', 'Menunggu Pembayaran', '$metode_pembayaran', '$tanggal_sekarang', 'Perlu Diproses')";
    
    if (mysqli_query($conn, $query_insert)) {
        header("Location: my_orders.php"); // Alihkan otomatis ke riwayat pesanan
        exit();
    } else {
        echo "<script>alert('Gagal menyimpan pesanan: " . mysqli_error($conn) . "');</script>";
    }
}

// AMBIL DATA PRODUK UNTUK DITAMPILKAN DI KATALOG
$query_produk = mysqli_query($conn, "SELECT * FROM produk WHERE stok > 0");
$produk_list = [];
if ($query_produk) {
    while ($row = mysqli_fetch_assoc($query_produk)) {
        $produk_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Katalog Produk - The Gift By Tia</title>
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

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <div class="mb-8">
                <h1 class="text-xl lg:text-2xl font-bold text-gray-800">Katalog Produk</h1>
                <p class="text-xs text-gray-400">Selamat datang, <span class="text-[#8B4513] font-bold"><?= htmlspecialchars($_SESSION['username'] ?? 'Pelanggan'); ?></span>! Temukan kado spesial kustomisasi untuk momen bahagiamu.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($produk_list as $produk): ?>
                <div class="bg-white rounded-3xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                    <div>
                        <div class="h-44 bg-[#FAF0E6]/30 rounded-2xl flex items-center justify-center mb-4 border border-orange-100/50">
                            <span class="text-[#8B4513]/30 font-bold text-4xl">🎁</span>
                        </div>
                        <span class="text-[9px] font-bold bg-[#FAF0E6] text-[#8B4513] px-2.5 py-1 rounded-full uppercase"><?= htmlspecialchars($produk['kategori'] ?? 'Kado'); ?></span>
                        <h3 class="font-bold text-gray-800 text-sm mt-2"><?= htmlspecialchars($produk['nama_produk']); ?></h3>
                    </div>
                    
                    <div class="mt-4 pt-4 border-t border-gray-50 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] text-gray-400 uppercase">Harga</p>
                            <p class="font-black text-[#8B4513] text-sm">Rp <?= number_format($produk['harga'], 0, ',', '.'); ?></p>
                        </div>
                        <button onclick="openCheckoutModal('<?= $produk['id']; ?>', '<?= htmlspecialchars(addslashes($produk['nama_produk'])); ?>', <?= $produk['harga']; ?>)" 
                                class="px-4 py-2 bg-[#8B4513] hover:bg-[#70360F] text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-orange-100">
                            Pesan Sekarang
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <div id="checkoutModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all overflow-y-auto">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-6 border border-gray-100 my-8">
            <div class="flex justify-between items-center border-b pb-4 mb-4">
                <h3 class="font-bold text-gray-800 text-sm flex items-center gap-1.5">
                    <span>🛍️</span> Checkout Pesanan Custom
                </h3>
                <button onclick="closeCheckoutModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            <form action="katalog.php" method="POST" class="space-y-4 text-xs">
                <input type="hidden" name="id_produk" id="form_id_produk">
                <input type="hidden" name="nama_produk" id="form_nama_produk">
                <input type="hidden" name="harga_produk" id="form_harga_produk">
                
                <div class="bg-[#FAF9F6] p-3 rounded-2xl border flex justify-between items-center">
                    <div>
                        <p class="text-[10px] text-gray-400">Produk Pilihan</p>
                        <p class="font-bold text-gray-700" id="display_nama_produk">-</p>
                    </div>
                    <p class="font-bold text-[#8B4513]" id="display_harga_produk">Rp 0</p>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400 mb-1">Nama Penerima</label>
                    <input type="text" name="penerima" required placeholder="Masukkan nama penerima" 
                           class="w-full p-2.5 bg-gray-50 border rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400 mb-1">Alamat Lengkap</label>
                    <textarea name="alamat" required placeholder="Jalan, RT/RW, Kecamatan, Kabupaten/Kota" rows="2"
                              class="w-full p-2.5 bg-gray-50 border rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]"></textarea>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400 mb-1">No. Handphone / WhatsApp</label>
                    <input type="tel" name="phone" required placeholder="Contoh: 08123456789" 
                           class="w-full p-2.5 bg-gray-50 border rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-[#8B4513] mb-1">✍️ Kustomisasi Catatan (Isi Kartu/Pita/Isian)</label>
                    <textarea name="catatan" placeholder="Tulis ucapan kado, kustomisasi warna pita, atau isian hampers disini..." rows="2"
                              class="w-full p-2.5 bg-orange-50/50 border border-orange-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513] placeholder-gray-400"></textarea>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-400 mb-2">💳 Metode Pembayaran</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100">
                            <input type="radio" name="metode_pembayaran" value="Gopay" required class="accent-[#8B4513]">
                            <span>Gopay</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100">
                            <input type="radio" name="metode_pembayaran" value="Shopee Pay" class="accent-[#8B4513]">
                            <span>Shopee Pay</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100">
                            <input type="radio" name="metode_pembayaran" value="Bank Transfer" class="accent-[#8B4513]">
                            <span>Transfer Bank</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 bg-[#FDF5E6] rounded-xl cursor-pointer hover:bg-orange-100">
                            <input type="radio" name="metode_pembayaran" value="COD" class="accent-[#8B4513]">
                            <span class="font-bold text-[#8B4513]">COD (Di Tempat)</span>
                        </label>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t">
                    <button type="button" onclick="closeCheckoutModal()" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold rounded-xl transition-all">Batal</button>
                    <button type="submit" name="buat_pesanan" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white font-bold rounded-xl shadow-lg shadow-orange-100 transition-all text-center">
                        Bayar Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');
        const modal = document.getElementById('checkoutModal');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        // Kontrol Modal Checkout
        function openCheckoutModal(id, nama, harga) {
            document.getElementById('form_id_produk').value = id;
            document.getElementById('form_nama_produk').value = nama;
            document.getElementById('form_harga_produk').value = harga;
            
            document.getElementById('display_nama_produk').innerText = nama;
            document.getElementById('display_harga_produk').innerText = 'Rp ' + parseInt(harga).toLocaleString('id-ID');
            
            modal.classList.remove('hidden');
        }

        function closeCheckoutModal() {
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>