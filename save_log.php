<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Jika belum login (Mode Tamu), beri respons ramah tanpa menganggapnya error sistem
if (!isset($_SESSION['user_id'])) {
    http_response_code(200);
    echo json_encode([
        'success' => false,
        'guest' => true,
        'message' => 'Mode tamu: riwayat tidak disimpan ke database.'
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
$topology = strtolower(trim($input['topology'] ?? ''));
$statusSummary = trim($input['status_summary'] ?? '');

$allowedTopologies = ['star', 'mesh', 'p2p', 'p2mp'];
if (!in_array($topology, $allowedTopologies, true) || $statusSummary === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data simulasi tidak valid.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO simulation_logs (user_id, topology_name, status_summary)
        VALUES (:user_id, :topology_name, :status_summary)
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':topology_name' => strtoupper($topology),
        ':status_summary' => $statusSummary
    ]);

    echo json_encode(['success' => true, 'message' => 'Riwayat simulasi tersimpan.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan riwayat.']);
}