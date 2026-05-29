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

// --- SISTEM AUTO-MIGRATION PINTAR ---
// Memeriksa apakah kolom 'stok' sudah ada di tabel produk
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM `produk` LIKE 'stok'");
if (mysqli_num_rows($check_column) == 0) {
    // Jika belum ada, tambahkan kolom stok secara otomatis dengan nilai default 10
    mysqli_query($conn, "ALTER TABLE `produk` ADD COLUMN `stok` INT DEFAULT 10");
}

// Ambil data produk asli dari database
$query_produk = mysqli_query($conn, "SELECT * FROM produk ORDER BY id DESC");

// Fallback Mock Data jika database produk kosong agar demo tetap berjalan mulus
$is_mock = false;
if (!$query_produk || mysqli_num_rows($query_produk) == 0) {
    $is_mock = true;
    
    if (!isset($_SESSION['mock_produk_stok'])) {
        $_SESSION['mock_produk_stok'] = [
            ['id' => 1, 'nama' => 'Paket Hampers Premium A', 'kategori' => 'HAMPERS', 'harga' => 76000, 'stok' => 12, 'gambar' => ''],
            ['id' => 2, 'nama' => 'Box Kado Bunga Flanel', 'kategori' => 'DEKORASI', 'harga' => 120000, 'stok' => 3, 'gambar' => ''],
            ['id' => 3, 'nama' => 'Cangkir Keramik Aesthetic Set', 'kategori' => 'AKSESORIS', 'harga' => 85000, 'stok' => 0, 'gambar' => ''],
            ['id' => 4, 'nama' => 'Lilin Aromaterapi Lavender', 'kategori' => 'RELAKSASI', 'harga' => 35000, 'stok' => 25, 'gambar' => '']
        ];
    }
    $produk_list = $_SESSION['mock_produk_stok'];
} else {
    $produk_list = [];
    while ($row = mysqli_fetch_assoc($query_produk)) {
        $produk_list[] = $row;
    }
}

// Hitung Statistik Ringkas untuk Dashboard
$total_jenis = count($produk_list);
$total_item_stok = 0;
$stok_menipis = 0;

foreach ($produk_list as $p) {
    $total_item_stok += $p['stok'];
    if ($p['stok'] < 5) {
        $stok_menipis++;
    }
}

// --- PROSES ACTION HANDLERS (TAMBAH, EDIT, HAPUS, QUICK UPDATE) ---

// 1. Tambah Produk Baru
if (isset($_POST['tambah_produk'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    
    if ($is_mock) {
        $new_id = count($_SESSION['mock_produk_stok']) + 1;
        $_SESSION['mock_produk_stok'][] = [
            'id' => $new_id, 'nama' => $nama, 'kategori' => $kategori, 'harga' => $harga, 'stok' => $stok, 'gambar' => ''
        ];
        header("Location: stok.php?pesan=tambah_sukses");
        exit();
    } else {
        $insert = mysqli_query($conn, "INSERT INTO produk (nama, kategori, harga, stok) VALUES ('$nama', '$kategori', '$harga', '$stok')");
        if ($insert) {
            header("Location: stok.php?pesan=tambah_sukses");
            exit();
        }
    }
}

// 2. Edit Produk Lengkap
if (isset($_POST['edit_produk'])) {
    $id = $_POST['id_produk'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];

    if ($is_mock) {
        foreach ($_SESSION['mock_produk_stok'] as &$p) {
            if ($p['id'] == $id) {
                $p['nama'] = $nama;
                $p['kategori'] = $kategori;
                $p['harga'] = $harga;
                $p['stok'] = $stok;
                break;
            }
        }
        header("Location: stok.php?pesan=edit_sukses");
        exit();
    } else {
        $update = mysqli_query($conn, "UPDATE produk SET nama = '$nama', kategori = '$kategori', harga = '$harga', stok = '$stok' WHERE id = '$id'");
        if ($update) {
            header("Location: stok.php?pesan=edit_sukses");
            exit();
        }
    }
}

// 3. Quick Update Stok (Tambah/Kurang via Tombol Cepat)
if (isset($_POST['quick_stok'])) {
    $id = $_POST['id_produk'];
    $aksi = $_POST['aksi']; // 'tambah' atau 'kurang'

    if ($is_mock) {
        foreach ($_SESSION['mock_produk_stok'] as &$p) {
            if ($p['id'] == $id) {
                if ($aksi == 'tambah') $p['stok'] += 1;
                if ($aksi == 'kurang' && $p['stok'] > 0) $p['stok'] -= 1;
                break;
            }
        }
        header("Location: stok.php?pesan=stok_sukses");
        exit();
    } else {
        $operator = ($aksi == 'tambah') ? "+ 1" : "- 1";
        // Cegah nilai stok minus di database nyata
        if ($aksi == 'kurang') {
            $update = mysqli_query($conn, "UPDATE produk SET stok = CASE WHEN stok > 0 THEN stok - 1 ELSE 0 END WHERE id = '$id'");
        } else {
            $update = mysqli_query($conn, "UPDATE produk SET stok = stok + 1 WHERE id = '$id'");
        }
        if ($update) {
            header("Location: stok.php?pesan=stok_sukses");
            exit();
        }
    }
}

// 4. Hapus Produk
if (isset($_POST['hapus_produk'])) {
    $id = $_POST['id_produk'];

    if ($is_mock) {
        foreach ($_SESSION['mock_produk_stok'] as $key => $p) {
            if ($p['id'] == $id) {
                unset($_SESSION['mock_produk_stok'][$key]);
                break;
            }
        }
        $_SESSION['mock_produk_stok'] = array_values($_SESSION['mock_produk_stok']); // Reset index array
        header("Location: stok.php?pesan=hapus_sukses");
        exit();
    } else {
        $delete = mysqli_query($conn, "DELETE FROM produk WHERE id = '$id'");
        if ($delete) {
            header("Location: stok.php?pesan=hapus_sukses");
            exit();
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
    <title>Manajemen Stok - The Gift By Tia</title>
</head>
<body class="bg-[#FAF9F6] flex min-h-screen text-gray-800">

    <!-- Memanggil komponen sidebar.php yang ramping -->
    <?php include 'sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Header Mobile Ramping -->
        <header class="lg:hidden bg-white p-3 border-b flex justify-between items-center shadow-sm sticky top-0 z-30">
             <button id="hamburger-btn" class="p-2 text-[#8B4513]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
             </button>
             <span class="font-bold text-[#8B4513] text-sm">The Gift By Tia</span>
             <div class="w-8"></div> 
        </header>

        <main class="p-5 lg:p-10 w-full max-w-7xl">
            <!-- Bagian Judul Utama -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <h1 class="text-xl lg:text-2xl font-black text-gray-800">Manajemen Stok</h1>
                    <p class="text-xs text-gray-400">Atur ketersediaan hampers, dekorasi kado, dan isian hampers eksklusif.</p>
                </div>
                <!-- Tombol Tambah Produk Baru -->
                <button onclick="openTambahModal()" class="px-5 py-2.5 bg-[#8B4513] text-white rounded-xl text-xs font-bold shadow-lg shadow-orange-100 hover:bg-[#70360F] transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    Tambah Produk Baru
                </button>
            </div>

            <!-- Notifikasi Hasil Aksi -->
            <?php if (isset($_GET['pesan'])): ?>
                <div class="bg-green-50 border border-green-100 p-4 rounded-2xl mb-6 flex items-center gap-3">
                    <span class="text-green-500 font-bold">✓</span>
                    <p class="text-[11px] text-green-700 font-bold">
                        <?php 
                        if ($_GET['pesan'] == 'tambah_sukses') echo "Produk baru berhasil ditambahkan ke katalog!";
                        elseif ($_GET['pesan'] == 'edit_sukses') echo "Detail produk berhasil diperbarui!";
                        elseif ($_GET['pesan'] == 'stok_sukses') echo "Stok produk berhasil diperbarui secara cepat!";
                        elseif ($_GET['pesan'] == 'hapus_sukses') echo "Produk telah berhasil dihapus dari katalog!";
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Banners Mode Simulasi jika database produk kosong -->
            <?php if ($is_mock): ?>
                <div class="bg-blue-50 border border-blue-100 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <span class="text-blue-500 text-lg">💡</span>
                    <p class="text-[11px] text-blue-700 font-medium">Mode Simulasi Aktif: Menampilkan data stok sampel (Mock Data) karena tabel produk kamu di database masih kosong.</p>
                </div>
            <?php endif; ?>

            <!-- Grid Ringkasan Kondisi Stok -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Total Jenis Produk</p>
                    <h2 class="text-2xl font-black text-gray-800"><?= $total_jenis; ?> Model</h2>
                    <span class="text-[9px] text-gray-400">Model kado aktif di katalog</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Total Fisik Barang</p>
                    <h2 class="text-2xl font-black text-[#8B4513]"><?= $total_item_stok; ?> Pcs</h2>
                    <span class="text-[9px] text-gray-400">Total akumulasi seluruh stok</span>
                </div>
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-1">Stok Menipis & Habis</p>
                    <h2 class="text-2xl font-black <?= $stok_menipis > 0 ? 'text-red-500' : 'text-green-600'; ?>"><?= $stok_menipis; ?> Produk</h2>
                    <span class="text-[9px] text-gray-400">Perlu segera di-restock</span>
                </div>
            </div>

            <!-- TABEL MANAJEMEN STOK UTAMA -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b">
                    <h3 class="text-sm font-bold text-gray-800">Daftar Inventaris Produk</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-500">
                        <thead class="text-[10px] text-gray-400 uppercase bg-[#FAF9F6]">
                            <tr>
                                <th class="p-4">Produk</th>
                                <th class="p-4">Kategori</th>
                                <th class="p-4">Harga Jual</th>
                                <th class="p-4 text-center">Jumlah Stok</th>
                                <th class="p-4 text-center">Update Cepat</th>
                                <th class="p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($produk_list as $prod): ?>
                            <tr class="hover:bg-[#FAF9F6]/50 transition-colors">
                                <!-- Info Produk -->
                                <td class="p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-[#FAF9F6] rounded-xl flex items-center justify-center text-lg">
                                            🎁
                                        </div>
                                        <div>
                                            <span class="font-bold text-gray-800 block text-xs"><?= htmlspecialchars($prod['nama']); ?></span>
                                            <span class="text-[9px] text-gray-400">ID: #<?= $prod['id']; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <!-- Kategori -->
                                <td class="p-4">
                                    <span class="px-2.5 py-1 text-[9px] font-bold bg-orange-50 text-[#8B4513] rounded-full uppercase">
                                        <?= htmlspecialchars($prod['kategori']); ?>
                                    </span>
                                </td>
                                <!-- Harga Jual -->
                                <td class="p-4 font-bold text-gray-700">
                                    Rp <?= number_format($prod['harga'], 0, ',', '.'); ?>
                                </td>
                                <!-- Jumlah Stok -->
                                <td class="p-4 text-center">
                                    <span class="text-xs font-black px-3 py-1 rounded-lg <?= 
                                        $prod['stok'] == 0 ? 'bg-red-50 text-red-500' : (
                                        $prod['stok'] < 5 ? 'bg-amber-50 text-amber-600' : 'bg-green-50 text-green-600'
                                        ) ?>">
                                        <?= $prod['stok']; ?> Pcs
                                    </span>
                                </td>
                                <!-- Update Cepat Stok (Plus Minus) -->
                                <td class="p-4 text-center">
                                    <div class="flex justify-center items-center gap-1">
                                        <!-- Tombol Kurang -->
                                        <form action="stok.php" method="POST" class="inline">
                                            <input type="hidden" name="id_produk" value="<?= $prod['id']; ?>">
                                            <input type="hidden" name="aksi" value="kurang">
                                            <button type="submit" name="quick_stok" class="w-7 h-7 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg font-black transition-colors">-</button>
                                        </form>
                                        <!-- Tombol Tambah -->
                                        <form action="stok.php" method="POST" class="inline">
                                            <input type="hidden" name="id_produk" value="<?= $prod['id']; ?>">
                                            <input type="hidden" name="aksi" value="tambah">
                                            <button type="submit" name="quick_stok" class="w-7 h-7 bg-amber-50 hover:bg-[#FDF5E6] text-[#8B4513] rounded-lg font-black transition-colors">+</button>
                                        </form>
                                    </div>
                                </td>
                                <!-- Tombol Sunting & Hapus -->
                                <td class="p-4 text-center">
                                    <div class="flex justify-center gap-2">
                                        <!-- Edit -->
                                        <button onclick="openEditModal(<?= $prod['id']; ?>, '<?= htmlspecialchars(addslashes($prod['nama'])); ?>', '<?= htmlspecialchars($prod['kategori']); ?>', <?= $prod['harga']; ?>, <?= $prod['stok']; ?>)" 
                                                class="p-2 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-xl transition-all">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        </button>
                                        <!-- Hapus -->
                                        <button onclick="openHapusModal(<?= $prod['id']; ?>, '<?= htmlspecialchars(addslashes($prod['nama'])); ?>')" 
                                                class="p-2 bg-red-50 hover:bg-red-100 text-red-500 rounded-xl transition-all">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL 1: TAMBAH PRODUK BARU -->
    <div id="tambahModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden border border-gray-100 animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b bg-[#FAF9F6] flex justify-between items-center">
                <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                    <span class="p-1 bg-amber-50 rounded-lg text-[#8B4513]">📦</span> Tambah Produk Baru
                </h3>
                <button onclick="closeTambahModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
            
            <form action="stok.php" method="POST" class="p-6 space-y-4 text-xs">
                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Nama Produk</label>
                    <input type="text" name="nama" required placeholder="Contoh: Hampers Kado Wisuda Set" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Kategori</label>
                        <select name="kategori" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                            <option value="HAMPERS">HAMPERS</option>
                            <option value="DEKORASI">DEKORASI</option>
                            <option value="AKSESORIS">AKSESORIS</option>
                            <option value="RELAKSASI">RELAKSASI</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Jumlah Stok Awal</label>
                        <input type="number" name="stok" required min="0" value="10" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Harga Jual (Rp)</label>
                    <input type="number" name="harga" required placeholder="Contoh: 85000" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeTambahModal()" class="flex-1 py-2.5 bg-gray-100 text-gray-600 font-bold rounded-xl">Batal</button>
                    <button type="submit" name="tambah_produk" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white font-bold rounded-xl shadow-lg shadow-orange-100">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT DETAIL PRODUK -->
    <div id="editModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden border border-gray-100">
            <div class="p-6 border-b bg-[#FAF9F6] flex justify-between items-center">
                <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                    <span class="p-1 bg-amber-50 rounded-lg text-[#8B4513]">✏️</span> Edit Detail Produk
                </h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
            
            <form action="stok.php" method="POST" class="p-6 space-y-4 text-xs">
                <input type="hidden" name="id_produk" id="edit_id">

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Nama Produk</label>
                    <input type="text" name="nama" id="edit_nama" required class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Kategori</label>
                        <select name="kategori" id="edit_kategori" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                            <option value="HAMPERS">HAMPERS</option>
                            <option value="DEKORASI">DEKORASI</option>
                            <option value="AKSESORIS">AKSESORIS</option>
                            <option value="RELAKSASI">RELAKSASI</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Jumlah Stok</label>
                        <input type="number" name="stok" id="edit_stok" required min="0" class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Harga Jual (Rp)</label>
                    <input type="number" name="harga" id="edit_harga" required class="w-full p-2.5 bg-[#FAF9F6] border border-gray-100 rounded-xl outline-none focus:ring-1 focus:ring-[#8B4513]">
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeEditModal()" class="flex-1 py-2.5 bg-gray-100 text-gray-600 font-bold rounded-xl">Batal</button>
                    <button type="submit" name="edit_produk" class="flex-1 py-2.5 bg-[#8B4513] hover:bg-[#70360F] text-white font-bold rounded-xl shadow-lg shadow-orange-100">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: HAPUS PRODUK -->
    <div id="hapusModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl p-6 border border-gray-100 text-center text-xs">
            <div class="bg-red-50 text-red-500 w-16 h-16 rounded-full flex items-center justify-center text-2xl mx-auto mb-4 font-bold">!</div>
            <h3 class="font-black text-gray-800 text-sm mb-1">Konfirmasi Hapus Produk</h3>
            <p class="text-gray-400 mb-6 leading-relaxed">Apakah kamu yakin ingin menghapus <span class="font-bold text-gray-700" id="hapus_nama_produk">Produk</span>? Tindakan ini tidak dapat dibatalkan.</p>

            <form action="stok.php" method="POST">
                <input type="hidden" name="id_produk" id="hapus_id">
                <div class="flex gap-3">
                    <button type="button" onclick="closeHapusModal()" class="flex-1 py-2.5 bg-gray-100 text-gray-600 font-bold rounded-xl">Batal</button>
                    <button type="submit" name="hapus_produk" class="flex-1 py-2.5 bg-red-500 hover:bg-red-600 text-white font-bold rounded-xl">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Hamburger Menu & Operasi Modal -->
    <script>
        const btn = document.getElementById('hamburger-btn');
        const sidebar = document.getElementById('sidebar-main');

        if(btn) btn.onclick = () => sidebar.classList.toggle('-translate-x-full');

        document.addEventListener('click', (e) => {
            if (sidebar && !sidebar.contains(e.target) && btn && !btn.contains(e.target) && window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
            }
        });

        // Pengendali Modal Tambah
        function openTambahModal() {
            document.getElementById('tambahModal').classList.remove('hidden');
        }
        function closeTambahModal() {
            document.getElementById('tambahModal').classList.add('hidden');
        }

        // Pengendali Modal Edit
        function openEditModal(id, nama, kategori, harga, stok) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_kategori').value = kategori;
            document.getElementById('edit_harga').value = harga;
            document.getElementById('edit_stok').value = stok;
            document.getElementById('editModal').classList.remove('hidden');
        }
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // Pengendali Modal Hapus
        function openHapusModal(id, nama) {
            document.getElementById('hapus_id').value = id;
            document.getElementById('hapus_nama_produk').innerText = nama;
            document.getElementById('hapusModal').classList.remove('hidden');
        }
        function closeHapusModal() {
            document.getElementById('hapusModal').classList.add('hidden');
        }
    </script>
</body>
</html>