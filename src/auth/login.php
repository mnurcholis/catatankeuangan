<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/dashboard');
    exit;
}

$error = '';

// Rate limiting
$lockout  = $_SESSION['login_lockout']  ?? 0;
$attempts = $_SESSION['login_attempts'] ?? 0;

if (time() < $lockout) {
    $wait  = (int)ceil(($lockout - time()) / 60);
    $error = "Terlalu banyak percobaan gagal. Coba lagi dalam $wait menit.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            unset($_SESSION['login_attempts'], $_SESSION['login_lockout']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            header('Location: ' . BASE . '/transactions');
            exit;
        } else {
            $attempts++;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= 5) {
                $_SESSION['login_lockout'] = time() + 900;
                $error = 'Terlalu banyak percobaan. Akun terkunci 15 menit.';
            } else {
                $sisa  = 5 - $attempts;
                $error = "Email atau password salah. Sisa percobaan: $sisa.";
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
  <title>Login — CatatKeu</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-950 min-h-screen flex items-center justify-center p-4">

  <div class="w-full max-w-sm">

    <!-- Logo -->
    <div class="text-center mb-8">
      <div class="inline-flex items-center justify-center w-14 h-14 bg-blue-500 rounded-2xl mb-4 shadow-lg shadow-blue-500/30">
        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-white tracking-tight">CatatKeu</h1>
      <p class="text-gray-500 text-sm mt-1">Catatan Keuangan Keluarga</p>
    </div>

    <!-- Card -->
    <div class="bg-gray-900 rounded-2xl border border-gray-800 p-6 shadow-2xl">

      <?php if ($error): ?>
      <div class="flex items-center gap-2.5 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-xl mb-5 text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrfField() ?>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-400 mb-1.5" for="email">Email</label>
          <input type="email" id="email" name="email" required autocomplete="email"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                 class="w-full px-4 py-2.5 bg-gray-800 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-600
                        focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                 placeholder="nama@email.com"
                 <?= time() < $lockout ? 'disabled' : '' ?>>
        </div>
        <div class="mb-6">
          <label class="block text-sm font-medium text-gray-400 mb-1.5" for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password"
                 class="w-full px-4 py-2.5 bg-gray-800 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-600
                        focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors"
                 placeholder="••••••••"
                 <?= time() < $lockout ? 'disabled' : '' ?>>
        </div>
        <button type="submit" <?= time() < $lockout ? 'disabled' : '' ?>
                class="w-full bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors shadow-lg shadow-blue-600/20 disabled:opacity-50 disabled:cursor-not-allowed">
          Masuk
        </button>
      </form>

    </div>

  </div>

</body>
</html>
