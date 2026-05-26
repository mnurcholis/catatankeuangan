<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('budgets.manage')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/budgets'); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $label     = trim($_POST['label']  ?? '');
    $amount    = str_replace(['.', ','], ['', '.'], $_POST['amount'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate   = $_POST['end_date']   ?? '';

    if (!is_numeric($amount) || (float)$amount <= 0) $errors[] = 'Batas pengeluaran harus angka positif.';
    elseif ((float)$amount > 9999999999)             $errors[] = 'Jumlah terlalu besar (maks Rp 9.999.999.999).';
    if (!$startDate)                           $errors[] = 'Tanggal mulai wajib diisi.';
    if (!$endDate)                             $errors[] = 'Tanggal selesai wajib diisi.';
    if ($startDate && $endDate && $endDate < $startDate) $errors[] = 'Tanggal selesai harus setelah tanggal mulai.';

    // Cek overlap: ada budget lain yang rentang tanggalnya bertabrakan
    if (empty($errors)) {
        $chk = $db->prepare("SELECT b.label, b.start_date, b.end_date FROM budgets b
            WHERE b.start_date <= ? AND b.end_date >= ?");
        $chk->execute([$endDate, $startDate]);
        $conflict = $chk->fetch();
        if ($conflict) {
            $conflictLabel = $conflict['label'] ?: 'Budget Pengeluaran';
            $errors[] = "Periode ini bertabrakan dengan budget \"$conflictLabel\" ("
                . date('d M Y', strtotime($conflict['start_date'])) . ' – '
                . date('d M Y', strtotime($conflict['end_date'])) . ').';
        }
    }

    if (empty($errors)) {
        $db->prepare("INSERT INTO budgets (user_id, label, amount, start_date, end_date)
                      VALUES (?, ?, ?, ?, ?)")
           ->execute([$userId, $label ?: null, $amount, $startDate, $endDate]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Budget berhasil dibuat.'];
        header('Location: ' . BASE . '/budgets');
        exit;
    }
}

$pageTitle   = 'Buat Budget';
$currentPage = 'budgets';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6 max-w-lg">
  <div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE ?>/budgets" class="text-gray-400 hover:text-gray-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
      </svg>
    </a>
    <h2 class="text-2xl font-bold text-gray-800">Buat Budget</h2>
  </div>

  <?php if ($errors): ?>
  <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-5 text-sm space-y-1">
    <?php foreach ($errors as $e): ?><p>• <?= htmlspecialchars($e) ?></p><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl shadow-sm p-6">
    <form method="POST">
      <?= csrfField() ?>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">
          Nama / Label
          <span class="text-gray-400 font-normal">(opsional)</span>
        </label>
        <input type="text" name="label"
               value="<?= htmlspecialchars($_POST['label'] ?? '') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
               placeholder="Contoh: Gaji April, Periode Maret">
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Batas Total Pengeluaran (Rp)</label>
        <input type="text" name="amount" required inputmode="numeric"
               value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
               placeholder="Contoh: 5000000">
        <p class="text-xs text-gray-400 mt-1">Semua kategori pengeluaran dalam periode ini akan dijumlahkan.</p>
      </div>

      <div class="grid grid-cols-2 gap-3 mb-6">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
          <input type="date" name="start_date" required
                 value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                 class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai</label>
          <input type="date" name="end_date" required
                 value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>"
                 class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
      </div>

      <div class="flex gap-3">
        <button type="submit"
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
          Simpan Budget
        </button>
        <a href="<?= BASE ?>/budgets"
           class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
          Batal
        </a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
