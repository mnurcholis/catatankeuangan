<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/login'); exit; }
if (!hasPermission('budgets.manage')) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Akses ditolak.'];
    header('Location: ' . BASE . '/budgets'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE . '/budgets');
    exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$id     = (int)($_POST['id'] ?? 0);

$stmt = $db->prepare('SELECT user_id FROM budgets WHERE id = ?');
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b || ($role !== 'admin' && $b['user_id'] != $userId)) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Budget tidak ditemukan.'];
} else {
    $db->prepare('DELETE FROM budgets WHERE id = ?')->execute([$id]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Budget berhasil dihapus.'];
}

header('Location: ' . BASE . '/budgets');
exit;
