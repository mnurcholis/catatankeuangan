<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE . '/categories');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE . '/categories');
    exit;
}

$db = getDB();
$id = (int)($_POST['id'] ?? 0);

$check = $db->prepare('SELECT COUNT(*) FROM transactions WHERE category_id = ?');
$check->execute([$id]);
if ($check->fetchColumn() > 0) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Kategori tidak bisa dihapus karena masih digunakan dalam transaksi.'];
} else {
    $db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Kategori berhasil dihapus.'];
}

header('Location: ' . BASE . '/categories');
exit;
