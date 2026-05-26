<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('transactions.delete')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/transactions'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE . '/transactions');
    exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$id     = (int)($_POST['id'] ?? 0);

$stmt = $db->prepare('SELECT user_id FROM transactions WHERE id = ?');
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx || ($role !== 'admin' && $tx['user_id'] != $userId)) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Transaksi tidak ditemukan atau akses ditolak.'];
} else {
    $db->prepare('DELETE FROM transactions WHERE id = ?')->execute([$id]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Transaksi berhasil dihapus.'];
}

header('Location: ' . BASE . '/transactions');
exit;
