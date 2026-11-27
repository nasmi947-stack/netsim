<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'guest'   => true,
        'message' => 'Silakan login terlebih dahulu untuk mengelola rancangan topologi.'
    ]);
    exit;
}

require_once 'config/database.php';

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, title, topology_type, down_indices, scenario_note, created_at
            FROM saved_topologies
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC
            LIMIT 10
        ");
        $stmt->execute([':user_id' => $userId]);
        $designs = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'designs' => $designs
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal memuat daftar rancangan.'
        ]);
    }
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        echo json_encode([
            'success' => false,
            'message' => 'Format data tidak valid.'
        ]);
        exit;
    }

    $allowedTopologies = ['star', 'mesh', 'p2p', 'p2mp'];
    $topologyType = strtolower(trim((string)($data['topology_type'] ?? 'star')));
    if (!in_array($topologyType, $allowedTopologies, true)) {
        $topologyType = 'star';
    }

    $title = trim((string)($data['title'] ?? ''));
    if ($title === '') {
        $title = 'Rancangan ' . strtoupper($topologyType);
    }
    $title = mb_substr($title, 0, 100);

    $scenarioNote = trim((string)($data['scenario_note'] ?? ''));
    $scenarioNote = mb_substr($scenarioNote, 0, 255);

    $downIndicesArr = [];
    if (isset($data['down_indices']) && is_array($data['down_indices'])) {
        foreach ($data['down_indices'] as $idx) {
            if (is_numeric($idx)) {
                $num = (int) $idx;
                if ($num >= 0 && $num <= 10 && !in_array($num, $downIndicesArr, true)) {
                    $downIndicesArr[] = $num;
                }
            }
        }
    }
    sort($downIndicesArr);
    $downIndicesCsv = implode(',', $downIndicesArr);

    try {
        $insertStmt = $pdo->prepare("
            INSERT INTO saved_topologies (user_id, title, topology_type, down_indices, scenario_note)
            VALUES (:user_id, :title, :topology_type, :down_indices, :scenario_note)
        ");
        $insertStmt->execute([
            ':user_id'       => $userId,
            ':title'         => $title,
            ':topology_type' => $topologyType,
            ':down_indices'  => $downIndicesCsv,
            ':scenario_note' => $scenarioNote
        ]);

        $newId = (int) $pdo->lastInsertId();
        $fetchStmt = $pdo->prepare("
            SELECT id, title, topology_type, down_indices, scenario_note, created_at
            FROM saved_topologies
            WHERE id = :id AND user_id = :user_id
            LIMIT 1
        ");
        $fetchStmt->execute([
            ':id'      => $newId,
            ':user_id' => $userId
        ]);
        $savedDesign = $fetchStmt->fetch();

        echo json_encode([
            'success' => true,
            'message' => 'Rancangan & catatan skenario tersimpan.',
            'design'  => $savedDesign
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal menyimpan rancangan ke database.'
        ]);
    }
    exit;
}

if ($method === 'DELETE') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    $id = isset($data['id']) ? (int) $data['id'] : 0;

    if ($id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'ID rancangan tidak valid.'
        ]);
        exit;
    }

    try {
        $delStmt = $pdo->prepare("
            DELETE FROM saved_topologies
            WHERE id = :id AND user_id = :user_id
        ");
        $delStmt->execute([
            ':id'      => $id,
            ':user_id' => $userId
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Rancangan dihapus.'
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal menghapus rancangan.'
        ]);
    }
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Metode tidak didukung.'
]);