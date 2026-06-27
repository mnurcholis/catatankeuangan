<?php
require_once __DIR__ . '/../../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit;
}
if (!hasPermission('reports.view')) {
    echo json_encode(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk melihat laporan.']);
    exit;
}

$apiKey = $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?? '';
if (empty($apiKey)) {
    echo json_encode(['error' => 'API Key Gemini belum dikonfigurasi. Silakan tambahkan `GEMINI_API_KEY=your_key` pada file `.env` di direktori utama proyek.']);
    exit;
}

$db = getDB();
$budgetId = (int)($_GET['budget_id'] ?? 0);
if (!$budgetId) {
    echo json_encode(['error' => 'ID Budget tidak valid.']);
    exit;
}

// Ambil data budget
$stmt = $db->prepare("SELECT * FROM budgets WHERE id = ?");
$stmt->execute([$budgetId]);
$budget = $stmt->fetch();

if (!$budget) {
    echo json_encode(['error' => 'Budget tidak ditemukan.']);
    exit;
}

$start = $budget['start_date'];
$end   = $budget['end_date'];
$params = ['start' => $start, 'end' => $end];
$whereStr = 't.date BETWEEN :start AND :end';

// Data Pengeluaran per Kategori
$stmtPie = $db->prepare("SELECT c.name, SUM(t.amount) as total
    FROM transactions t JOIN categories c ON c.id = t.category_id
    WHERE t.type='expense' AND $whereStr GROUP BY c.id, c.name ORDER BY total DESC");
$stmtPie->execute($params);
$pieData = $stmtPie->fetchAll();

// Data Pemasukan per Kategori
$stmtInCat = $db->prepare("SELECT c.name, SUM(t.amount) as total
    FROM transactions t JOIN categories c ON c.id = t.category_id
    WHERE t.type='income' AND $whereStr GROUP BY c.id, c.name ORDER BY total DESC");
$stmtInCat->execute($params);
$incomeData = $stmtInCat->fetchAll();

$totalIncome  = array_sum(array_column($incomeData, 'total'));
$totalExpense = array_sum(array_column($pieData, 'total'));
$diff = $totalIncome - $totalExpense;

// Tren 6 bulan terakhir relatif terhadap akhir budget
$trendMonths = []; $trendIncome = []; $trendExpense = [];
$endMonth = (int)date('m', strtotime($end));
$endYear  = (int)date('Y', strtotime($end));
for ($i = 5; $i >= 0; $i--) {
    $ts = mktime(0,0,0,$endMonth - $i,1,$endYear);
    $m  = (int)date('m', $ts); $y = (int)date('Y', $ts);
    $trendMonths[] = date('M Y', $ts);

    $si = $db->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='income' AND MONTH(t.date)=:m AND YEAR(t.date)=:y");
    $si->execute(['m' => $m, 'y' => $y]); $trendIncome[] = (float)$si->fetchColumn();

    $se = $db->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='expense' AND MONTH(t.date)=:m AND YEAR(t.date)=:y");
    $se->execute(['m' => $m, 'y' => $y]); $trendExpense[] = (float)$se->fetchColumn();
}

// Bikin Prompt untuk Gemini
$prompt = "Kamu adalah Konsultan Keuangan AI (AI Financial Advisor) untuk aplikasi CatatKeu (Catatan Keuangan Keluarga).
Analisis laporan keuangan berikut untuk periode budget ini:
- Nama Budget: " . ($budget['label'] ?: 'Budget') . " (Target Limit Pengeluaran: Rp " . number_format($budget['amount'], 0, ',', '.') . ")
- Rentang Periode: " . date('d M Y', strtotime($start)) . " s/d " . date('d M Y', strtotime($end)) . "
- Total Pemasukan: Rp " . number_format($totalIncome, 0, ',', '.') . "
- Total Pengeluaran: Rp " . number_format($totalExpense, 0, ',', '.') . "
- Selisih (Tabungan Bersih): Rp " . number_format($diff, 0, ',', '.') . "

Rincian Pemasukan per Kategori:
";
foreach ($incomeData as $r) {
    $prompt .= "- " . $r['name'] . ": Rp " . number_format($r['total'], 0, ',', '.') . "\n";
}
$prompt .= "\nRincian Pengeluaran per Kategori:\n";
foreach ($pieData as $r) {
    $prompt .= "- " . $r['name'] . ": Rp " . number_format($r['total'], 0, ',', '.') . "\n";
}

$prompt .= "\nTren 6 Bulan Terakhir (Format Bulan: Pemasukan / Pengeluaran):\n";
for ($i = 0; $i < 6; $i++) {
    $prompt .= "- " . $trendMonths[$i] . ": Rp " . number_format($trendIncome[$i], 0, ',', '.') . " / Rp " . number_format($trendExpense[$i], 0, ',', '.') . "\n";
}

$prompt .= "

Tolong berikan analisis singkat dan kesimpulan dalam bahasa Indonesia dengan struktur JSON sebagai berikut:
{
  \"status\": \"SANGAT SEHAT\" | \"SEHAT\" | \"PERINGATAN\" | \"KRITIS\",
  \"conclusion\": \"Penjelasan/kesimpulan singkat dalam 2-3 kalimat mengenai kondisi keuangan saat ini. Apakah sudah bagus, apa masalah utamanya, dan trennya.\",
  \"recommendations\": [
    \"Rekomendasi taktis ke-1 yang spesifik dan solutif\",
    \"Rekomendasi taktis ke-2 yang spesifik dan solutif\",
    \"Rekomendasi taktis ke-3 yang spesifik dan solutif\"
  ]
}

Ketentuan status:
- SANGAT SEHAT: Pemasukan jauh lebih besar dari pengeluaran (selisih > 30% dari pemasukan) dan pengeluaran masih berada di bawah target limit budget.
- SEHAT: Pemasukan lebih besar dari pengeluaran (selisih 10% s/d 30% dari pemasukan) dan pengeluaran masih aman di bawah limit.
- PERINGATAN: Pengeluaran melebihi pemasukan (defisit) ATAU pengeluaran melampaui limit target budget meskipun selisih bulanan keseluruhan masih positif.
- KRITIS: Defisit parah dan pengeluaran melampaui limit target budget secara signifikan.

PENTING: Hanya balas dengan string JSON valid yang berisi object dengan key 'status', 'conclusion', dan 'recommendations'. Jangan menyertakan block code markdown seperti ```json atau teks lain sebelum dan sesudahnya agar bisa di-decode dengan mudah.";

// Konfigurasi cURL untuk Google Gemini API (gemini-2.5-flash)
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . urlencode($apiKey);

$payload = [
    'contents' => [
        [
            'parts' => [
                ['text' => $prompt]
            ]
        ]
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_TIMEOUT, 20);

$appEnv = $_ENV['APP_ENV'] ?? 'production';
if ($appEnv === 'local') {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false) {
    echo json_encode(['error' => 'Gagal menghubungi Gemini API: ' . $curlError]);
    exit;
}

if ($httpCode !== 200) {
    echo json_encode(['error' => 'Gemini API mengembalikan kode HTTP ' . $httpCode . '. Detail: ' . $response]);
    exit;
}

$data = json_decode($response, true);
$text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

if (empty($text)) {
    echo json_encode(['error' => 'Respons dari Gemini kosong atau tidak sesuai format.']);
    exit;
}

// Bersihkan respons dari formatting markdown code block
$jsonStart = strpos($text, '{');
$jsonEnd = strrpos($text, '}');
if ($jsonStart !== false && $jsonEnd !== false) {
    $text = substr($text, $jsonStart, $jsonEnd - $jsonStart + 1);
}

$decodedResult = json_decode($text, true);
if (!$decodedResult) {
    echo json_encode([
        'error' => 'AI Response parsing error.',
        'raw_text' => $text
    ]);
    exit;
}

echo json_encode($decodedResult);
