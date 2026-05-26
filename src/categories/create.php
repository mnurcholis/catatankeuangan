<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/categories');
    exit;
}

$db     = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';
    $icon = trim($_POST['icon'] ?? 'tag');

    if (strlen($name) < 2)                     $errors[] = 'Nama kategori minimal 2 karakter.';
    if (!in_array($type, ['income','expense'])) $errors[] = 'Tipe tidak valid.';

    if (empty($errors)) {
        $db->prepare("INSERT INTO categories (name, type, icon, is_global) VALUES (?, ?, ?, 1)")
           ->execute([$name, $type, $icon ?: 'tag']);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Kategori berhasil ditambahkan.'];
        header('Location: ' . BASE . '/categories');
        exit;
    }
}

$pageTitle   = 'Tambah Kategori';
$currentPage = 'categories';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6 max-w-lg">
  <div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE ?>/categories" class="text-gray-400 hover:text-gray-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
      </svg>
    </a>
    <h2 class="text-2xl font-bold text-gray-800">Tambah Kategori</h2>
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
        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Contoh: Belanja Online">
      </div>
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">Tipe</label>
        <div class="flex gap-3">
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="type" value="income" class="sr-only peer"
                   <?= ($_POST['type']??'')==='income' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-green-500 peer-checked:bg-green-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-green-600">Pemasukan</p>
            </div>
          </label>
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="type" value="expense" class="sr-only peer"
                   <?= ($_POST['type']??'')==='expense' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-red-500 peer-checked:bg-red-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-red-600">Pengeluaran</p>
            </div>
          </label>
        </div>
      </div>
      <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-1">Icon</label>
        <input type="text" name="icon" value="<?= htmlspecialchars($_POST['icon'] ?? 'tag') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Contoh: tag, home, heart">
      </div>
      <div class="flex gap-3">
        <button type="submit"
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
          Simpan
        </button>
        <a href="<?= BASE ?>/categories"
           class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
          Batal
        </a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
