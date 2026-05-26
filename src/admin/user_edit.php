<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/dashboard');
    exit;
}

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'User tidak ditemukan.'];
    header('Location: ' . BASE . '/admin/users');
    exit;
}

$errors  = [];
$isSelf  = ($id === $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']  ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password']   ?? '';
    $confirm  = $_POST['confirm']    ?? '';
    $role     = $_POST['role']       ?? $user['role'];

    if (strlen($name) < 2)                          $errors[] = 'Nama minimal 2 karakter.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($password !== '' && strlen($password) < 6)  $errors[] = 'Password minimal 6 karakter.';
    if ($password !== '' && $password !== $confirm) $errors[] = 'Konfirmasi password tidak cocok.';
    if (!$isSelf && !in_array($role, ['admin','member'])) $errors[] = 'Role tidak valid.';

    if (empty($errors)) {
        // Cek email unik (kecuali email sendiri)
        $check = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $check->execute([$email, $id]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah digunakan oleh user lain.';
        } else {
            $finalRole = $isSelf ? $user['role'] : $role;

            if ($password !== '') {
                $db->prepare('UPDATE users SET name=?, email=?, password=?, role=? WHERE id=?')
                   ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $finalRole, $id]);
            } else {
                $db->prepare('UPDATE users SET name=?, email=?, role=? WHERE id=?')
                   ->execute([$name, $email, $finalRole, $id]);
            }

            // Jika role berubah dari member ke admin, hapus permission rows (tidak diperlukan)
            // Jika role berubah dari admin ke member, assign default permission
            if (!$isSelf && $user['role'] === 'admin' && $finalRole === 'member') {
                assignDefaultPermissions($id);
            }

            // Update session jika edit diri sendiri
            if ($isSelf) {
                $_SESSION['name']  = $name;
                $_SESSION['email'] = $email;
            }

            $_SESSION['flash'] = ['type' => 'success', 'msg' => "User berhasil diperbarui."];
            header('Location: ' . BASE . '/admin/users');
            exit;
        }
    }

    // Re-populate form data on error
    $user['name']  = $name;
    $user['email'] = $email;
    $user['role']  = $isSelf ? $user['role'] : $role;
}

$pageTitle   = 'Edit User';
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
    <h2 class="text-2xl font-bold text-gray-800">Edit User</h2>
  </div>

  <?php if ($isSelf): ?>
  <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-5 text-sm">
    Anda sedang mengedit akun sendiri. Role tidak bisa diubah dari sini.
  </div>
  <?php endif; ?>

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
               value="<?= htmlspecialchars($user['name']) ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input type="email" name="email" required
               value="<?= htmlspecialchars($user['email']) ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">
          Password Baru
          <span class="text-gray-400 font-normal">(kosongkan jika tidak ingin mengubah)</span>
        </label>
        <input type="password" name="password"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Minimal 6 karakter">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
        <input type="password" name="confirm"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Ulangi password baru">
      </div>

      <?php if (!$isSelf): ?>
      <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
        <div class="flex gap-3">
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="role" value="member" class="sr-only peer"
                   <?= $user['role'] === 'member' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-gray-700">Member</p>
            </div>
          </label>
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="role" value="admin" class="sr-only peer"
                   <?= $user['role'] === 'admin' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-gray-700">Admin</p>
            </div>
          </label>
        </div>
      </div>
      <?php else: ?>
      <div class="mb-6 p-3 bg-gray-50 rounded-lg text-sm text-gray-600">
        <strong>Role saat ini:</strong>
        <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700"><?= $user['role'] ?></span>
      </div>
      <?php endif; ?>

      <div class="flex gap-3">
        <button type="submit"
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
          Simpan Perubahan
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
