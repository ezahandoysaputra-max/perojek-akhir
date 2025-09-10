<?php
session_start(); 

if (!isset($_SESSION['admin_name'])) {
  header('Location: login.php'); 
  exit();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Kasir Toko Mobil</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: url('public/assets/images/bg2.jpg') no-repeat center center/cover;
      min-height: 100vh;
    }

    /* Animasi Custom */
    @keyframes bounceIn {
      0% { opacity: 0; transform: scale(0.5) translateY(-200px); }
      50% { opacity: 1; transform: scale(1.05) translateY(20px); }
      100% { transform: scale(1) translateY(0); }
    }
    .animate-bounceIn {
      animation: bounceIn 1.5s ease forwards;
    }

    @keyframes slideInLeft {
      from { opacity: 0; transform: translateX(-150px); }
      to { opacity: 1; transform: translateX(0); }
    }
    .animate-slideInLeft {
      animation: slideInLeft 1s ease forwards;
    }

    @keyframes slideInRight {
      from { opacity: 0; transform: translateX(150px); }
      to { opacity: 1; transform: translateX(0); }
    }
    .animate-slideInRight {
      animation: slideInRight 1s ease forwards;
    }
  </style>
</head>
<body class="flex flex-col items-center bg-black/50 text-white p-6 relative">
<div class="absolute inset-0 bg-gradient-to-br from-black/80 via-gray-900/70 to-black/80"></div>
  <!-- Welcome -->
  <h1 class="text-4xl md:text-5xl font-extrabold text-center mb-12 animate-bounceIn drop-shadow-lg">
      Selamat Datang, <?= htmlspecialchars($_SESSION['admin_name']) ?>!
    </h1>
   
  <!-- Grid Layout -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-10 w-full max-w-6xl ">

    <!-- Menu kiri -->
    <div class="flex flex-col space-y-4 animate-slideInLeft">
        <h2 class="text-2xl font-semibold mb-4 drop-shadow-lg">Pilih Menu</h2>
        <a href="public/dashboard.php" class="px-6 py-3 bg-white/20 backdrop-blur-lg rounded-xl text-center font-semibold hover:bg-cyan-500/50 transition drop-shadow-md">Dashboard</a>
        <a href="public/data_admin.php" class="px-6 py-3 bg-white/20 backdrop-blur-lg rounded-xl text-center font-semibold hover:bg-cyan-500/50 transition drop-shadow-md">Data Admin</a>
        <a href="public/order.php" class="px-6 py-3 bg-white/20 backdrop-blur-lg rounded-xl text-center font-semibold hover:bg-cyan-500/50 transition drop-shadow-md">Order</a>
        <a href="public/logout.php" class="px-6 py-3 bg-red-600/90 rounded-xl text-center font-semibold hover:bg-red-700 transition drop-shadow-md">Logout</a>
      </div>

       <!-- Fitur kanan -->
       <div class="space-y-6 animate-slideInRight">
        <h2 class="text-2xl font-semibold mb-4 drop-shadow-lg">Fitur Tambahan</h2>

        <div class="p-5 bg-white/20 backdrop-blur-lg/40 rounded-xl shadow-lg hover:bg-blue-500/40 transition drop-shadow-md">
          <h3 class="text-lg font-semibold">Harga pasar </h3>
          <p class="text-sm text-gray-100">Melihat harga penjualan di pasar global.</p>
        </div>

        <div class="p-5 bg-white/20 backdrop-blur-lg rounded-xl shadow-lg hover:bg-emerald-500/40 transition drop-shadow-md">
          <h3 class="text-lg font-semibold">Manajemen Stok</h3>
          <p class="text-sm text-gray-100">Kelola stok produk dengan mudah dan cepat.</p>
        </div>

        <div class="p-5 bg-white/20 backdrop-blur-lg rounded-xl shadow-lg hover:bg-emerald-500/40 transition drop-shadow-md">
          <h3 class="text-lg font-semibold">ditail setiap barang </h3>
          <p class="text-sm text-gray-100">Detail spesifikasi setiap barang di store.</p>
        </div>
      </div>
    </div>
  </div>

</body>
</html>
