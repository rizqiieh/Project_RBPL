<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Login - The Gift By Tia</title>
</head>
<body class="bg-[#FDF5E6] min-h-screen flex flex-col items-center justify-center p-6 font-serif">
    
    <?php if(isset($_GET['pesan']) && $_GET['pesan'] == "gagal"): ?>
        <div class="bg-white p-4 rounded-xl shadow-md border-l-4 border-red-500 mb-6 flex items-center gap-3">
            <div class="bg-red-500 text-white w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs italic">!</div>
            <div class="flex-1">
                <p class="text-[10px] font-black text-red-500 uppercase tracking-tighter">ERROR</p>
                <p class="text-xs text-gray-500">Username/Password salah</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="w-40 h-40 bg-[#FAF0E6] rounded-full flex flex-col items-center justify-center shadow-inner mb-6 border border-gray-200">
        <p class="text-xl font-bold text-gray-800 tracking-tighter">THE GIFT</p>
        <p class="text-[10px] italic text-gray-500">By Tia</p>
    </div>

    <h1 class="text-2xl mb-8 text-gray-700 tracking-tight">The Gift By Tia</h1>
    <?php if(isset($_GET['pesan']) && $_GET['pesan'] == "berhasil_regis"): ?>
    <!-- Kotak Sukses Hijau -->
    <div class="bg-white p-4 rounded-xl shadow-md border-l-4 border-green-500 mb-6 flex items-center gap-3">
        <div class="bg-green-500 text-white w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs">✓</div>
        <div class="flex-1">
            <p class="text-[10px] font-black text-green-500 uppercase tracking-tighter">SUKSES</p>
            <p class="text-xs text-gray-500">Akun berhasil dibuat. Silakan login!</p>
        </div>
    </div>
<?php endif; ?>

    <form action="proses_login.php" method="POST" class="w-full max-w-xs space-y-4">
        <input type="text" name="username" placeholder="username/email" 
               class="w-full p-3 bg-white rounded-md border border-gray-100 shadow-sm outline-none focus:ring-2 focus:ring-[#8B4513]">
        
        <input type="password" name="password" placeholder="password" 
               class="w-full p-3 bg-white rounded-md border border-gray-100 shadow-sm outline-none focus:ring-2 focus:ring-[#8B4513]">
        
        

        <button type="submit" class="w-full py-3 bg-[#8B4513] text-white rounded-md font-bold shadow-md hover:bg-[#5C4033] transition-all">
            Masuk
        </button>
    </form>

    <p class="mt-10 text-[10px] text-gray-400">© 2026 Maulana Rizqi Ma'rufi - UPN 'Veteran' Yogyakarta</p>
</body>
</html>