<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/login');
    exit;
}
$role        = $_SESSION['role'] ?? 'member';
$currentPage = $currentPage ?? '';

$nav = [['href' => BASE . '/dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'page' => 'dashboard']];

if (hasPermission('transactions.view'))
    $nav[] = ['href' => BASE . '/transactions', 'label' => 'Transaksi', 'icon' => 'arrow-left-right', 'page' => 'transactions'];

if (hasPermission('categories.view'))
    $nav[] = ['href' => BASE . '/categories', 'label' => 'Kategori', 'icon' => 'tag', 'page' => 'categories'];

if (hasPermission('budgets.view'))
    $nav[] = ['href' => BASE . '/budgets', 'label' => 'Budget', 'icon' => 'wallet', 'page' => 'budgets'];

if (hasPermission('reports.view'))
    $nav[] = ['href' => BASE . '/reports', 'label' => 'Laporan', 'icon' => 'chart-bar', 'page' => 'reports'];

if ($role === 'admin') {
    $nav[] = ['href' => BASE . '/admin/users',       'label' => 'Kelola User', 'icon' => 'users',  'page' => 'admin'];
    $nav[] = ['href' => BASE . '/admin/permissions', 'label' => 'Hak Akses',  'icon' => 'shield', 'page' => 'permissions'];
}

function svgIcon(string $name): string {
    $icons = [
        'home'             => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
        'arrow-left-right' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>',
        'tag'              => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>',
        'wallet'           => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
        'chart-bar'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
        'users'            => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
        'shield'           => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>',
        'logout'           => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>',
    ];
    return $icons[$name] ?? '';
}

$initials = strtoupper(substr($_SESSION['name'] ?? '?', 0, 1));
?>

<!-- Mobile top bar -->
<div class="lg:hidden bg-gray-900 text-white flex items-center justify-between px-4 py-3 shadow-md">
  <div class="flex items-center gap-2.5">
    <div class="w-7 h-7 rounded-lg bg-blue-500 flex items-center justify-center">
      <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
      </svg>
    </div>
    <span class="font-bold text-base tracking-tight">CatatKeu</span>
  </div>
  <button onclick="document.getElementById('mobile-menu').classList.toggle('hidden')"
          class="p-1.5 rounded-lg hover:bg-gray-700 transition-colors focus:outline-none">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>
</div>

<!-- Sidebar desktop -->
<aside class="hidden lg:flex flex-col w-64 min-h-screen bg-gray-900 fixed top-0 left-0 z-30">

  <!-- Logo -->
  <div class="px-5 py-5 flex items-center gap-3 border-b border-gray-800">
    <div class="w-9 h-9 rounded-xl bg-blue-500 flex items-center justify-center flex-shrink-0 shadow-lg shadow-blue-500/30">
      <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
      </svg>
    </div>
    <div>
      <h1 class="text-white font-bold text-base leading-tight tracking-tight">CatatKeu</h1>
      <p class="text-gray-500 text-xs">Keuangan Keluarga</p>
    </div>
  </div>

  <!-- User info -->
  <div class="px-4 py-3.5 border-b border-gray-800 flex items-center gap-3">
    <div class="w-9 h-9 rounded-full bg-gray-700 flex items-center justify-center text-white font-bold text-sm flex-shrink-0">
      <?= $initials ?>
    </div>
    <div class="min-w-0">
      <p class="text-white text-sm font-medium truncate"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></p>
      <span class="inline-block text-xs px-2 py-0.5 rounded-full mt-0.5
                   <?= $role === 'admin' ? 'bg-blue-500/20 text-blue-400' : 'bg-gray-700 text-gray-400' ?>">
        <?= $role ?>
      </span>
    </div>
  </div>

  <!-- Nav -->
  <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
    <?php foreach ($nav as $item):
      $active = $currentPage === $item['page'];
    ?>
    <a href="<?= $item['href'] ?>"
       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors group relative
              <?= $active
                ? 'bg-gray-800 text-white'
                : 'text-gray-400 hover:text-white hover:bg-gray-800' ?>">
      <?php if ($active): ?>
      <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 bg-blue-500 rounded-r-full"></span>
      <?php endif; ?>
      <svg class="w-5 h-5 flex-shrink-0 <?= $active ? 'text-blue-400' : 'text-gray-500 group-hover:text-gray-300' ?>"
           fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <?= svgIcon($item['icon']) ?>
      </svg>
      <?= $item['label'] ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <!-- Logout -->
  <div class="px-3 pb-4 border-t border-gray-800 pt-3">
    <button type="button" onclick="confirmLogout()"
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-gray-400 hover:text-red-400 hover:bg-red-500/10 transition-colors group">
      <svg class="w-5 h-5 flex-shrink-0 text-gray-500 group-hover:text-red-400 transition-colors"
           fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <?= svgIcon('logout') ?>
      </svg>
      Keluar
    </button>
  </div>
</aside>

<!-- Mobile menu -->
<div id="mobile-menu" class="hidden lg:hidden bg-gray-900 border-b border-gray-800 shadow-xl">
  <!-- User info mobile -->
  <div class="px-4 py-3 border-b border-gray-800 flex items-center gap-3">
    <div class="w-8 h-8 rounded-full bg-gray-700 flex items-center justify-center text-white font-bold text-sm flex-shrink-0">
      <?= $initials ?>
    </div>
    <div class="min-w-0">
      <p class="text-white text-sm font-medium truncate"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></p>
      <span class="text-xs <?= $role === 'admin' ? 'text-blue-400' : 'text-gray-500' ?>"><?= $role ?></span>
    </div>
  </div>
  <nav class="px-3 py-3 space-y-0.5">
    <?php foreach ($nav as $item):
      $active = $currentPage === $item['page'];
    ?>
    <a href="<?= $item['href'] ?>"
       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors
              <?= $active ? 'bg-gray-800 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-800' ?>">
      <svg class="w-5 h-5 flex-shrink-0 <?= $active ? 'text-blue-400' : 'text-gray-500' ?>"
           fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <?= svgIcon($item['icon']) ?>
      </svg>
      <?= $item['label'] ?>
    </a>
    <?php endforeach; ?>
    <button type="button" onclick="confirmLogout()"
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-gray-400 hover:text-red-400 hover:bg-red-500/10 transition-colors">
      <svg class="w-5 h-5 flex-shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <?= svgIcon('logout') ?>
      </svg>
      Keluar
    </button>
  </nav>
</div>
