<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/dashboard');
    exit;
}

$db = getDB();

// Simpan permission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $targetId = (int)$_POST['user_id'];

    // Cek user target bukan admin
    $uStmt = $db->prepare('SELECT role FROM users WHERE id = ?');
    $uStmt->execute([$targetId]);
    $targetUser = $uStmt->fetch();

    if ($targetUser && $targetUser['role'] !== 'admin') {
        // Hapus semua permission lama
        $db->prepare('DELETE FROM user_permissions WHERE user_id = ?')->execute([$targetId]);

        // Insert permission baru yang dicentang
        $newPerms = $_POST['permissions'] ?? [];
        $validPerms = [];
        foreach (ALL_PERMISSIONS as $group) {
            foreach (array_keys($group) as $p) {
                $validPerms[] = $p;
            }
        }

        $ins = $db->prepare('INSERT IGNORE INTO user_permissions (user_id, permission) VALUES (?, ?)');
        foreach ($newPerms as $perm) {
            if (in_array($perm, $validPerms)) {
                $ins->execute([$targetId, $perm]);
            }
        }
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Permission berhasil disimpan.'];
    }
    header('Location: ' . BASE . '/admin/permissions');
    exit;
}

// Ambil semua user non-admin beserta permission-nya
$users = $db->query("SELECT id, name, email, role FROM users ORDER BY role DESC, name ASC")->fetchAll();

$userPerms = [];
foreach ($users as $u) {
    if ($u['role'] !== 'admin') {
        $userPerms[$u['id']] = getUserPermissions($u['id']);
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle   = 'Kelola Permission';
$currentPage = 'admin';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6">
  <div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Kelola Permission</h2>
    <p class="text-gray-500 text-sm mt-1">Atur hak akses setiap member. Admin selalu memiliki semua akses.</p>
  </div>

  <?php if ($flash): ?>
  <div data-flash class="mb-4 px-4 py-3 rounded-lg text-sm
       <?= $flash['type']==='success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
  <?php endif; ?>

  <div class="space-y-6">
    <?php foreach ($users as $u): ?>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
      <!-- User header -->
      <div class="flex items-center justify-between px-5 py-4 border-b bg-gray-50">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center font-bold text-blue-600 text-sm">
            <?= strtoupper(substr($u['name'], 0, 1)) ?>
          </div>
          <div>
            <p class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($u['name']) ?></p>
            <p class="text-xs text-gray-400"><?= htmlspecialchars($u['email']) ?></p>
          </div>
        </div>
        <span class="text-xs px-2.5 py-1 rounded-full font-medium
                     <?= $u['role']==='admin' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' ?>">
          <?= $u['role'] ?>
        </span>
      </div>

      <?php if ($u['role'] === 'admin'): ?>
      <div class="px-5 py-4 text-sm text-gray-400 italic">
        Admin memiliki semua akses secara otomatis.
      </div>
      <?php else: ?>
      <form method="POST" action="<?= BASE ?>/admin/permissions">
        <?= csrfField() ?>
        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
        <div class="px-5 py-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach (ALL_PERMISSIONS as $groupName => $perms): ?>
            <div>
              <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2"><?= $groupName ?></p>
              <div class="space-y-2">
                <?php foreach ($perms as $key => $label): ?>
                <label class="flex items-center gap-2 cursor-pointer group">
                  <input type="checkbox" name="permissions[]" value="<?= $key ?>"
                         <?= in_array($key, $userPerms[$u['id']] ?? []) ? 'checked' : '' ?>
                         class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                  <span class="text-sm text-gray-700 group-hover:text-blue-600"><?= $label ?></span>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="px-5 py-3 border-t bg-gray-50 flex items-center justify-between">
          <button type="button" onclick="checkAll(this, <?= $u['id'] ?>)"
                  class="text-xs text-blue-600 hover:underline">Pilih Semua</button>
          <button type="submit"
                  class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-1.5 rounded-lg transition-colors">
            Simpan Permission
          </button>
        </div>
      </form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
function checkAll(btn, userId) {
  const form = btn.closest('form');
  const boxes = form.querySelectorAll('input[type="checkbox"]');
  const allChecked = Array.from(boxes).every(b => b.checked);
  boxes.forEach(b => b.checked = !allChecked);
  btn.textContent = allChecked ? 'Pilih Semua' : 'Hapus Semua';
}
</script>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
