<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['id_user'])) {
    redirect('pages/dashboard.php');
}

$nama   = '';
$email  = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';


    if ($nama === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    } elseif (strlen($nama) > 100) {
        $errors[] = 'Nama maksimal 100 karakter.';
    }

    if ($email === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Format email tidak valid.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama dengan password.';
    }


    if (empty($errors)) {
        try {
            $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
            $cek->execute([':email' => $email]);

            if ((int)$cek->fetchColumn() > 0) {
                $errors[] = 'Email sudah terdaftar. Gunakan email lain atau login.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (nama, email, password) VALUES (:nama, :email, :password)'
                );
                $stmt->execute([
                    ':nama'     => $nama,
                    ':email'    => $email,
                    ':password' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                set_flash('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
                redirect('login.php');
            }
        } catch (PDOException $e) {

            if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                $errors[] = 'Email sudah terdaftar. Gunakan email lain atau login.';
            } else {
                error_log('[ExpireAlert] Registrasi gagal: ' . $e->getMessage());
                $pesan = 'Terjadi kesalahan pada server saat menyimpan data.';
                if ($app_debug) {
                    $pesan .= ' Detail: ' . $e->getMessage();
                }
                $errors[] = $pesan;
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
    <title>Daftar Akun | ExpireAlert</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #134e4a 55%, #10b981 130%);
        }

        .auth-card {
            max-width: 480px;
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
    </style>
</head>

<body class="d-flex align-items-center py-4">
    <main class="container d-flex justify-content-center">
        <div class="card auth-card shadow-lg">
            <div class="card-body p-4 p-md-5">

                <div class="text-center mb-4">
                    <div class="brand-icon mb-3"><i class="bi bi-person-plus-fill"></i></div>
                    <h1 class="h4 fw-bold mb-1">Buat Akun Baru</h1>
                    <p class="text-muted mb-0">Daftar untuk mulai memantau stok Anda</p>
                </div>

                <?php foreach ($errors as $err) {
                    tampil_alert('danger', $err);
                } ?>

                <form method="post" action="register.php" autocomplete="off">
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Lengkap</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="nama" name="nama" maxlength="100"
                                value="<?= e($nama) ?>" placeholder="Nama Anda" required autofocus>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" maxlength="100"
                                value="<?= e($email) ?>" placeholder="nama@email.com" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password"
                                minlength="8" placeholder="Minimal 8 karakter" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="konfirmasi" class="form-label">Konfirmasi Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                            <input type="password" class="form-control" id="konfirmasi" name="konfirmasi"
                                minlength="8" placeholder="Ulangi password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Daftar
                    </button>
                </form>

                <p class="text-center mt-3 mb-0">
                    Sudah punya akun? <a href="login.php" class="fw-semibold text-decoration-none">Login di sini</a>
                </p>

            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>