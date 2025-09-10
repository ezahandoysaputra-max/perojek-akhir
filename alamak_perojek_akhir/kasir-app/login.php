<?php
// login_process.php
require 'app/middleware/app.php'; 

if (isset($_SESSION['admin_name'])) {
  header('Location: index.php');
  exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);

  $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = :email");
  $stmt->execute(['email' => $email]);
  $admin = $stmt->fetch();

  if ($admin && password_verify($password, $admin['password'])) {
    $_SESSION['admin_name'] = $admin['name'];
    header('Location: index.php');
    exit();
  } else {
    $error_message = 'Email atau password salah!';
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
    }
    @keyframes fadeInUp {
      0% { opacity: 0; transform: translateY(50px) scale(0.95); }
      100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    .animate-fadeInUp {
      animation: fadeInUp 1s ease-out forwards;
    }
  </style>
</head>

<body class="min-h-screen flex items-center justify-center relative overflow-hidden">

  <!-- Background -->
  <div class="absolute inset-0">
    <img src="public/assets/images/bg1.jpg" alt="background" class="w-full h-full object-cover">
    <div class="absolute inset-0 bg-gradient-to-br from-black/80 via-gray-900/70 to-black/80"></div>
  </div>

  <!-- Login Card -->
  <div class="relative z-10 w-full max-w-md p-8 bg-white/10 backdrop-blur-xl rounded-3xl border border-white/20 shadow-2xl animate-fadeInUp">

    <form method="POST">
      <h2 class="text-3xl font-extrabold text-center bg-gradient-to-r from-cyan-400 via-emerald-400 to-lime-400 bg-clip-text text-transparent mb-6">Login Admin</h2>

      <?php if ($error_message): ?>
        <div class="mb-4 text-red-400 text-sm text-center font-semibold"><?= $error_message ?></div>
      <?php endif; ?>

      <!-- Email -->
      <div class="mb-4">
        <label for="email" class="block text-sm font-medium text-gray-200">Email</label>
        <input type="email" name="email" id="email" 
               class="w-full px-4 py-3 rounded-xl bg-white/20 text-white border border-white/30 placeholder-gray-300 
                      focus:ring-2 focus:ring-cyan-400 focus:outline-none transition" 
               placeholder="Masukkan email" required>
      </div>

      <!-- Password -->
      <div class="mb-6">
        <label for="password" class="block text-sm font-medium text-gray-200">Password</label>
        <input type="password" name="password" id="password" 
               class="w-full px-4 py-3 rounded-xl bg-white/20 text-white border border-white/30 placeholder-gray-300 
                      focus:ring-2 focus:ring-cyan-400 focus:outline-none transition" 
               placeholder="Masukkan password" required>
      </div>

      <!-- Button -->
      <button type="submit" 
              class="w-full py-3 rounded-xl bg-gradient-to-r from-cyan-500 via-emerald-500 to-lime-500 
                     hover:from-cyan-600 hover:via-emerald-600 hover:to-lime-600 
                     text-white font-semibold transition-all duration-300 shadow-lg shadow-cyan-500/30">
        Masuk
      </button>
    </form>
  </div>

</body>
</html>
