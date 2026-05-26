<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('categories.view')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/dashboard'); exit;
}

$db         = getDB();
$role       = $_SESSION['role'];
$categories = $db->query("SELECT * FROM categories ORDER BY type, name")->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle   = 'Kategori';
$currentPage = 'categories';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Kategori</h2>
    <?php if ($role === 'admin'): ?>
    <a href="<?= BASE ?>/categories/create"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      Tambah Kategori
    </a>
    <?php endif; ?>
  </div>

  <?php if ($flash): ?>
  <div data-flash class="mb-4 px-4 py-3 rounded-lg text-sm
       <?= $flash['type']==='success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl shadow-sm">
      <div class="px-5 py-4 border-b flex items-center gap-2">
        <span class="w-3 h-3 rounded-full bg-green-500 inline-block"></span>
        <h3 class="font-semibold text-gray-700">Pemasukan</h3>
      </div>
      <ul class="divide-y divide-gray-100">
        <?php $income = array_filter($categories, fn($c) => $c['type']==='income'); ?>
        <?php if (empty($income)): ?>
          <li class="px-5 py-8 text-center text-gray-400 text-sm">Belum ada kategori.</li>
        <?php endif; ?>
        <?php foreach ($income as $cat): ?>
        <li class="flex items-center justify-between px-5 py-3">
          <span class="text-sm font-medium text-gray-700"><?= htmlspecialchars($cat['name']) ?></span>
          <?php if ($role === 'admin'): ?>
          <div class="flex gap-3">
            <a href="<?= BASE ?>/categories/edit?id=<?= $cat['id'] ?>" class="text-blue-600 hover:underline text-xs">Edit</a>
            <button type="button" class="text-red-500 hover:underline text-xs"
                    onclick="confirmDelete('<?= BASE ?>/categories/delete', <?= $cat['id'] ?>, 'Hapus Kategori?', 'Kategori ini akan dihapus permanen.')">Hapus</button>
          </div>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="bg-white rounded-xl shadow-sm">
      <div class="px-5 py-4 border-b flex items-center gap-2">
        <span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span>
        <h3 class="font-semibold text-gray-700">Pengeluaran</h3>
      </div>
      <ul class="divide-y divide-gray-100">
        <?php $expense = array_filter($categories, fn($c) => $c['type']==='expense'); ?>
        <?php if (empty($expense)): ?>
          <li class="px-5 py-8 text-center text-gray-400 text-sm">Belum ada kategori.</li>
        <?php endif; ?>
        <?php foreach ($expense as $cat): ?>
        <li class="flex items-center justify-between px-5 py-3">
          <span class="text-sm font-medium text-gray-700"><?= htmlspecialchars($cat['name']) ?></span>
          <?php if ($role === 'admin'): ?>
          <div class="flex gap-3">
            <a href="<?= BASE ?>/categories/edit?id=<?= $cat['id'] ?>" class="text-blue-600 hover:underline text-xs">Edit</a>
            <button type="button" class="text-red-500 hover:underline text-xs"
                    onclick="confirmDelete('<?= BASE ?>/categories/delete', <?= $cat['id'] ?>, 'Hapus Kategori?', 'Kategori ini akan dihapus permanen.')">Hapus</button>
          </div>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
