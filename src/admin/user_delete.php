<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/dashboard');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE . '/admin/users');
    exit;
}

$db = getDB();
$id = (int)($_POST['id'] ?? 0);

// Tidak bisa hapus diri sendiri
if ($id === $_SESSION['user_id']) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Tidak dapat menghapus akun sendiri.'];
    header('Location: ' . BASE . '/admin/users');
    exit;
}

$stmt = $db->prepare('SELECT name FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'User tidak ditemukan.'];
} else {
    $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => "User \"{$user['name']}\" berhasil dihapus."];
}

header('Location: ' . BASE . '/admin/users');
exit;
