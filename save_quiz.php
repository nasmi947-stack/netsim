<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(200);
    echo json_encode([
        'success' => false,
        'guest' => true,
        'message' => 'Mode tamu: skor ditampilkan langsung, login untuk menyimpan ke database.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

require_once 'config/database.php';

$input = json_decode(file_get_contents('php://input'), true);
$answers = $input['answers'] ?? null;

// Kunci jawaban resmi di sisi server (5 soal)
$answerKey = [
    'q1' => 'a', // Star: satu titik pusat (Access Point)
    'q2' => 'b', // Mesh: banyak jalur antar-node
    'q3' => 'a', // P2P: menghubungkan dua titik langsung
    'q4' => 'c', // P2MP: satu titik pusat ke banyak titik
    'q5' => 'b'  // Node AP down pada Star: perangkat klien kehilangan jalur pusat
];

$totalQuestions = count($answerKey);

if (!is_array($answers) || count($answers) !== $totalQuestions) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Jawaban kuis belum lengkap.']);
    exit;
}

$correctCount = 0;
foreach ($answerKey as $qKey => $expectedOption) {
    $userOption = strtolower(trim((string)($answers[$qKey] ?? '')));
    if ($userOption === $expectedOption) {
        $correctCount++;
    }
}

$score = (int) round(($correctCount / $totalQuestions) * 100);
$passed = $score >= 60 ? 1 : 0;

try {
    $stmt = $pdo->prepare("
        INSERT INTO quiz_results (user_id, score, total_questions, passed)
        VALUES (:user_id, :score, :total_questions, :passed)
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':score' => $score,
        ':total_questions' => $totalQuestions,
        ':passed' => $passed
    ]);

    echo json_encode([
        'success' => true,
        'score' => $score,
        'correct' => $correctCount,
        'total_questions' => $totalQuestions,
        'passed' => (bool) $passed,
        'message' => 'Skor kuis berhasil disimpan ke database.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan skor kuis.']);
}