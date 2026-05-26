<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('transactions.create')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/dashboard'); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$errors = [];
$cats   = $db->query("SELECT id, name, type FROM categories ORDER BY type, name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type       = $_POST['type']        ?? '';
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $amount     = str_replace(['.', ','], ['', '.'], $_POST['amount'] ?? '');
    $note       = trim($_POST['note']   ?? '');
    $date       = $_POST['date']        ?? '';

    if (!in_array($type, ['income','expense']))              $errors[] = 'Tipe tidak valid.';
    if ($categoryId <= 0)                                    $errors[] = 'Pilih kategori.';
    if (!is_numeric($amount) || (float)$amount <= 0)        $errors[] = 'Jumlah harus angka positif.';
    elseif ((float)$amount > 9999999999)                    $errors[] = 'Jumlah terlalu besar (maks Rp 9.999.999.999).';
    if (!$date || !strtotime($date))              $errors[] = 'Tanggal tidak valid.';

    if (empty($errors)) {
        $db->prepare("INSERT INTO transactions (user_id, category_id, type, amount, note, date) VALUES (?,?,?,?,?,?)")
           ->execute([$userId, $categoryId, $type, $amount, $note ?: null, $date]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Transaksi berhasil ditambahkan.'];
        header('Location: ' . BASE . '/transactions'); exit;
    }
}

$selectedType = $_POST['type'] ?? 'income';
$selectedCat  = (int)($_POST['category_id'] ?? 0);

$pageTitle   = 'Tambah Transaksi';
$currentPage = 'transactions';
include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/sidebar.php';
?>

<div class="lg:ml-64 p-4 sm:p-6 max-w-2xl">
  <div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE ?>/transactions" class="text-gray-400 hover:text-gray-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
      </svg>
    </a>
    <h2 class="text-2xl font-bold text-gray-800">Tambah Transaksi</h2>
  </div>

  <?php if ($errors): ?>
  <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-5 text-sm space-y-1">
    <?php foreach ($errors as $e): ?><p>• <?= htmlspecialchars($e) ?></p><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="bg-white rounded-xl shadow-sm p-6">
    <form method="POST" id="txForm">
      <?= csrfField() ?>
      <!-- Tipe -->
      <div class="mb-5">
        <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Transaksi</label>
        <div class="flex gap-3">
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="type" value="income" id="typeIncome" class="sr-only peer"
                   <?= $selectedType === 'income' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-green-500 peer-checked:bg-green-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-green-600">Pemasukan</p>
            </div>
          </label>
          <label class="flex-1 cursor-pointer">
            <input type="radio" name="type" value="expense" id="typeExpense" class="sr-only peer"
                   <?= $selectedType === 'expense' ? 'checked' : '' ?>>
            <div class="border-2 border-gray-200 peer-checked:border-red-500 peer-checked:bg-red-50 rounded-lg p-3 text-center transition-colors">
              <p class="font-semibold text-red-600">Pengeluaran</p>
            </div>
          </label>
        </div>
      </div>

      <!-- Kategori — semua opsi di-render, JS yang filter -->
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
        <select name="category_id" id="categorySelect" required
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500">
          <option value="">— Pilih Kategori —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?= $c['id'] ?>" data-type="<?= $c['type'] ?>"
                  <?= $c['id'] === $selectedCat ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Jumlah -->
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah (Rp)</label>
        <input type="text" name="amount" required inputmode="numeric"
               value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
               placeholder="Contoh: 500000">
      </div>

      <!-- Tanggal -->
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
        <input type="date" name="date" required
               value="<?= htmlspecialchars($_POST['date'] ?? date('Y-m-d')) ?>"
               class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500">
      </div>

      <!-- Catatan -->
      <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
        <textarea name="note" rows="3"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500"
                  placeholder="Keterangan tambahan..."><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
      </div>

      <div class="flex gap-3">
        <button type="submit"
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
          Simpan Transaksi
        </button>
        <a href="<?= BASE ?>/transactions"
           class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
          Batal
        </a>
      </div>
    </form>
  </div>
</div>

<script>
const categorySelect = document.getElementById('categorySelect');

function filterCategories(type) {
  const current = categorySelect.value;
  let firstMatch = '';

  Array.from(categorySelect.options).forEach(opt => {
    if (!opt.value) return; // keep placeholder
    const match = opt.dataset.type === type;
    opt.hidden   = !match;
    opt.disabled = !match;
    if (match && !firstMatch) firstMatch = opt.value;
  });

  // Reset jika pilihan sekarang tidak cocok
  const sel = categorySelect.options[categorySelect.selectedIndex];
  if (sel && sel.value && sel.dataset.type !== type) {
    categorySelect.value = '';
  }
}

document.querySelectorAll('input[name="type"]').forEach(radio => {
  radio.addEventListener('change', () => filterCategories(radio.value));
});

// Jalankan filter saat halaman load
const checked = document.querySelector('input[name="type"]:checked');
if (checked) filterCategories(checked.value);
</script>

<?php include __DIR__ . '/../../partials/footer.php'; ?>
