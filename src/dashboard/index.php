<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$today  = date('Y-m-d');

// Semua budget — aktif dulu
$stmtAll = $db->prepare("
    SELECT *,
        CASE WHEN :today BETWEEN start_date AND end_date THEN 0 ELSE 1 END AS sort_order
    FROM budgets
    ORDER BY sort_order ASC, start_date DESC
");
$stmtAll->execute(['today' => $today]);
$budgetList = $stmtAll->fetchAll();

// Budget terpilih
$selectedId = (int)($_GET['budget_id'] ?? 0);
$budget = null;
if ($selectedId) {
    foreach ($budgetList as $b) { if ($b['id'] == $selectedId) { $budget = $b; break; } }
}
if (!$budget && !empty($budgetList)) $budget = $budgetList[0];

// Rentang tanggal
if ($budget) {
    $start = $budget['start_date'];
    $end   = $budget['end_date'];
} else {
    $start = date('Y-m-01');
    $end   = date('Y-m-t');
}
$rangeParams = ['start' => $start, 'end' => $end];
$rangeWhere  = 't.date BETWEEN :start AND :end';

// Angka ringkasan
$stmtIn = $db->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='income' AND $rangeWhere");
$stmtIn->execute($rangeParams);
$totalIncome = (float)$stmtIn->fetchColumn();

$stmtEx = $db->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='expense' AND $rangeWhere");
$stmtEx->execute($rangeParams);
$totalExpense = (float)$stmtEx->fetchColumn();

$balance      = $totalIncome - $totalExpense;
$budgetAmount = $budget ? (float)$budget['amount'] : 0;
$budgetPct    = $budgetAmount > 0 ? min(100, round(($totalExpense / $budgetAmount) * 100)) : 0;
$budgetSisa   = $budgetAmount - $totalExpense;

// 5 transaksi terakhir dalam periode
$stmtTx = $db->prepare("SELECT t.*, c.name as cat_name, u.name as user_name
    FROM transactions t
    JOIN categories c ON c.id = t.category_id
    JOIN users u ON u.id = t.user_id
    WHERE $rangeWhere
    ORDER BY t.date DESC, t.created_at DESC LIMIT 5");
$stmtTx->execute($rangeParams);
$recentTx = $stmtTx->fetchAll();

$pageTitle   = 'Dashboard';
$currentPage = 'dashboard';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';

// Warna budget
if ($budgetPct >= 100)    { $bBar='bg-red-500';    $bTxt='text-red-600';    $bStatus='Overbudget'; }
elseif ($budgetPct >= 80) { $bBar='bg-yellow-400'; $bTxt='text-yellow-600'; $bStatus='Hampir habis'; }
else                      { $bBar='bg-green-500';  $bTxt='text-green-600';  $bStatus='Aman'; }
?>

<div class="lg:ml-64 p-4 sm:p-6">

  <!-- Header -->
  <div class="flex items-start justify-between gap-3 mb-6">
    <div>
      <h2 class="text-2xl font-bold text-gray-800">Dashboard</h2>
      <p class="text-sm text-gray-400 mt-0.5">
        <?= $budget
          ? date('d M Y', strtotime($start)) . ' – ' . date('d M Y', strtotime($end))
          : date('F Y') ?>
      </p>
    </div>
    <?php if (!empty($budgetList)): ?>
    <form method="GET" action="<?= BASE ?>/dashboard" class="flex-shrink-0">
      <select name="budget_id" onchange="this.form.submit()"
              class="border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none max-w-[180px] sm:max-w-xs text-gray-600">
        <?php foreach ($budgetList as $b):
          $isAct = ($today >= $b['start_date'] && $today <= $b['end_date']);
          $lbl   = $b['label'] ?: 'Budget';
        ?>
        <option value="<?= $b['id'] ?>" <?= ($budget && $budget['id'] == $b['id']) ? 'selected' : '' ?>>
          <?= $isAct ? '● ' : '' ?><?= htmlspecialchars($lbl) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </form>
    <?php endif; ?>
  </div>

  <?php if (!$budget): ?>
  <!-- Belum ada budget -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm py-16 text-center">
    <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
      <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/>
      </svg>
    </div>
    <p class="text-gray-600 font-medium">Belum ada budget</p>
    <p class="text-gray-400 text-sm mt-1">Buat budget untuk mulai melacak pengeluaran</p>
    <?php if (hasPermission('budgets.manage')): ?>
    <a href="<?= BASE ?>/budgets/create"
       class="inline-flex items-center gap-2 mt-4 bg-blue-600 text-white px-5 py-2 rounded-xl text-sm font-medium hover:bg-blue-700">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      Buat Budget
    </a>
    <?php endif; ?>
  </div>

  <?php else: ?>

  <!-- Ringkasan: Pemasukan / Pengeluaran / Saldo -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm mb-4 overflow-hidden">
    <div class="grid grid-cols-3 divide-x divide-gray-100">
      <div class="p-4 sm:p-5">
        <p class="text-xs text-gray-400 mb-1">Pemasukan</p>
        <p class="text-sm sm:text-base font-bold text-green-600 leading-snug">
          Rp <?= number_format($totalIncome,0,',','.') ?>
        </p>
      </div>
      <div class="p-4 sm:p-5">
        <p class="text-xs text-gray-400 mb-1">Pengeluaran</p>
        <p class="text-sm sm:text-base font-bold text-red-600 leading-snug">
          Rp <?= number_format($totalExpense,0,',','.') ?>
        </p>
      </div>
      <div class="p-4 sm:p-5">
        <p class="text-xs text-gray-400 mb-1">Saldo</p>
        <p class="text-sm sm:text-base font-bold <?= $balance >= 0 ? 'text-blue-600' : 'text-orange-500' ?> leading-snug">
          <?= $balance < 0 ? '−' : '' ?>Rp <?= number_format(abs($balance),0,',','.') ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Budget progress -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-5 mb-4">
    <div class="flex items-center justify-between mb-3">
      <div class="min-w-0">
        <p class="font-medium text-gray-700 text-sm truncate">
          <?= htmlspecialchars($budget['label'] ?: 'Budget Pengeluaran') ?>
        </p>
        <p class="text-xs text-gray-400 mt-0.5">Batas Rp <?= number_format($budgetAmount,0,',','.') ?></p>
      </div>
      <span class="text-xs font-semibold <?= $bTxt ?> flex-shrink-0 ml-3"><?= $bStatus ?> · <?= $budgetPct ?>%</span>
    </div>
    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden mb-2.5">
      <div class="<?= $bBar ?> h-2 rounded-full transition-all duration-500" style="width:<?= $budgetPct ?>%"></div>
    </div>
    <div class="flex justify-between text-xs text-gray-400">
      <span>Terpakai <span class="<?= $bTxt ?> font-semibold">Rp <?= number_format($totalExpense,0,',','.') ?></span></span>
      <span><?= $budgetSisa >= 0 ? 'Sisa' : 'Lebih' ?> <span class="<?= $bTxt ?> font-semibold">Rp <?= number_format(abs($budgetSisa),0,',','.') ?></span></span>
    </div>
  </div>

  <!-- Transaksi terakhir -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 border-b border-gray-100">
      <p class="font-medium text-gray-700 text-sm">Transaksi Terakhir</p>
      <a href="<?= BASE ?>/transactions" class="text-blue-600 text-xs hover:underline">Lihat semua &rarr;</a>
    </div>

    <?php if (empty($recentTx)): ?>
    <p class="text-center text-gray-400 text-sm py-10">Belum ada transaksi dalam periode ini.</p>
    <?php else: ?>
    <ul class="divide-y divide-gray-50">
      <?php foreach ($recentTx as $tx): ?>
      <li class="flex items-center gap-3 px-4 sm:px-5 py-3">
        <!-- Indikator warna -->
        <div class="w-1.5 h-8 rounded-full flex-shrink-0 <?= $tx['type']==='income' ? 'bg-green-400' : 'bg-red-400' ?>"></div>
        <!-- Info -->
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-gray-700 truncate"><?= htmlspecialchars($tx['cat_name']) ?></p>
          <p class="text-xs text-gray-400">
            <?= date('d M Y', strtotime($tx['date'])) ?> · <?= htmlspecialchars($tx['user_name']) ?>
          </p>
        </div>
        <!-- Jumlah -->
        <p class="text-sm font-bold flex-shrink-0 <?= $tx['type']==='income' ? 'text-green-600' : 'text-red-600' ?>">
          <?= $tx['type']==='income' ? '+' : '−' ?> Rp <?= number_format($tx['amount'],0,',','.') ?>
        </p>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>

  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
