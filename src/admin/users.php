<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/dashboard');
    exit;
}

$db = getDB();

$users = $db->query("SELECT u.*, COUNT(t.id) as tx_count
    FROM users u
    LEFT JOIN transactions t ON t.user_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC")->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle   = 'Kelola User';
$currentPage = 'admin';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Kelola User</h2>
    <a href="<?= BASE ?>/admin/users/create"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      Tambah User
    </a>
  </div>

  <?php if ($flash): ?>
  <div data-flash class="mb-4 px-4 py-3 rounded-lg text-sm
       <?= $flash['type']==='success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
  <?php endif; ?>

  <div class="bg-white rounded-xl shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 border-b">
        <tr>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Nama</th>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Email</th>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Role</th>
          <th class="text-center px-5 py-3 text-gray-500 font-medium">Transaksi</th>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Bergabung</th>
          <th class="text-center px-5 py-3 text-gray-500 font-medium">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($users as $u): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-5 py-3">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center font-bold text-blue-600 text-xs flex-shrink-0">
                <?= strtoupper(substr($u['name'], 0, 1)) ?>
              </div>
              <span class="font-medium text-gray-800"><?= htmlspecialchars($u['name']) ?></span>
              <?php if ($u['id'] === $_SESSION['user_id']): ?>
              <span class="text-xs bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded-full">Anda</span>
              <?php endif; ?>
            </div>
          </td>
          <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($u['email']) ?></td>
          <td class="px-5 py-3">
            <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium
                         <?= $u['role']==='admin' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' ?>">
              <?= $u['role'] ?>
            </span>
          </td>
          <td class="px-5 py-3 text-center text-gray-600"><?= $u['tx_count'] ?></td>
          <td class="px-5 py-3 text-gray-500 whitespace-nowrap"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td class="px-5 py-3 text-center whitespace-nowrap">
            <a href="<?= BASE ?>/admin/users/edit?id=<?= $u['id'] ?>"
               class="text-blue-600 hover:underline text-xs mr-3">Edit</a>
            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
            <button type="button" class="text-red-500 hover:underline text-xs"
                    onclick="confirmDelete('<?= BASE ?>/admin/users/delete', <?= $u['id'] ?>, 'Hapus User?', 'User &quot;<?= htmlspecialchars(addslashes($u['name'])) ?>&quot; beserta semua datanya akan dihapus.')">Hapus</button>
            <?php else: ?>
            <span class="text-gray-300 text-xs">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
