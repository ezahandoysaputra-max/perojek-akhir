<?php 
// Memulai sesi
session_start();
include '../app/middleware/app.php';

// Fungsi untuk memeriksa login dan mengarahkan ke halaman login jika belum login
function checkLogin()
{
    if (!isset($_SESSION['admin_name'])) {
        header("Location: ../login.php");
        exit;
    }
}

// Fungsi untuk menampilkan pesan error
function displayErrorMessage()
{
    if (isset($_SESSION['login_error'])) {
        echo '<div class="alert alert-danger" role="alert">' . $_SESSION['login_error'] . '</div>';
        unset($_SESSION['login_error']);
    }
}

// Fungsi untuk inisialisasi token CSRF
function initCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// Fungsi untuk mengambil data dari database
function fetchData($pdo, $query)
{
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error fetching data: " . $e->getMessage());
        return [];
    }
}

// Fungsi untuk memproses pesanan
function processOrder($pdo)
{
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['admin_id']) && isset($_POST['customer_id'])) {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            die("Validasi token CSRF gagal");
        }

        $adminId = htmlspecialchars(trim($_POST['admin_id']));
        $customerId = htmlspecialchars(trim($_POST['customer_id']));
        $orderedProducts = json_decode($_POST['ordered_products'], true);

        $totalPayment = array_reduce($orderedProducts, function ($carry, $product) {
            return $carry + ($product['price'] * $product['quantity']);
        }, 0);

        $totalProduct = array_reduce($orderedProducts, function ($carry, $product) {
            return $carry + $product['quantity'];
        }, 0);

        try {
            $pdo->beginTransaction();

            // Update stok produk
            foreach ($orderedProducts as $product) {
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$product['quantity'], $product['id']]);
            }

            // Masukkan pesanan baru
            $stmt = $pdo->prepare("INSERT INTO orders (admin_id, customer_id, total_payment, total_product) VALUES (?, ?, ?, ?)");
            $stmt->execute([$adminId, $customerId, $totalPayment, $totalProduct]);
            $orderId = $pdo->lastInsertId();

            // Masukkan detail produk pesanan
            $stmt = $pdo->prepare("INSERT INTO order_products (order_id, product_id, quantity, total_price) VALUES (?, ?, ?, ?)");
            foreach ($orderedProducts as $product) {
                $itemTotalPrice = $product['price'] * $product['quantity'];
                $stmt->execute([$orderId, $product['id'], $product['quantity'], $itemTotalPrice]);
            }

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Pesanan berhasil diproses!']);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMessage = $e->getCode() == '22003' ? 'Total pembayaran melebihi batas maksimum.' : 'Gagal memproses pesanan: ' . $e->getMessage();
            echo json_encode(['status' => 'error', 'message' => $errorMessage]);
        }
        exit;
    }
}

// Jalankan fungsi-fungsi
checkLogin();
displayErrorMessage();
initCSRFToken();

// Mengambil data
$categories = fetchData($pdo, "SELECT * FROM categories");
$products = fetchData($pdo, "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id");
$admins = fetchData($pdo, "SELECT * FROM admins");
$customers = fetchData($pdo, "SELECT * FROM customers");

// Proses pesanan jika ada
processOrder($pdo);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kasir</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-gray-100 font-sans">
    <!-- Navbar -->
<nav class="bg-indigo-600 shadow-lg">
    <div class="container mx-auto flex justify-between items-center p-4">
        <div class="flex items-center">
            <img src="../public/assets/images/logo.png" alt="KasirApp Logo" class="w-10 h-auto mr-2" />
        </div>
        <div class="space-x-2">
            <a href="dashboard.php" class="bg-white text-indigo-600 font-semibold py-2 px-4 rounded-lg hover:bg-gray-100 transition">Dashboard</a>
            <a href="data_admin.php" class="bg-green-500 text-white font-semibold py-2 px-4 rounded-lg hover:bg-green-600 transition">Data Admin</a>
            <a href="logout.php" class="bg-red-500 text-white font-semibold py-2 px-4 rounded-lg hover:bg-red-600 transition">Logout</a>
        </div>
    </div>
</nav>


    <div class="container mx-auto p-6">
        <h2 class="text-3xl font-bold text-center mb-6 text-indigo-700">Daftar Produk</h2>

        <div class="mb-4">
            <input type="text" id="productSearch" placeholder="Cari produk..." class="w-full p-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <!-- Kategori -->
        <div class="mb-6 flex flex-wrap gap-2 justify-center">
            <button class="category-button bg-gray-200 text-gray-800 font-semibold py-2 px-5 rounded-full hover:bg-gray-300 transition" data-category="all">Semua</button>
            <?php foreach ($categories as $category): ?>
                <button class="category-button bg-indigo-500 text-white py-2 px-5 rounded-full hover:bg-indigo-600 transition" data-category="<?php echo htmlspecialchars($category['name']); ?>">
                    <?php echo htmlspecialchars($category['name']); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Produk -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($products as $product): ?>
                <div class="border rounded-xl p-4 bg-white shadow-md product-card hover:shadow-xl transition cursor-pointer"
                    data-category="<?php echo htmlspecialchars($product['category_name']); ?>"
                    data-id="<?php echo $product['id']; ?>"
                    data-name="<?php echo htmlspecialchars($product['name']); ?>"
                    data-price="<?php echo $product['price']; ?>"
                    data-stock="<?php echo $product['stock']; ?>">
                    <h4 class="text-lg font-semibold mb-2 text-indigo-700"><?php echo htmlspecialchars($product['name']); ?></h4>
                    <p class="text-lg font-bold text-green-600">Rp<?php echo number_format($product['price'], 2, ',', '.'); ?></p>
                    <p class="text-sm text-gray-600">Stok: <?php echo htmlspecialchars($product['stock']); ?></p>
                    <p class="text-sm text-gray-500 mt-1">Kategori: <?php echo htmlspecialchars($product['category_name']); ?></p>
                    <div class="flex items-center justify-between mt-2">
                        <button class="decrease-quantity bg-red-500 text-white w-8 h-8 rounded-full flex items-center justify-center hover:bg-red-600">-</button>
                        <input type="text" value="0" class="product-quantity w-12 text-center border rounded" readonly>
                        <button class="increase-quantity bg-green-500 text-white w-8 h-8 rounded-full flex items-center justify-center hover:bg-green-600">+</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Form Pesanan -->
        <div class="mt-8">
            <h2 class="text-2xl font-semibold mb-4 text-indigo-700">Rincian Pesanan</h2>
            <form id="orderForm" class="bg-white p-4 rounded-lg shadow-md">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Pilih Admin</label>
                    <select id="admin_id" name="admin_id" required class="w-full p-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <option value="">-- Pilih Admin --</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?php echo $admin['id']; ?>"><?php echo htmlspecialchars($admin['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Pilih Pelanggan</label>
                    <select id="customer_id" name="customer_id" required class="w-full p-2 border rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="orderSummary" class="mb-4 text-sm"></div>
                <button type="submit" class="bg-indigo-500 text-white p-3 rounded-lg hover:bg-indigo-600 w-full font-semibold">Kirim Pesanan</button>
            </form>
        </div>
    </div>

<script>
let orderItems = [];

document.addEventListener('DOMContentLoaded', () => {
    const products = document.querySelectorAll('.product-card');
    const searchInput = document.getElementById('productSearch');
    const categoryButtons = document.querySelectorAll('.category-button');
    const orderForm = document.getElementById('orderForm');
    let activeCategory = 'all';

    // === Event produk 
    products.forEach(product => {
        const decreaseButton = product.querySelector('.decrease-quantity');
        const increaseButton = product.querySelector('.increase-quantity');
        const quantityInput = product.querySelector('.product-quantity');

        product.addEventListener('click', (e) => {
            if (e.target === decreaseButton || e.target === increaseButton) return;
            const maxStock = parseInt(product.dataset.stock);
            if (parseInt(quantityInput.value) < maxStock) {
                quantityInput.value = parseInt(quantityInput.value) + 1;
                updateOrderItems(product);
            }
        });

        decreaseButton.addEventListener('click', (e) => {
            e.stopPropagation();
            if (parseInt(quantityInput.value) > 0) {
                quantityInput.value = parseInt(quantityInput.value) - 1;
                updateOrderItems(product);
            }
        });

        increaseButton.addEventListener('click', (e) => {
            e.stopPropagation();
            const maxStock = parseInt(product.dataset.stock);
            if (parseInt(quantityInput.value) < maxStock) {
                quantityInput.value = parseInt(quantityInput.value) + 1;
                updateOrderItems(product);
            }
        });
    });

    // === Fungsi filter kategori dan search ===
    function applyFilters() {
        const query = searchInput.value.toLowerCase();
        products.forEach(product => {
            const name = product.dataset.name.toLowerCase();
            const category = product.dataset.category.toLowerCase();
            const matchCategory = (activeCategory === 'all' || category === activeCategory);
            const matchSearch = (name.includes(query) || category.includes(query));
            product.style.display = (matchCategory && matchSearch) ? 'block' : 'none';
        });
    }

    // filter kategori
    categoryButtons.forEach(button => {
        button.addEventListener('click', () => {
            activeCategory = button.dataset.category.toLowerCase();
            categoryButtons.forEach(btn => {
                btn.classList.remove;
                btn.classList.add;
            });
            button.classList.remove;
            button.classList.add;

            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);

    // === Submit pesanan ===
    orderForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const adminId = document.getElementById('admin_id').value;
        const customerId = document.getElementById('customer_id').value;

        if (orderItems.length === 0) {
            Swal.fire('Pesanan kosong!', 'Tambahkan produk terlebih dahulu.', 'warning');
            return;
        }

        const orderData = {
            admin_id: adminId,
            customer_id: customerId,
            ordered_products: JSON.stringify(orderItems),
            csrf_token: document.querySelector('input[name="csrf_token"]').value
        };

        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(orderData)
            });
            const result = await response.json();
            Swal.fire(result.status === 'success' ? 'Berhasil!' : 'Gagal!', result.message, result.status);
            if (result.status === 'success') {
                orderItems = [];
                updateOrderSummary();
                resetQuantities();
            }
        } catch (error) {
            Swal.fire('Error', 'Terjadi kesalahan saat memproses pesanan.', 'error');
        }
    });
});

// === Helper functions ===
function updateOrderItems(product) {
    const id = product.dataset.id;
    const name = product.dataset.name;
    const price = parseFloat(product.dataset.price);
    const quantity = parseInt(product.querySelector('.product-quantity').value);

    const idx = orderItems.findIndex(item => item.id === id);
    if (idx !== -1) {
        if (quantity === 0) {
            orderItems.splice(idx, 1);
        } else {
            orderItems[idx].quantity = quantity;
        }
    } else if (quantity > 0) {
        orderItems.push({ id, name, price, quantity });
    }
    updateOrderSummary();
}

function updateOrderSummary() {
    const summary = document.getElementById('orderSummary');
    summary.innerHTML = '';
    let total = 0;

    if (orderItems.length === 0) {
        summary.innerHTML = '<p class="text-gray-500 italic">Belum ada produk dipilih.</p>';
    } else {
        let table = `<table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="bg-indigo-100 text-indigo-700">
                                <th class="p-2">Produk</th>
                                <th class="p-2">Qty</th>
                                <th class="p-2">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>`;
        orderItems.forEach(item => {
            const subtotal = item.price * item.quantity;
            total += subtotal;
            table += `<tr class="border-b">
                        <td class="p-2">${item.name}</td>
                        <td class="p-2">${item.quantity}</td>
                        <td class="p-2 font-semibold">Rp${subtotal.toLocaleString('id-ID')}</td>
                      </tr>`;
        });
        table += `</tbody></table>
                  <div class="mt-4 text-xl font-bold text-indigo-700 text-right">
                      Total: Rp${total.toLocaleString('id-ID')}
                  </div>`;
        summary.innerHTML = table;
    }
}

function resetQuantities() {
    document.querySelectorAll('.product-quantity').forEach(input => input.value = 0);
}
</script>

</body>
</html>
