<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'config/database.php';

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($namaLengkap === '' || $username === '' || $password === '' || $confirmPassword === '') {
        $errorMessage = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $errorMessage = 'Username hanya boleh berisi huruf, angka, atau garis bawah (_), panjang 4–30 karakter.';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
            $checkStmt->execute([':username' => $username]);

            if ($checkStmt->fetch()) {
                $errorMessage = 'Username sudah digunakan. Silakan pilih username lain.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (nama_lengkap, username, password, role)
                    VALUES (:nama_lengkap, :username, :password, 'mahasiswa')
                ");
                $insertStmt->execute([
                    ':nama_lengkap' => $namaLengkap,
                    ':username'     => $username,
                    ':password'     => $hashedPassword
                ]);

                $successMessage = 'Akun berhasil dibuat! Silakan login menggunakan username dan password Anda.';
            }
        } catch (PDOException $e) {
            $errorMessage = 'Terjadi kendala saat menyimpan akun ke database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - NetSim</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a, #1e3a8a);
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .auth-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            padding: 2rem 1.75rem;
            box-shadow: 0 20px 45px rgba(2, 6, 23, 0.35);
            border: 1px solid #e2e8f0;
        }

        .brand-badge {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            margin-bottom: 0.75rem;
        }

        .auth-card h1 {
            font-size: 1.55rem;
            color: #0f172a;
            margin-bottom: 0.3rem;
        }

        .subtitle {
            font-size: 0.88rem;
            color: #64748b;
            margin-bottom: 1.25rem;
            line-height: 1.45;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 0.75rem 0.9rem;
            font-size: 0.85rem;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .alert-success {
            background: #dcfce7;
            color: #14532d;
            border: 1px solid #86efac;
            border-radius: 10px;
            padding: 0.75rem 0.9rem;
            font-size: 0.85rem;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 0.95rem;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.35rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.68rem 0.85rem;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 0.9rem;
            color: #0f172a;
            background: #f8fafc;
        }

        .form-group input:focus {
            outline: none;
            background: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
        }

        .btn-submit {
            width: 100%;
            padding: 0.75rem 1rem;
            border: none;
            border-radius: 9px;
            background: #2563eb;
            color: #ffffff;
            font-size: 0.94rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 0.25rem;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .auth-footer {
            margin-top: 1.3rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
            font-size: 0.85rem;
            color: #64748b;
        }

        .auth-footer a {
            color: #0284c7;
            font-weight: 600;
            text-decoration: none;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <span class="brand-badge">NetSim · Registrasi Pengguna</span>
        <h1>Buat Akun NetSim</h1>
        <p class="subtitle">Atur username dan password Anda sendiri untuk menyimpan riwayat, kuis, dan rancangan topologi.</p>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert-error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
            <div class="alert-success"><?= htmlspecialchars($successMessage) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
                    placeholder="Contoh: Budi Santoso"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="Huruf, angka, atau _ (min. 4 karakter)"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimal 6 karakter"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Ulangi password"
                    required
                >
            </div>

            <button type="submit" class="btn-submit">Daftar Akun</button>
        </form>

        <div class="auth-footer">
            <span>Sudah punya akun?</span>
            <a href="login.php">Masuk di sini &rarr;</a>
        </div>
    </div>
</body>
</html>