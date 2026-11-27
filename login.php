<?php
session_start();

// Jika sudah login, langsung arahkan ke halaman utama NetSim
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'config/database.php';

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errorMessage = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id, username, password, nama_lengkap, role
                FROM users
                WHERE username = :username
                LIMIT 1
            ");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?: $user['username'];
                $_SESSION['role'] = $user['role'] ?: 'user';

                header('Location: index.php');
                exit;
            } else {
                $errorMessage = 'Username atau password tidak sesuai.';
            }
        } catch (PDOException $e) {
            $errorMessage = 'Terjadi kendala saat menghubungkan ke database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - NetSim</title>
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

        .login-card {
            width: 100%;
            max-width: 420px;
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

        .login-card h1 {
            font-size: 1.6rem;
            color: #0f172a;
            margin-bottom: 0.3rem;
        }

        .subtitle {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 1.35rem;
            line-height: 1.45;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 0.75rem 0.9rem;
            font-size: 0.86rem;
            margin-bottom: 1.1rem;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-size: 0.86rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.4rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.7rem 0.85rem;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 0.92rem;
            color: #0f172a;
            background: #f8fafc;
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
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
            margin-top: 0.35rem;
            transition: background-color 0.2s;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .login-footer {
            margin-top: 1.35rem;
            padding-top: 1.1rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
            font-size: 0.85rem;
            color: #64748b;
        }

        .register-link {
            color: #0284c7;
            font-weight: 600;
            text-decoration: none;
        }

        .register-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <span class="brand-badge">NetSim · Autentikasi Pengguna</span>
        <h1>Masuk ke NetSim</h1>
        <p class="subtitle">Masuk dengan username dan password Anda untuk mengakses simulasi jaringan nirkabel.</p>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert-error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="Masukkan username"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" class="btn-submit">Masuk</button>
        </form>

        <div class="login-footer">
            <span>Belum punya akun?</span>
            <a href="register.php" class="register-link">Daftar Akun Baru &rarr;</a>
        </div>
    </div>
</body>
</html>