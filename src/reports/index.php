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

  <!-- AI Consultation Panel -->
  <div class="bg-gradient-to-br from-indigo-900 via-indigo-950 to-blue-950 rounded-2xl shadow-xl border border-indigo-800 p-6 mb-6 text-white relative overflow-hidden group">
    <!-- Glowing background effects -->
    <div class="absolute -right-16 -top-16 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl group-hover:bg-indigo-500/20 transition-all duration-700"></div>
    <div class="absolute -left-16 -bottom-16 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl group-hover:bg-blue-500/20 transition-all duration-700"></div>
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative z-10">
      <div class="flex items-start gap-4">
        <!-- AI Sparkle Icon -->
        <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-indigo-500 to-blue-500 flex items-center justify-center shadow-lg shadow-indigo-500/30 flex-shrink-0 animate-pulse">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
          </svg>
        </div>
        <div>
          <h3 class="text-lg font-bold tracking-tight">Konsultasi AI Gemini</h3>
          <p class="text-indigo-200 text-sm mt-0.5">Dapatkan analisis keuangan mendalam dan rekomendasi taktis dari AI secara instan.</p>
        </div>
      </div>
      
      <button id="btn-consult-ai" onclick="runAiConsultation(<?= $budget['id'] ?>)" 
              class="px-5 py-3 bg-white text-indigo-950 font-semibold text-sm rounded-xl hover:bg-indigo-50 hover:shadow-lg hover:scale-[1.02] active:scale-[0.98] transition-all duration-300 flex items-center justify-center gap-2 whitespace-nowrap self-start sm:self-center shadow-md">
        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
        </svg>
        Analisis Laporan
      </button>
    </div>

    <!-- AI Output Area -->
    <div id="ai-response-container" class="hidden mt-6 pt-6 border-t border-indigo-800/60 relative z-10 transition-all duration-500 ease-in-out">
      <!-- Loading Skeleton -->
      <div id="ai-loading" class="hidden space-y-4 animate-pulse">
        <div class="h-4 bg-indigo-800/40 rounded w-1/4"></div>
        <div class="space-y-2">
          <div class="h-4 bg-indigo-800/40 rounded w-full"></div>
          <div class="h-4 bg-indigo-800/40 rounded w-5/6"></div>
        </div>
        <div class="pt-2 space-y-2">
          <div class="h-3 bg-indigo-800/40 rounded w-1/3"></div>
          <div class="h-3 bg-indigo-800/40 rounded w-1/2"></div>
        </div>
      </div>

      <!-- Result Card -->
      <div id="ai-result" class="hidden space-y-4">
        <!-- Status Badge -->
        <div class="flex items-center gap-2.5">
          <span class="text-xs text-indigo-300 font-medium uppercase tracking-wider">Status Keuangan:</span>
          <span id="ai-status-badge" class="px-3 py-1 rounded-full text-xs font-bold shadow-sm"></span>
        </div>

        <!-- Conclusion -->
        <div class="bg-indigo-950/40 border border-indigo-800/40 rounded-xl p-4 text-indigo-100 text-sm leading-relaxed">
          <p id="ai-conclusion"></p>
        </div>

        <!-- Recommendations -->
        <div>
          <h4 class="text-sm font-semibold text-indigo-300 mb-2.5 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
            Rekomendasi AI:
          </h4>
          <ul id="ai-recommendations" class="space-y-2 text-sm text-indigo-200">
            <!-- Dynamic items -->
          </ul>
        </div>
      </div>

      <!-- Error Card -->
      <div id="ai-error" class="hidden bg-red-950/40 border border-red-800/40 text-red-200 rounded-xl p-4 text-sm flex items-start gap-2.5">
        <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div>
          <h4 class="font-bold text-red-300">Gagal Memuat Analisis</h4>
          <p id="ai-error-message" class="mt-1 leading-relaxed"></p>
        </div>
      </div>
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

function runAiConsultation(budgetId) {
  const container = document.getElementById('ai-response-container');
  const btn = document.getElementById('btn-consult-ai');
  const loading = document.getElementById('ai-loading');
  const result = document.getElementById('ai-result');
  const errorCard = document.getElementById('ai-error');
  
  // Show container, show loading, hide result/error
  container.classList.remove('hidden');
  loading.classList.remove('hidden');
  result.classList.add('hidden');
  errorCard.classList.add('hidden');
  
  // Disable button and show text loading
  btn.disabled = true;
  const originalHtml = btn.innerHTML;
  btn.innerHTML = `
    <svg class="animate-spin h-4 w-4 text-indigo-950" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
    </svg>
    Menganalisis...
  `;
  
  fetch(`<?= BASE ?>/src/reports/ai_consult.php?budget_id=${budgetId}`)
    .then(response => {
      if (!response.ok) {
        throw new Error('HTTP error ' + response.status);
      }
      return response.text();
    })
    .then(text => {
      try {
        const data = JSON.parse(text);
        loading.classList.add('hidden');
        if (data.error) {
          document.getElementById('ai-error-message').innerText = data.error;
          errorCard.classList.remove('hidden');
        } else {
          // Setup status badge
          const badge = document.getElementById('ai-status-badge');
          badge.innerText = data.status;
          
          // Reset classes
          badge.className = 'px-3 py-1 rounded-full text-xs font-bold shadow-sm';
          if (data.status === 'SANGAT SEHAT') {
            badge.classList.add('bg-green-500', 'text-white');
          } else if (data.status === 'SEHAT') {
            badge.classList.add('bg-emerald-600', 'text-white');
          } else if (data.status === 'PERINGATAN') {
            badge.classList.add('bg-yellow-500', 'text-indigo-950');
          } else {
            badge.classList.add('bg-red-500', 'text-white');
          }
          
          // Set conclusion
          document.getElementById('ai-conclusion').innerText = data.conclusion;
          
          // Set recommendations
          const recList = document.getElementById('ai-recommendations');
          recList.innerHTML = '';
          data.recommendations.forEach((rec, idx) => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2.5';
            li.innerHTML = `
              <span class="w-5 h-5 rounded-full bg-indigo-800/60 flex items-center justify-center text-xs font-bold text-indigo-200 mt-0.5 flex-shrink-0">
                ${idx + 1}
              </span>
              <span>${rec}</span>
            `;
            recList.appendChild(li);
          });
          
          result.classList.remove('hidden');
        }
      } catch (e) {
        console.error('JSON Parse Error:', e, 'Raw text:', text);
        loading.classList.add('hidden');
        document.getElementById('ai-error-message').innerText = 'Format respons tidak valid (bukan JSON). Detail: ' + text.substring(0, 300);
        errorCard.classList.remove('hidden');
      }
    })
    .catch(err => {
      loading.classList.add('hidden');
      document.getElementById('ai-error-message').innerText = 'Terjadi kesalahan: ' + err.message;
      errorCard.classList.remove('hidden');
    })
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = originalHtml;
    });
}
</script>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
