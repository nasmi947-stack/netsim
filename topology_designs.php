<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(200);
    echo json_encode([
        'success' => false,
        'guest' => true,
        'message' => 'Mode tamu: silakan login untuk menyimpan atau memuat rancangan topologi.'
    ]);
    exit;
}

require_once 'config/database.php';

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$allowedTopologies = ['star', 'mesh', 'p2p', 'p2mp'];

// Muat daftar rancangan milik user
if ($method === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, title, topology_type, down_indices, created_at
            FROM saved_topologies
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC
            LIMIT 15
        ");
        $stmt->execute([':user_id' => $userId]);
        $designs = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'designs' => $designs
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal memuat daftar rancangan.']);
    }
    exit;
}

// Simpan rancangan baru
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $title = trim((string)($input['title'] ?? ''));
    $topologyType = strtolower(trim((string)($input['topology_type'] ?? '')));
    $rawDownIndices = $input['down_indices'] ?? [];

    if ($title === '') {
        $title = 'Rancangan ' . strtoupper($topologyType);
    }
    if (mb_strlen($title) > 100) {
        $title = mb_substr($title, 0, 100);
    }

    if (!in_array($topologyType, $allowedTopologies, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Jenis topologi tidak valid.']);
        exit;
    }

    $cleanIndices = [];
    if (is_array($rawDownIndices)) {
        foreach ($rawDownIndices as $idx) {
            if (is_int($idx) || (is_string($idx) && ctype_digit($idx))) {
                $num = (int) $idx;
                if ($num >= 0 && $num <= 10 && !in_array($num, $cleanIndices, true)) {
                    $cleanIndices[] = $num;
                }
            }
        }
    }
    sort($cleanIndices);
    $downIndicesStr = implode(',', $cleanIndices);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO saved_topologies (user_id, title, topology_type, down_indices)
            VALUES (:user_id, :title, :topology_type, :down_indices)
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':title' => $title,
            ':topology_type' => $topologyType,
            ':down_indices' => $downIndicesStr
        ]);

        $newId = (int) $pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => 'Rancangan topologi berhasil disimpan.',
            'design' => [
                'id' => $newId,
                'title' => $title,
                'topology_type' => $topologyType,
                'down_indices' => $downIndicesStr,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan rancangan ke database.']);
    }
    exit;
}

// Hapus rancangan milik user
if ($method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $designId = (int)($input['id'] ?? ($_GET['id'] ?? 0));

    if ($designId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID rancangan tidak valid.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            DELETE FROM saved_topologies
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            ':id' => $designId,
            ':user_id' => $userId
        ]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Rancangan berhasil dihapus.']);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Rancangan tidak ditemukan.']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus rancangan.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);