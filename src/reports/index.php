<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('reports.view')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/dashboard'); exit;
}

$db    = getDB();
$today = date('Y-m-d');

// Semua budget untuk dropdown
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

if ($budget) {
    $start = $budget['start_date'];
    $end   = $budget['end_date'];
} else {
    $start = date('Y-m-01');
    $end   = date('Y-m-t');
}

$params   = ['start' => $start, 'end' => $end];
$whereStr = 't.date BETWEEN :start AND :end';

$stmtPie = $db->prepare("SELECT c.name, SUM(t.amount) as total
    FROM transactions t JOIN categories c ON c.id = t.category_id
    WHERE t.type='expense' AND $whereStr GROUP BY c.id, c.name ORDER BY total DESC");
$stmtPie->execute($params);
$pieData = $stmtPie->fetchAll();

$stmtInCat = $db->prepare("SELECT c.name, SUM(t.amount) as total
    FROM transactions t JOIN categories c ON c.id = t.category_id
    WHERE t.type='income' AND $whereStr GROUP BY c.id, c.name ORDER BY total DESC");
$stmtInCat->execute($params);
$incomeData = $stmtInCat->fetchAll();

// Tren 6 bulan terakhir relatif dari bulan akhir budget
$trendMonths = []; $trendIncome = []; $trendExpense = [];
$endMonth = (int)date('m', strtotime($end));
$endYear  = (int)date('Y', strtotime($end));
for ($i = 5; $i >= 0; $i--) {
    $ts = mktime(0,0,0,$endMonth - $i,1,$endYear);
    $m  = (int)date('m', $ts); $y = (int)date('Y', $ts);
    $trendMonths[] = date('M Y', $ts);

    $si = $db->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='income'  AND MONTH(t.date)=:m AND YEAR(t.date)=:y");
    $si->execute(['m' => $m, 'y' => $y]); $trendIncome[] = (float)$si->fetchColumn();

    $se = $db->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='expense' AND MONTH(t.date)=:m AND YEAR(t.date)=:y");
    $se->execute(['m' => $m, 'y' => $y]); $trendExpense[] = (float)$se->fetchColumn();
}

$stmtTx = $db->prepare("SELECT t.*, c.name as cat_name, u.name as user_name
    FROM transactions t JOIN categories c ON c.id = t.category_id JOIN users u ON u.id = t.user_id
    WHERE $whereStr ORDER BY t.date DESC, t.created_at DESC");
$stmtTx->execute($params);
$transactions = $stmtTx->fetchAll();

$totalIncome  = array_sum(array_column($incomeData, 'total'));
$totalExpense = array_sum(array_column($pieData, 'total'));

$chartColors = ['#3b82f6','#ef4444','#22c55e','#f59e0b','#8b5cf6','#ec4899','#14b8a6','#f97316','#64748b','#0ea5e9'];

$pageTitle   = 'Laporan';
$currentPage = 'reports';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6">

  <!-- Header -->
  <div class="flex items-start justify-between gap-3 mb-6">
    <div>
      <h2 class="text-2xl font-bold text-gray-800">Laporan Keuangan</h2>
      <p class="text-sm text-gray-400 mt-0.5">
        <?= $budget
          ? date('d M Y', strtotime($start)) . ' – ' . date('d M Y', strtotime($end))
          : 'Pilih budget untuk melihat laporan' ?>
      </p>
    </div>
    <?php if (!empty($budgetList)): ?>
    <form method="GET" action="<?= BASE ?>/reports" class="flex-shrink-0">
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
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm py-16 text-center">
    <p class="text-gray-500 font-medium">Belum ada budget</p>
    <p class="text-gray-400 text-sm mt-1">Buat budget terlebih dahulu untuk melihat laporan</p>
  </div>
  <?php else: ?>

  <!-- Ringkasan -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-green-500">
      <p class="text-sm text-gray-500 mb-1">Total Pemasukan</p>
      <p class="text-2xl font-bold text-green-600">Rp <?= number_format($totalIncome,0,',','.') ?></p>
    </div>
    <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-red-500">
      <p class="text-sm text-gray-500 mb-1">Total Pengeluaran</p>
      <p class="text-2xl font-bold text-red-600">Rp <?= number_format($totalExpense,0,',','.') ?></p>
    </div>
    <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-blue-500">
      <p class="text-sm text-gray-500 mb-1">Selisih</p>
      <?php $diff = $totalIncome - $totalExpense; ?>
      <p class="text-2xl font-bold <?= $diff>=0 ? 'text-blue-600' : 'text-red-600' ?>">
        <?= $diff < 0 ? '−' : '' ?>Rp <?= number_format(abs($diff),0,',','.') ?>
      </p>
    </div>
  </div>

  <!-- Charts -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5">
      <h3 class="font-semibold text-gray-700 mb-4">Pengeluaran per Kategori</h3>
      <?php if (empty($pieData)): ?>
        <p class="text-gray-400 text-sm text-center py-10">Tidak ada data pengeluaran.</p>
      <?php else: ?>
        <canvas id="pieChart" height="250"></canvas>
      <?php endif; ?>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
      <h3 class="font-semibold text-gray-700 mb-4">Tren 6 Bulan Terakhir</h3>
      <canvas id="trendChart" height="250"></canvas>
    </div>
  </div>

  <!-- Rincian -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm">
      <div class="px-5 py-4 border-b"><h3 class="font-semibold text-gray-700">Rincian Pemasukan</h3></div>
      <?php if (empty($incomeData)): ?>
        <p class="text-gray-400 text-sm text-center py-8">Tidak ada data.</p>
      <?php else: ?>
      <table class="w-full text-sm">
        <thead class="bg-gray-50"><tr>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Kategori</th>
          <th class="text-right px-5 py-3 text-gray-500 font-medium">Jumlah</th>
          <th class="text-right px-5 py-3 text-gray-500 font-medium">%</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
          <?php foreach ($incomeData as $r): $pct = $totalIncome > 0 ? round(($r['total']/$totalIncome)*100) : 0; ?>
          <tr>
            <td class="px-5 py-3 text-gray-700"><?= htmlspecialchars($r['name']) ?></td>
            <td class="px-5 py-3 text-right text-green-600 font-medium">Rp <?= number_format($r['total'],0,',','.') ?></td>
            <td class="px-5 py-3 text-right text-gray-400"><?= $pct ?>%</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm">
      <div class="px-5 py-4 border-b"><h3 class="font-semibold text-gray-700">Rincian Pengeluaran</h3></div>
      <?php if (empty($pieData)): ?>
        <p class="text-gray-400 text-sm text-center py-8">Tidak ada data.</p>
      <?php else: ?>
      <table class="w-full text-sm">
        <thead class="bg-gray-50"><tr>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Kategori</th>
          <th class="text-right px-5 py-3 text-gray-500 font-medium">Jumlah</th>
          <th class="text-right px-5 py-3 text-gray-500 font-medium">%</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
          <?php foreach ($pieData as $r): $pct = $totalExpense > 0 ? round(($r['total']/$totalExpense)*100) : 0; ?>
          <tr>
            <td class="px-5 py-3 text-gray-700"><?= htmlspecialchars($r['name']) ?></td>
            <td class="px-5 py-3 text-right text-red-600 font-medium">Rp <?= number_format($r['total'],0,',','.') ?></td>
            <td class="px-5 py-3 text-right text-gray-400"><?= $pct ?>%</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Detail transaksi -->
  <div class="bg-white rounded-xl shadow-sm">
    <div class="px-5 py-4 border-b">
      <h3 class="font-semibold text-gray-700">
        Detail Transaksi — <?= htmlspecialchars($budget['label'] ?: 'Budget') ?>
      </h3>
    </div>
    <?php if (empty($transactions)): ?>
      <p class="text-gray-400 text-sm text-center py-12">Tidak ada transaksi.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b"><tr>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Tanggal</th>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Kategori</th>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">User</th>
          <th class="text-left px-5 py-3 text-gray-500 font-medium">Catatan</th>
          <th class="text-right px-5 py-3 text-gray-500 font-medium">Jumlah</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
          <?php foreach ($transactions as $tx): ?>
          <tr class="hover:bg-gray-50">
            <td class="px-5 py-3 text-gray-600 whitespace-nowrap"><?= date('d M Y', strtotime($tx['date'])) ?></td>
            <td class="px-5 py-3">
              <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium
                           <?= $tx['type']==='income' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                <?= htmlspecialchars($tx['cat_name']) ?>
              </span>
            </td>
            <td class="px-5 py-3 text-gray-600"><?= htmlspecialchars($tx['user_name']) ?></td>
            <td class="px-5 py-3 text-gray-500 max-w-xs truncate"><?= htmlspecialchars($tx['note'] ?? '-') ?></td>
            <td class="px-5 py-3 text-right font-semibold whitespace-nowrap
                       <?= $tx['type']==='income' ? 'text-green-600' : 'text-red-600' ?>">
              <?= $tx['type']==='income' ? '+' : '−' ?> Rp <?= number_format($tx['amount'],0,',','.') ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <?php endif; ?>
</div>

<script>
<?php if ($budget && !empty($pieData)): ?>
new Chart(document.getElementById('pieChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_column($pieData, 'name')) ?>,
    datasets: [{ data: <?= json_encode(array_map(fn($r) => (float)$r['total'], $pieData)) ?>,
      backgroundColor: <?= json_encode(array_slice($chartColors, 0, count($pieData))) ?>,
      borderWidth: 2, borderColor: '#fff' }]
  },
  options: { responsive: true, plugins: {
    legend: { position: 'bottom' },
    tooltip: { callbacks: { label: ctx => ctx.label + ': Rp ' + ctx.raw.toLocaleString('id-ID') } }
  }}
});
<?php endif; ?>
<?php if ($budget): ?>
new Chart(document.getElementById('trendChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($trendMonths) ?>,
    datasets: [
      { label: 'Pemasukan',   data: <?= json_encode($trendIncome) ?>,  backgroundColor: '#22c55e80', borderColor: '#16a34a', borderWidth: 1 },
      { label: 'Pengeluaran', data: <?= json_encode($trendExpense) ?>, backgroundColor: '#ef444480', borderColor: '#dc2626', borderWidth: 1 }
    ]
  },
  options: { responsive: true, plugins: { legend: { position: 'top' } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') } } } }
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
