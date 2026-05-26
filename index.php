<?php
// PHP built-in server: serve real files (images, css, js) directly
if (php_sapi_name() === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) return false;
}

require_once __DIR__ . '/config/db.php';
session_start();

// CSRF verification for all POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = $_POST['_csrf'] ?? '';
    $stored    = $_SESSION['csrf_token'] ?? '';
    if ($stored === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        die('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><script src="https://cdn.tailwindcss.com"></script></head>
        <body class="bg-gray-100 min-h-screen flex items-center justify-center">
        <div class="text-center">
          <h1 class="text-4xl font-bold text-gray-300 mb-3">403</h1>
          <p class="text-gray-500 mb-4">Request tidak valid atau sesi telah berakhir.</p>
          <a href="javascript:history.back()" class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 text-sm">Kembali</a>
        </div></body></html>');
    }
}

$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = substr($uri, strlen(BASE));
$path = '/' . trim($path, '/');
if ($path === '' || $path === '//') $path = '/';

$routes = [
    '/'                    => 'src/dashboard/index.php',
    '/dashboard'           => 'src/dashboard/index.php',
    '/login'               => 'src/auth/login.php',
    '/register'            => 'src/auth/register.php',
    '/logout'              => 'src/auth/logout.php',
    '/transactions'        => 'src/transactions/index.php',
    '/transactions/create' => 'src/transactions/create.php',
    '/transactions/edit'   => 'src/transactions/edit.php',
    '/transactions/delete' => 'src/transactions/delete.php',
    '/categories'          => 'src/categories/index.php',
    '/categories/create'   => 'src/categories/create.php',
    '/categories/edit'     => 'src/categories/edit.php',
    '/categories/delete'   => 'src/categories/delete.php',
    '/budgets'             => 'src/budgets/index.php',
    '/budgets/create'      => 'src/budgets/create.php',
    '/budgets/edit'        => 'src/budgets/edit.php',
    '/budgets/delete'      => 'src/budgets/delete.php',
    '/reports'             => 'src/reports/index.php',
    '/admin/users'         => 'src/admin/users.php',
    '/admin/users/create'  => 'src/admin/user_create.php',
    '/admin/users/edit'    => 'src/admin/user_edit.php',
    '/admin/users/delete'  => 'src/admin/user_delete.php',
    '/admin/permissions'   => 'src/admin/permissions.php',
];

$file = $routes[$path] ?? null;

if ($file && file_exists(__DIR__ . '/' . $file)) {
    require __DIR__ . '/' . $file;
} else {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script></head>
    <body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="text-center">
      <h1 class="text-6xl font-bold text-gray-300 mb-4">404</h1>
      <p class="text-gray-500 mb-6">Halaman tidak ditemukan.</p>
      <a href="' . BASE . '/dashboard" class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700">Kembali ke Dashboard</a>
    </div></body></html>';
}
