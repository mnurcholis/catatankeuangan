<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('transactions.view')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/dashboard'); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$today  = date('Y-m-d');

$filterCat  = (int)($_GET['category_id'] ?? 0);
$filterType = $_GET['type'] ?? '';

// Ambil semua budget
$stmtBudgets = $db->prepare("
    SELECT *,
        CASE WHEN :today BETWEEN start_date AND end_date THEN 0 ELSE 1 END AS sort_order
    FROM budgets
    ORDER BY sort_order ASC, start_date DESC
");
$stmtBudgets->execute(['today' => $today]);
$budgetList = $stmtBudgets->fetchAll();

$filterBudgetId = 0;
if (isset($_GET['budget_id'])) {
    $filterBudgetId = (int)$_GET['budget_id'];
} else {
    // Default ke budget yang sedang aktif hari ini (jika ada)
    if (!empty($budgetList)) {
        $firstBudget = $budgetList[0];
        if ($today >= $firstBudget['start_date'] && $today <= $firstBudget['end_date']) {
            $filterBudgetId = (int)$firstBudget['id'];
        }
    }
}

$selectedBudget = null;
if ($filterBudgetId) {
    foreach ($budgetList as $b) {
        if ($b['id'] == $filterBudgetId) { $selectedBudget = $b; break; }
    }
}

// Filter tanggal hanya kalau budget dipilih; jika tidak, tampilkan semua
$where  = [];
$params = [];
if ($selectedBudget) {
    $where[]  = 't.date BETWEEN :start AND :end';
    $params['start'] = $selectedBudget['start_date'];
    $params['end']   = $selectedBudget['end_date'];
}

if ($filterCat > 0)    { $where[] = 't.category_id = :cat'; $params['cat'] = $filterCat; }
if (in_array($filterType, ['income','expense'])) { $where[] = 't.type = :type'; $params['type'] = $filterType; }

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT t.*, c.name as cat_name, u.name as user_name
    FROM transactions t
    JOIN categories c ON c.id = t.category_id
    JOIN users u ON u.id = t.user_id
    $whereClause
    ORDER BY t.date DESC, t.created_at DESC");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$cats     = $db->query("SELECT id, name, type FROM categories ORDER BY type, name")->fetchAll();
$totalIn  = array_sum(array_map(fn($t) => $t['type']==='income'  ? (float)$t['amount'] : 0, $transactions));
$totalOut = array_sum(array_map(fn($t) => $t['type']==='expense' ? (float)$t['amount'] : 0, $transactions));
$balance  = $totalIn - $totalOut;

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$canEdit   = hasPermission('transactions.edit');
$canDelete = hasPermission('transactions.delete');
$canCreate = hasPermission('transactions.create');

$pageTitle   = 'Transaksi';
$currentPage = 'transactions';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6">

  <!-- Header -->
  <div class="flex items-center justify-between gap-3 mb-6">
    <div>
      <h2 class="text-2xl font-bold text-gray-800">Transaksi</h2>
      <p class="text-sm text-gray-500 mt-0.5">
        <?php if ($selectedBudget): ?>
          <?= htmlspecialchars($selectedBudget['label'] ?: 'Budget') ?>
          · <?= date('d M Y', strtotime($selectedBudget['start_date'])) ?> – <?= date('d M Y', strtotime($selectedBudget['end_date'])) ?>
        <?php else: ?>
          Semua Transaksi
        <?php endif; ?>
      </p>
    </div>
    <?php if ($canCreate): ?>
    <a href="<?= BASE ?>/transactions/create"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-colors shadow-sm flex-shrink-0">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      <span class="hidden sm:inline">Tambah Transaksi</span>
      <span class="sm:hidden">Tambah</span>
    </a>
    <?php endif; ?>
  </div>

  <!-- Flash -->
  <?php if ($flash): ?>
  <div data-flash class="mb-5 px-4 py-3 rounded-xl text-sm flex items-center gap-2
       <?= $flash['type']==='success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?>">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <?= $flash['type']==='success'
        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>'
        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>' ?>
    </svg>
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
  <?php endif; ?>

  <!-- Filter -->
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" action="<?= BASE ?>/transactions">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <?php if (!empty($budgetList)): ?>
        <div>
          <label class="block text-xs font-medium text-gray-500 mb-1">Budget</label>
          <select name="budget_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:border-transparent focus:bg-white">
            <option value="">— Semua Transaksi —</option>
            <?php foreach ($budgetList as $b):
              $isAct = ($today >= $b['start_date'] && $today <= $b['end_date']);
              $lbl   = $b['label'] ?: 'Budget';
            ?>
            <option value="<?= $b['id'] ?>" <?= ($selectedBudget && $selectedBudget['id'] == $b['id']) ? 'selected' : '' ?>>
              <?= $isAct ? '● ' : '' ?><?= htmlspecialchars($lbl) ?>
              (<?= date('d M Y', strtotime($b['start_date'])) ?> – <?= date('d M Y', strtotime($b['end_date'])) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div>
          <label class="block text-xs font-medium text-gray-500 mb-1">Kategori</label>
          <select name="category_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:border-transparent focus:bg-white">
            <option value="">Semua Kategori</option>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $c['id']==$filterCat ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-gray-500 mb-1">Tipe</label>
          <select name="type" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:border-transparent focus:bg-white">
            <option value="">Semua</option>
            <option value="income"  <?= $filterType==='income'  ? 'selected' : '' ?>>Pemasukan</option>
            <option value="expense" <?= $filterType==='expense' ? 'selected' : '' ?>>Pengeluaran</option>
          </select>
        </div>
      </div>
      <div class="mt-3 flex justify-end">
        <button type="submit"
                class="w-full lg:w-auto px-6 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition-colors font-medium">
          Terapkan Filter
        </button>
      </div>

      <?php if ($selectedBudget || $filterCat || $filterType): ?>
      <div class="mt-3 flex items-center gap-2 flex-wrap">
        <span class="text-xs text-gray-500">Filter aktif:</span>
        <?php if ($selectedBudget): ?>
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700">
          <?= htmlspecialchars($selectedBudget['label'] ?: 'Budget') ?>
        </span>
        <?php endif; ?>
        <?php if ($filterType): ?>
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium
                     <?= $filterType==='income' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
          <?= $filterType==='income' ? 'Pemasukan' : 'Pengeluaran' ?>
        </span>
        <?php endif; ?>
        <?php if ($filterCat): ?>
        <?php $catName = ''; foreach($cats as $c) { if($c['id']==$filterCat) $catName=$c['name']; } ?>
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
          <?= htmlspecialchars($catName) ?>
        </span>
        <?php endif; ?>
        <a href="<?= BASE ?>/transactions"
           class="text-xs text-gray-400 hover:text-red-500 underline">Hapus filter</a>
      </div>
      <?php endif; ?>
    </form>
  </div>

  <!-- Summary cards: satu card, tiga kolom, tanpa icon agar tidak terpotong di mobile -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm mb-5 overflow-hidden">
    <div class="grid grid-cols-3 divide-x divide-gray-100">
      <div class="p-3 sm:p-5">
        <div class="flex items-center gap-1.5 mb-1">
          <span class="w-2 h-2 rounded-full bg-green-500 flex-shrink-0"></span>
          <p class="text-xs text-gray-500 font-medium truncate">Masuk</p>
        </div>
        <p class="text-xs sm:text-base font-bold text-green-600 leading-snug">
          Rp <?= number_format($totalIn,0,',','.') ?>
        </p>
      </div>
      <div class="p-3 sm:p-5">
        <div class="flex items-center gap-1.5 mb-1">
          <span class="w-2 h-2 rounded-full bg-red-500 flex-shrink-0"></span>
          <p class="text-xs text-gray-500 font-medium truncate">Keluar</p>
        </div>
        <p class="text-xs sm:text-base font-bold text-red-600 leading-snug">
          Rp <?= number_format($totalOut,0,',','.') ?>
        </p>
      </div>
      <div class="p-3 sm:p-5">
        <div class="flex items-center gap-1.5 mb-1">
          <span class="w-2 h-2 rounded-full <?= $balance >= 0 ? 'bg-blue-500' : 'bg-orange-500' ?> flex-shrink-0"></span>
          <p class="text-xs text-gray-500 font-medium truncate">Selisih</p>
        </div>
        <p class="text-xs sm:text-base font-bold <?= $balance >= 0 ? 'text-blue-600' : 'text-orange-600' ?> leading-snug">
          <?= $balance < 0 ? '−' : '' ?>Rp <?= number_format(abs($balance),0,',','.') ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Transaction list -->
  <?php if (empty($transactions)): ?>
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm py-16 text-center">
    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
      <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
      </svg>
    </div>
    <p class="text-gray-500 font-medium">Tidak ada transaksi</p>
    <p class="text-gray-400 text-sm mt-1">Coba ubah filter atau tambah transaksi baru</p>
    <?php if ($canCreate): ?>
    <a href="<?= BASE ?>/transactions/create"
       class="inline-flex items-center gap-2 mt-4 bg-blue-600 text-white px-5 py-2 rounded-xl text-sm font-medium hover:bg-blue-700">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      Tambah Transaksi
    </a>
    <?php endif; ?>
  </div>

  <?php else: ?>

  <!-- Desktop table -->
  <div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
      <thead>
        <tr class="bg-gray-50 border-b border-gray-100">
          <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tanggal</th>
          <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Kategori</th>
          <?php if ($role === 'admin'): ?>
          <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">User</th>
          <?php endif; ?>
          <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Catatan</th>
          <th class="text-right px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Jumlah</th>
          <?php if ($canEdit || $canDelete): ?>
          <th class="text-center px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-50">
        <?php foreach ($transactions as $tx): ?>
        <tr class="hover:bg-gray-50 transition-colors group">
          <!-- Tanggal dengan indikator warna -->
          <td class="px-5 py-3.5">
            <div class="flex items-center gap-2">
              <div class="w-1 h-8 rounded-full <?= $tx['type']==='income' ? 'bg-green-400' : 'bg-red-400' ?>"></div>
              <div>
                <p class="font-medium text-gray-700"><?= date('d M', strtotime($tx['date'])) ?></p>
                <p class="text-xs text-gray-400"><?= date('Y', strtotime($tx['date'])) ?></p>
              </div>
            </div>
          </td>

          <!-- Kategori -->
          <td class="px-5 py-3.5">
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium
                         <?= $tx['type']==='income' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
              <span class="w-1.5 h-1.5 rounded-full <?= $tx['type']==='income' ? 'bg-green-500' : 'bg-red-500' ?>"></span>
              <?= htmlspecialchars($tx['cat_name']) ?>
            </span>
          </td>

          <!-- User -->
          <td class="px-5 py-3.5">
            <div class="flex items-center gap-2">
              <div class="w-6 h-6 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs flex-shrink-0">
                <?= strtoupper(substr($tx['user_name'], 0, 1)) ?>
              </div>
              <span class="text-gray-600 text-xs"><?= htmlspecialchars($tx['user_name']) ?></span>
            </div>
          </td>

          <!-- Catatan -->
          <td class="px-5 py-3.5 max-w-xs">
            <?php if ($tx['note']): ?>
            <p class="text-gray-500 text-xs truncate"><?= htmlspecialchars($tx['note']) ?></p>
            <?php else: ?>
            <span class="text-gray-300 text-xs">—</span>
            <?php endif; ?>
          </td>

          <!-- Jumlah -->
          <td class="px-5 py-3.5 text-right">
            <p class="font-bold <?= $tx['type']==='income' ? 'text-green-600' : 'text-red-600' ?> whitespace-nowrap">
              <?= $tx['type']==='income' ? '+' : '−' ?> Rp <?= number_format($tx['amount'],0,',','.') ?>
            </p>
          </td>

          <!-- Aksi -->
          <?php if ($canEdit || $canDelete): ?>
          <td class="px-5 py-3.5 text-center">
            <?php if ($role === 'admin' || $tx['user_id'] == $userId): ?>
            <div class="flex items-center justify-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
              <?php if ($canEdit): ?>
              <a href="<?= BASE ?>/transactions/edit?id=<?= $tx['id'] ?>"
                 title="Edit"
                 class="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
              </a>
              <?php endif; ?>
              <?php if ($canDelete): ?>
              <button type="button" title="Hapus"
                      onclick="confirmDelete('<?= BASE ?>/transactions/delete', <?= $tx['id'] ?>, 'Hapus Transaksi?', 'Transaksi ini akan dihapus permanen.')"
                      class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
              </button>
              <?php endif; ?>
            </div>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Footer tabel -->
    <div class="px-5 py-3 border-t border-gray-100 bg-gray-50 flex items-center justify-between">
      <p class="text-xs text-gray-500"><?= count($transactions) ?> transaksi ditemukan</p>
      <div class="flex items-center gap-4 text-xs">
        <span class="text-green-600 font-semibold">+ Rp <?= number_format($totalIn,0,',','.') ?></span>
        <span class="text-gray-300">|</span>
        <span class="text-red-600 font-semibold">− Rp <?= number_format($totalOut,0,',','.') ?></span>
      </div>
    </div>
  </div>

  <!-- Mobile card list -->
  <div class="md:hidden space-y-3">
    <?php foreach ($transactions as $tx): ?>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
          <!-- Ikon tipe -->
          <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center
                      <?= $tx['type']==='income' ? 'bg-green-100' : 'bg-red-100' ?>">
            <svg class="w-5 h-5 <?= $tx['type']==='income' ? 'text-green-600' : 'text-red-600' ?>"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <?= $tx['type']==='income'
                ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>'
                : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>' ?>
            </svg>
          </div>
          <div class="min-w-0">
            <p class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($tx['cat_name']) ?></p>
            <?php if ($tx['note']): ?>
            <p class="text-xs text-gray-400 truncate mt-0.5"><?= htmlspecialchars($tx['note']) ?></p>
            <?php endif; ?>
            <div class="flex items-center gap-2 mt-1">
              <span class="text-xs text-gray-400"><?= date('d M Y', strtotime($tx['date'])) ?></span>
              <span class="text-xs text-gray-300">•</span>
              <span class="text-xs text-gray-400"><?= htmlspecialchars($tx['user_name']) ?></span>
            </div>
          </div>
        </div>
        <div class="text-right flex-shrink-0">
          <p class="font-bold <?= $tx['type']==='income' ? 'text-green-600' : 'text-red-600' ?> text-sm">
            <?= $tx['type']==='income' ? '+' : '−' ?> Rp <?= number_format($tx['amount'],0,',','.') ?>
          </p>
          <?php if (($canEdit || $canDelete) && ($role === 'admin' || $tx['user_id'] == $userId)): ?>
          <div class="flex items-center justify-end gap-2 mt-2">
            <?php if ($canEdit): ?>
            <a href="<?= BASE ?>/transactions/edit?id=<?= $tx['id'] ?>"
               class="text-xs text-blue-600 hover:underline">Edit</a>
            <?php endif; ?>
            <?php if ($canDelete): ?>
            <button type="button" class="text-xs text-red-500 hover:underline"
                    onclick="confirmDelete('<?= BASE ?>/transactions/delete', <?= $tx['id'] ?>, 'Hapus Transaksi?', 'Transaksi ini akan dihapus permanen.')">Hapus</button>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <p class="text-xs text-center text-gray-400 py-2"><?= count($transactions) ?> transaksi ditemukan</p>
  </div>

  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
