<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('budgets.view')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/dashboard'); exit;
}

$db        = getDB();
$userId    = $_SESSION['user_id'];
$canManage = hasPermission('budgets.manage');
$today     = date('Y-m-d');

$stmt = $db->query("
    SELECT b.*,
        COALESCE((
            SELECT SUM(t.amount) FROM transactions t
            WHERE t.type = 'expense'
              AND t.date >= b.start_date
              AND t.date <= b.end_date
        ), 0) AS spent
    FROM budgets b
    ORDER BY b.start_date DESC
");
$budgets = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle   = 'Budget';
$currentPage = 'budgets';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6">

  <!-- Header -->
  <div class="flex items-center justify-between gap-3 mb-6">
    <div>
      <h2 class="text-2xl font-bold text-gray-800">Budget</h2>
      <p class="text-sm text-gray-500 mt-0.5">Batas total pengeluaran per periode</p>
    </div>
    <?php if ($canManage): ?>
    <a href="<?= BASE ?>/budgets/create"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-colors shadow-sm flex-shrink-0">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      <span class="hidden sm:inline">Buat Budget</span>
      <span class="sm:hidden">Buat</span>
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

  <?php if (empty($budgets)): ?>
  <!-- Empty state -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm py-16 text-center">
    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
      <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/>
      </svg>
    </div>
    <p class="text-gray-500 font-medium">Belum ada budget</p>
    <p class="text-gray-400 text-sm mt-1">Buat batas pengeluaran untuk periode tertentu</p>
    <?php if ($canManage): ?>
    <a href="<?= BASE ?>/budgets/create"
       class="inline-flex items-center gap-2 mt-4 bg-blue-600 text-white px-5 py-2 rounded-xl text-sm font-medium hover:bg-blue-700">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
      </svg>
      Buat Budget Sekarang
    </a>
    <?php endif; ?>
  </div>

  <?php else: ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?php foreach ($budgets as $b):
      $pct  = $b['amount'] > 0 ? min(100, round(($b['spent'] / $b['amount']) * 100)) : 0;
      $sisa = (float)$b['amount'] - (float)$b['spent'];
      $over = $sisa < 0;
      $isActive = ($today >= $b['start_date'] && $today <= $b['end_date']);
      $isFuture = ($today < $b['start_date']);

      if ($pct >= 100)    { $bar='bg-red-500';    $txt='text-red-600';    $iconBg='bg-red-100';    $iconTxt='text-red-500';    $badgeBg='bg-red-100';    $badgeTxt='text-red-700';    $status='Overbudget'; }
      elseif ($pct >= 80) { $bar='bg-yellow-400'; $txt='text-yellow-600'; $iconBg='bg-yellow-100'; $iconTxt='text-yellow-500'; $badgeBg='bg-yellow-100'; $badgeTxt='text-yellow-700'; $status='Hampir Habis'; }
      else                { $bar='bg-green-500';  $txt='text-green-600';  $iconBg='bg-green-100';  $iconTxt='text-green-500';  $badgeBg='bg-green-100';  $badgeTxt='text-green-700';  $status='Aman'; }

      $label    = $b['label'] ?: 'Budget Pengeluaran';
      $startFmt = date('d M Y', strtotime($b['start_date']));
      $endFmt   = date('d M Y', strtotime($b['end_date']));
    ?>
    <div class="bg-white rounded-2xl border <?= $isActive ? 'border-blue-200 ring-2 ring-blue-100' : 'border-gray-100' ?> shadow-sm p-5">

      <!-- Label + badge + aksi -->
      <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2 mb-0.5">
            <p class="font-semibold text-gray-800 truncate"><?= htmlspecialchars($label) ?></p>
            <?php if ($isActive): ?>
            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700 flex-shrink-0">Aktif</span>
            <?php elseif ($isFuture): ?>
            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 flex-shrink-0">Akan Datang</span>
            <?php else: ?>
            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 flex-shrink-0">Selesai</span>
            <?php endif; ?>
            <span class="px-2 py-0.5 rounded-full text-xs font-medium <?= $badgeBg ?> <?= $badgeTxt ?> flex-shrink-0"><?= $status ?></span>
          </div>
          <p class="text-xs text-gray-400"><?= $startFmt ?> &ndash; <?= $endFmt ?></p>
        </div>
        <?php if ($canManage): ?>
        <div class="flex items-center gap-1 flex-shrink-0">
          <a href="<?= BASE ?>/budgets/edit?id=<?= $b['id'] ?>" title="Edit"
             class="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
          </a>
          <button type="button" title="Hapus"
                  onclick="confirmDelete('<?= BASE ?>/budgets/delete', <?= $b['id'] ?>, 'Hapus Budget?', 'Budget ini akan dihapus permanen.')"
                  class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
          </button>
        </div>
        <?php endif; ?>
      </div>

      <!-- Progress bar -->
      <div class="mb-4">
        <div class="flex items-center justify-between text-xs mb-1.5">
          <span class="text-gray-400">Progress pengeluaran</span>
          <span class="font-semibold <?= $txt ?>"><?= $pct ?>%</span>
        </div>
        <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
          <div class="<?= $bar ?> h-2.5 rounded-full transition-all duration-500" style="width:<?= $pct ?>%"></div>
        </div>
      </div>

      <!-- Angka -->
      <div class="grid grid-cols-3 divide-x divide-gray-100 bg-gray-50 rounded-xl overflow-hidden">
        <div class="p-3 text-center">
          <p class="text-xs text-gray-400 mb-0.5">Batas</p>
          <p class="text-xs sm:text-sm font-bold text-gray-700 leading-snug">
            Rp <?= number_format((float)$b['amount'],0,',','.') ?>
          </p>
        </div>
        <div class="p-3 text-center">
          <p class="text-xs text-gray-400 mb-0.5">Terpakai</p>
          <p class="text-xs sm:text-sm font-bold <?= $txt ?> leading-snug">
            Rp <?= number_format((float)$b['spent'],0,',','.') ?>
          </p>
        </div>
        <div class="p-3 text-center">
          <p class="text-xs text-gray-400 mb-0.5"><?= $over ? 'Lebih' : 'Sisa' ?></p>
          <p class="text-xs sm:text-sm font-bold <?= $txt ?> leading-snug">
            Rp <?= number_format(abs($sisa),0,',','.') ?>
          </p>
        </div>
      </div>

    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
