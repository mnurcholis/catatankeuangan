<?php

function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;
        [$key, $val] = [trim($parts[0]), trim($parts[1])];
        $val = trim($val, '"\'');
        if ($key !== '' && !isset($_ENV[$key])) {
            $_ENV[$key] = $val;
            putenv("$key=$val");
        }
    }
}

loadEnv(__DIR__ . '/../.env');

$appEnv = $_ENV['APP_ENV'] ?? 'production';

// Session hardening — must run before session_start()
ini_set('session.cookie_httponly',  '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_samesite',  'Lax');
ini_set('session.use_strict_mode',  '1');
if ($appEnv !== 'local') {
    ini_set('session.cookie_secure', '1');
}

if ($appEnv === 'local') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
}

defined('BASE') || define('BASE', $_ENV['APP_BASE'] ?? '');

define('DB_HOST',    $_ENV['DB_HOST']    ?? 'localhost');
define('DB_NAME',    $_ENV['DB_NAME']    ?? '');
define('DB_USER',    $_ENV['DB_USER']    ?? 'root');
define('DB_PASS',    $_ENV['DB_PASS']    ?? '');
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4');

define('ALL_PERMISSIONS', [
    'Transaksi' => [
        'transactions.view'   => 'Lihat Transaksi',
        'transactions.create' => 'Buat Transaksi',
        'transactions.edit'   => 'Edit Transaksi',
        'transactions.delete' => 'Hapus Transaksi',
    ],
    'Kategori' => [
        'categories.view' => 'Lihat Kategori',
    ],
    'Budget' => [
        'budgets.view'   => 'Lihat Budget',
        'budgets.manage' => 'Kelola Budget',
    ],
    'Laporan' => [
        'reports.view' => 'Lihat Laporan',
    ],
]);

define('DEFAULT_MEMBER_PERMISSIONS', [
    'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete',
    'categories.view',
    'budgets.view', 'budgets.manage',
    'reports.view',
]);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn     = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $msg = ($_ENV['APP_ENV'] ?? 'production') === 'local'
                ? htmlspecialchars($e->getMessage())
                : 'Tidak dapat terhubung ke database.';
            die('<h3>Database error:</h3><p>' . $msg . '</p>');
        }
    }
    return $pdo;
}

function getUserPermissions(int $userId): array {
    static $cache = [];
    if (!isset($cache[$userId])) {
        $stmt = getDB()->prepare('SELECT permission FROM user_permissions WHERE user_id = ?');
        $stmt->execute([$userId]);
        $cache[$userId] = array_column($stmt->fetchAll(), 'permission');
    }
    return $cache[$userId];
}

function hasPermission(string $permission): bool {
    if (!isset($_SESSION['user_id'])) return false;
    if (($_SESSION['role'] ?? '') === 'admin') return true;
    return in_array($permission, getUserPermissions((int)$_SESSION['user_id']));
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="_csrf" value="' . csrfToken() . '">';
}

function assignDefaultPermissions(int $userId): void {
    $db   = getDB();
    $stmt = $db->prepare('INSERT IGNORE INTO user_permissions (user_id, permission) VALUES (?, ?)');
    foreach (DEFAULT_MEMBER_PERMISSIONS as $perm) {
        $stmt->execute([$userId, $perm]);
    }
}
