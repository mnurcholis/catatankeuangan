<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/dashboard');
    exit;
}

$db     = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm']       ?? '';
    $role     = $_POST['role']          ?? 'member';

    if (strlen($name) < 2)                          $errors[] = 'Nama minimal 2 karakter.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (strlen($password) < 6)                      $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $confirm)                     $errors[] = 'Konfirmasi password tidak cocok.';
    if (!in_array($role, ['admin','member']))        $errors[] = 'Role tidak valid.';

    if (empty($errors)) {
        $check = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            $ins->execute([$name, $email, $hash, $role]);
            $newId = (int)$db->lastInsertId();

            // Assign default permissions jika member
            if ($role === 'member') {
                assignDefaultPermissions($newId);
            }

            $_SESSION['flash'] = ['type' => 'success', 'msg' => "User \"$name\" berhasil ditambahkan."];
            header('Location: ' . BASE . '/admin/users');
            exit;
        }
    }
}

$pageTitle   = 'Tambah User';
$currentPage = 'admin';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6 max-w-lg">
  <div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE ?>/admin/users" class="text-gray-400 hover:text-gray-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
      </svg>
    </a>
    <h2 class="text-2xl font-bold text-gray-800">Tambah User</h2>
  </div>

  <?php if ($errors): ?>
  <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-5 text-sm space-y-1">
    <?php foreach ($errors as $e): ?><p>• <?= htmlspecialchars($e) ?></p><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="bg-white rounded-xl shadow-sm p-6">
    <form method="POST">
      <?= csrfField() ?>
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
        <input type="text" name="name" required
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Nama lengkap">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input type="email" name="email" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="email@contoh.com">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
        <input type="password" name="password" required
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Minimal 6 karakter">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password</label>
        <input type="password" name="confirm" required
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Ulangi password">
      </div>

      <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
        <div class="flex gap-3">
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="role" value="member" class="sr-only peer"
                   <?= ($_POST['role'] ?? 'member') === 'member' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-gray-700">Member</p>
              <p class="text-xs text-gray-400 mt-0.5">Data sendiri, permission bisa diatur</p>
            </div>
          </label>
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="role" value="admin" class="sr-only peer"
                   <?= ($_POST['role'] ?? '') === 'admin' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-gray-700">Admin</p>
              <p class="text-xs text-gray-400 mt-0.5">Akses penuh ke semua fitur</p>
            </div>
          </label>
        </div>
      </div>

      <div class="flex gap-3">
        <button type="submit"
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
          Tambah User
        </button>
        <a href="<?= BASE ?>/admin/users"
           class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
          Batal
        </a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
