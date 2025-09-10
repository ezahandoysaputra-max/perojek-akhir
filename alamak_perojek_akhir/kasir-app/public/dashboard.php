<?php
require '../app/middleware/app.php'; // Pastikan file ini memuat koneksi ke database

// Cek status login
if (!isset($_SESSION['admin_name'])) {
  header('Location:../login.php'); // Redirect ke halaman login jika belum login
  exit();
}

// Fetch data untuk menampilkan di dashboard
$orders = $pdo->query("SELECT o.id, o.created_at, c.name AS customer_name, p.name AS product_name, op.quantity, o.total_payment, o.status 
                        FROM orders o 
                        JOIN customers c ON o.customer_id = c.id 
                        JOIN order_products op ON o.id = op.order_id 
                        JOIN products p ON op.product_id = p.id")->fetchAll(PDO::FETCH_ASSOC);

// Fungsi untuk mengupdate status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['status'])) {
  $orderId = $_POST['order_id'];
  $status = $_POST['status'];

  // Validasi status sebelum update
  $validStatuses = ['pending', 'in_order', 'completed', 'canceled'];
  if (in_array($status, $validStatuses)) {
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $orderId]);
  } else {
    echo '<script>alert("Status tidak valid.");</script>';
  }

  // Refresh data setelah update
  $orders = $pdo->query("SELECT o.id, o.created_at, c.name AS customer_name, p.name AS product_name, op.quantity, o.total_payment, o.status 
                          FROM orders o 
                          JOIN customers c ON o.customer_id = c.id 
                          JOIN order_products op ON o.id = op.order_id 
                          JOIN products p ON op.product_id = p.id")->fetchAll(PDO::FETCH_ASSOC);
}

// Fungsi untuk menghapus pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order_id'])) {
  $deleteOrderId = $_POST['delete_order_id'];
  $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
  $stmt->execute([$deleteOrderId]);

  // Refresh data setelah delete
  $orders = $pdo->query("SELECT o.id, o.created_at, c.name AS customer_name, p.name AS product_name, op.quantity, o.total_payment, o.status 
                          FROM orders o 
                          JOIN customers c ON o.customer_id = c.id 
                          JOIN order_products op ON o.id = op.order_id 
                          JOIN products p ON op.product_id = p.id")->fetchAll(PDO::FETCH_ASSOC);
}

// Calculate summary statistics
$totalOrders = count($orders);
$totalRevenue = array_sum(array_column($orders, 'total_payment'));
$pendingOrders = count(array_filter($orders, function ($order) {
  return $order['status'] == 'pending';
}));

// Cek jika tidak ada pesanan
if ($totalOrders === 0) {
  $totalRevenue = 0;
  $pendingOrders = 0;
}

// Menampilkan alert hanya setelah login
echo '<script>
  Swal.fire({
    title: "Status Login",
    text: "Anda sudah login sebagai Admin.",
    icon: "success",
    confirmButtonText: "OK"
  });
</script>';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Pembayaran</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f7fa;
    }
    .nav-link {
      transition: all 0.3s ease;
    }
    .nav-link:hover {
      background-color: #e6f0ff;
      padding-right: 1rem;
    }
    
    .stat-card {
      transition: transform 0.2s ease-in-out;
    }
    .stat-card:hover {
      transform: scale(1.05);
    }

    .logo img {
    max-width: 100px;
    height: auto;
    display: block;
    margin: 0 auto;
}

  </style>
</head>
<body class="bg-gray-50 text-gray-800">

<div class="min-h-screen flex">

  <!-- Main Content -->
  <div class="flex-1 flex flex-col">

    <!-- Header -->
    <header class="bg-white shadow">
      <div class="px-6 py-5 flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-800">Dashboard Pembayaran</h1>  
        <div class="flex items-center space-x-3">
          <span class="text-gray-700 font-medium"><?= htmlspecialchars($_SESSION['admin_name']) ?></span>
          <button class="bg-gray-200 text-gray-700 rounded-full h-10 w-10 flex items-center justify-center shadow hover:bg-gray-300 transition">
            <i class="fas fa-user"></i>
          </button>
        </div>
      </div>
    </header>

   <!-- Page Content -->
    <main class="flex-1 overflow-y-auto bg-gray-100">
      <div class="container mx-auto px-6 py-8">

        <!-- Statistik Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 text-white rounded-xl shadow-lg p-5 transform hover:scale-105 transition">
            <div class="flex items-center">
              <div class="bg-white bg-opacity-20 rounded-lg p-3">
                <i class="fas fa-shopping-cart text-white text-2xl"></i>
              </div>
              <div class="ml-5">
                <p class="text-sm">Total Pesanan</p>
                <p class="text-3xl font-semibold"><?= $totalOrders ?></p>
              </div>
            </div>
          </div>
          <div class="bg-gradient-to-r from-green-500 to-green-600 text-white rounded-xl shadow-lg p-5 transform hover:scale-105 transition">
            <div class="flex items-center">
              <div class="bg-white bg-opacity-20 rounded-lg p-3">
                <i class="fas fa-dollar-sign text-white text-2xl"></i>
              </div>
              <div class="ml-5">
                <p class="text-sm">Total Pendapatan</p>
                <p class="text-3xl font-semibold">Rp <?= number_format($totalRevenue, 0, ',', '.') ?></p>
              </div>
            </div>
          </div>
          <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 text-white rounded-xl shadow-lg p-5 transform hover:scale-105 transition">
            <div class="flex items-center">
              <div class="bg-white bg-opacity-20 rounded-lg p-3">
                <i class="fas fa-clock text-white text-2xl"></i>
              </div>
              <div class="ml-5">
                <p class="text-sm">Pesanan Pending</p>
                <p class="text-3xl font-semibold"><?= $pendingOrders ?></p>
              </div>
            </div>
          </div>
        </div>


      <!-- Orders Table -->
      <div class="bg-white shadow-md rounded-xl border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b flex justify-between items-center bg-gray-50">
          <h2 class="text-xl font-semibold text-gray-800">Daftar Pesanan</h2>
          <a href="order.php" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg shadow transition">
            <i class="fas fa-plus mr-2"></i>Tambah Pesanan
          </a>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full bg-white">
            <thead class="bg-gray-100 text-gray-600">
              <tr>
                <th class="py-3 px-6 text-left">ID</th>
                <th class="py-3 px-6 text-left">Customer</th>
                <th class="py-3 px-6 text-left">Produk</th>
                <th class="py-3 px-6 text-left">Jumlah</th>
                <th class="py-3 px-6 text-left">Tanggal</th>
                <th class="py-3 px-6 text-left">Total</th>
                <th class="py-3 px-6 text-left">Status</th>
                <th class="py-3 px-6 text-left">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <?php if (empty($orders)): ?>
                <tr>
                  <td colspan="8" class="py-5 text-center text-gray-500">Tidak ada pesanan yang tersedia.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($orders as $order): ?>
                  <tr class="hover:bg-gray-50 transition">
                    <td class="py-4 px-6"><?= htmlspecialchars($order['id']) ?></td>
                    <td class="py-4 px-6"><?= htmlspecialchars($order['customer_name']) ?></td>
                    <td class="py-4 px-6"><?= htmlspecialchars($order['product_name']) ?></td>
                    <td class="py-4 px-6"><?= htmlspecialchars($order['quantity']) ?></td>
                    <td class="py-4 px-6"><?= htmlspecialchars(date('d-m-Y', strtotime($order['created_at']))) ?></td>
                    <td class="py-4 px-6">Rp <?= htmlspecialchars(number_format($order['total_payment'], 0, ',', '.')) ?></td>
                    <td class="py-4 px-6">
                      <span class="px-3 py-1 inline-flex text-xs font-semibold rounded-full
                        <?= $order['status'] == 'completed' ? 'bg-green-100 text-green-700' : ($order['status'] == 'in_order' ? 'bg-yellow-100 text-yellow-700' : ($order['status'] == 'canceled' ? 'bg-red-100 text-red-700' : 'bg-red-100 text-red-700')) ?>">
                        <?= htmlspecialchars(ucfirst($order['status'])) ?>
                      </span>
                    </td>
                    <td class="py-4 px-6 space-x-2">
                      <form method="POST" class="inline">
                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['id']) ?>">
                        <select name="status" onchange="this.form.submit()" class="bg-white border border-gray-300 rounded-lg text-gray-700 px-2 py-1 focus:ring-blue-500 focus:border-blue-500">
                          <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                          <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Selesai</option>
                          <option value="canceled" <?= $order['status'] == 'canceled' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                      </form>
                      <form method="POST" class="inline">
                        <input type="hidden" name="delete_order_id" value="<?= htmlspecialchars($order['id']) ?>">
                        <button type="submit" class="text-red-500 hover:text-red-700">Hapus</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <!-- Sidebar di sebelah kanan -->
  <aside class="bg-white w-64 shadow-md border-l border-gray-200">
  <div class="logo" style="text-align:center; padding:10px;">
      <img src="assets/images/logo.png" alt="Mine Car Logo" style="width:150px; height:auto;">
  </div>
    <nav class="p-4 space-y-2">
      <a href="#" class="nav-link flex items-center py-3 px-4 rounded-lg hover:text-blue-600 transition">
        <i class="fa-solid fa-computer mr-3 text-blue-500"></i>

         Dashboard
      </a>
      <a href="order.php" class="nav-link flex items-center py-3 px-4 rounded-lg hover:text-blue-600 transition">
        <i class="fas fa-plus-circle mr-3 text-blue-500"></i>
        Tambah Pesanan
      </a>
      <a href="data_admin.php" class="nav-link flex items-center py-3 px-4 rounded-lg hover:text-blue-600 transition">
        <i class="fas fa-database mr-3 text-blue-500"></i>
        Data Admin
      </a>
      <a href="../index.php" class="nav-link flex items-center py-3 px-4 rounded-lg hover:text-blue-600 transition">
        <i class="fas fa-home mr-3 text-blue-500"></i>
        Halaman Utama
      </a>
    </nav>
  </aside>

</div>
</body>
</html>
