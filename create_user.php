<?php
require_once 'config/database.php';

$namaLengkap = 'Mahasiswa Uji Coba';
$username = 'mahasiswa1';
$passwordPlain = 'netsim123';
$role = 'mahasiswa';

$passwordHash = password_hash($passwordPlain, PASSWORD_DEFAULT);

try {
    $sql = "INSERT INTO users (nama_lengkap, username, password, role)
            VALUES (:nama_lengkap, :username, :password, :role)
            ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nama_lengkap' => $namaLengkap,
        ':username' => $username,
        ':password' => $passwordHash,
        ':role' => $role
    ]);

    echo "Akun uji coba siap digunakan.<br>";
    echo "<strong>Username:</strong> {$username}<br>";
    echo "<strong>Password:</strong> {$passwordPlain}";
} catch (PDOException $e) {
    echo "Gagal membuat akun: " . $e->getMessage();
}