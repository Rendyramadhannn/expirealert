<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';


if (!empty($_SESSION['id_user'])) {
    redirect('pages/dashboard.php');
}

$email       = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';


    if ($email === '' || $password === '') {
        $pesan_error = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = 'Format email tidak valid.';
    } else {

        try {
            $stmt = $pdo->prepare(
                'SELECT id_user, nama, email, password FROM users WHERE email = :email LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();


            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['id_user'] = (int)$user['id_user'];
                $_SESSION['nama']    = $user['nama'];
                $_SESSION['email']   = $user['email'];

                set_flash('success', 'Login berhasil. Selamat datang, ' . $user['nama'] . '!');
                redirect('pages/dashboard.php');
            } else {

                $pesan_error = 'Email atau password salah.';
            }
        } catch (PDOException $e) {
            error_log('[ExpireAlert] Login gagal: ' . $e->getMessage());
            $pesan_error = 'Terjadi kesalahan pada server saat proses login.';
            if ($app_debug) {
                $pesan_error .= ' Detail: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | ExpireAlert</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #134e4a 55%, #10b981 130%);
        }

        .auth-card {
            max-width: 440px;
            width: 100%;
            border: 0;
            border-radius: 1.25rem;
        }

        .brand-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: #10b981;
            color: #fff;
            font-size: 1.8rem;
            display: grid;
            place-items: center;
            margin: 0 auto;
        }

        .demo-box {
            background: #ecfdf5;
            border: 1px dashed #6ee7b7;
            border-radius: .75rem;
            padding: .9rem 1rem;
        }
    </style>
</head>

<body class="d-flex align-items-center py-4">
    <main class="container d-flex justify-content-center">
        <div class="card auth-card shadow-lg">
            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    <div class="brand-icon mb-3"><i class="bi bi-alarm-fill"></i></div>
                    <h1 class="h4 fw-bold mb-1">ExpireAlert</h1>
                    <p class="text-muted mb-0">Masuk untuk memantau stok kedaluwarsa</p>
                </div>

                <?php
                tampil_flash();
                if ($pesan_error !== '') {
                    tampil_alert('danger', $pesan_error);
                }
                ?>

                <form method="post" action="login.php" autocomplete="on">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email"
                                value="<?= e($email) ?>" placeholder="nama@email.com" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password"
                                placeholder="Masukkan password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </form>

                <p class="text-center mt-3 mb-0">
                    Belum punya akun? <a href="register.php" class="fw-semibold text-decoration-none">Daftar di sini</a>
                </p>
                <div class="demo-box mt-4">
                    <div class="fw-semibold mb-2"><i class="bi bi-info-circle-fill text-success me-1"></i> Akun Demo</div>
                    <div class="small">Email: <code>demo@expirealert.com</code></div>
                    <div class="small">Password: <code>demo1234</code></div>
                    <button type="button" class="btn btn-sm btn-outline-success mt-2" id="btnIsiDemo">
                        <i class="bi bi-magic me-1"></i> Isi otomatis
                    </button>
                </div>

            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('btnIsiDemo').addEventListener('click', function() {
            document.getElementById('email').value = 'demo@expirealert.com';
            document.getElementById('password').value = 'demo1234';
        });
    </script>
</body>

</html>