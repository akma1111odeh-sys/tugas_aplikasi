<?php
require_once dirname(__DIR__) . '/config/app.php';

if (!empty($_SESSION['user_id'])) {
    redirect(app_url('/dashboard/index.php'));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Nama lengkap wajib diisi dan maksimal 120 karakter.';
    }

    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
        $errors[] = 'Username harus 3–60 karakter (hanya boleh huruf, angka, titik, garis bawah, atau strip).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Format email tidak valid atau terlalu panjang (maksimal 190 karakter).';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password minimal harus 8 karakter.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok dengan password.';
    }

    if (!$errors) {
        try {
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username OR email = :email');
            $checkStmt->execute([':username' => $username, ':email' => $email]);
            if ((int) $checkStmt->fetchColumn() > 0) {
                $errors[] = 'Username atau email tersebut sudah terdaftar. Silakan gunakan yang lain.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Gagal memeriksa ketersediaan akun di database.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('INSERT INTO users (name, username, email, password) VALUES (:name, :username, :email, :password)');
            $stmt->execute([
                ':name' => $name,
                ':username' => $username,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();

            // Inisialisasi kategori default untuk pengguna baru
            $categoryStmt = $pdo->prepare('INSERT INTO categories (user_id, name, type) VALUES (:user_id, :name, :type)');
            $defaultCategories = [
                'Gaji' => 'income',
                'Penjualan' => 'income',
                'Bonus' => 'income',
                'Investasi' => 'income',
                'Pendapatan lainnya' => 'income',
                'Makanan' => 'expense',
                'Transportasi' => 'expense',
                'Belanja' => 'expense',
                'Tagihan' => 'expense',
                'Pendidikan' => 'expense',
                'Kesehatan' => 'expense',
                'Hiburan' => 'expense',
                'Pengeluaran lainnya' => 'expense',
            ];
            foreach ($defaultCategories as $category => $type) {
                $categoryStmt->execute([
                    ':user_id' => $userId,
                    ':name' => $category,
                    ':type' => $type,
                ]);
            }

            // Inisialisasi metode pembayaran default
            $methodStmt = $pdo->prepare('INSERT INTO payment_methods (user_id, name) VALUES (:user_id, :name)');
            $defaultMethods = ['Tunai', 'Transfer bank', 'Kartu debit', 'E-wallet'];
            foreach ($defaultMethods as $method) {
                $methodStmt->execute([
                    ':user_id' => $userId,
                    ':name' => $method,
                ]);
            }

            $pdo->commit();

            flash('success', 'Pendaftaran akun berhasil! Silakan masuk dengan akun baru Anda.');
            redirect(app_url('/auth/login.php'));
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $exception->getCode() === '23000') {
                $errors[] = 'Username atau email tersebut sudah terdaftar.';
            } else {
                $errors[] = 'Terjadi kesalahan sistem saat memproses pendaftaran. Silakan coba lagi.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun · Arus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(app_url('/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <section class="auth-visual">
        <a class="brand mb-0" href="<?= e(app_url('/auth/login.php')) ?>">
            <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
            <span>arus<span class="brand-dot">.</span><small>PERSONAL FINANCE</small></span>
        </a>
        <h1>Mulai perjalanan finansial yang sehat.</h1>
        <p>Bergabunglah bersama Arus untuk memantau pemasukan, pengeluaran, dan mengontrol keuangan pribadi Anda secara rapi dan mandiri.</p>
    </section>
    <section class="auth-form-wrap">
        <form class="auth-form my-auto py-4" method="post">
            <div class="eyebrow">PENDAFTARAN AKUN</div>
            <h2>Buat akun baru</h2>
            <p class="muted">Isi formulir di bawah ini untuk memulai.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger mb-3">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold" for="regName">Nama lengkap</label>
                <input class="form-control" id="regName" type="text" name="name" maxlength="120" value="<?= e($_POST['name'] ?? '') ?>" placeholder="misal: Budi Santoso" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" for="regUsername">Username</label>
                <input class="form-control" id="regUsername" type="text" name="username" maxlength="60" value="<?= e($_POST['username'] ?? '') ?>" placeholder="huruf, angka, titik, atau strip" autocomplete="username" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" for="regEmail">Email</label>
                <input class="form-control" id="regEmail" type="email" name="email" maxlength="190" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" autocomplete="email" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" for="regPassword">Password (minimal 8 karakter)</label>
                <div class="password-wrap">
                    <input class="form-control" id="regPassword" type="password" name="password" minlength="8" autocomplete="new-password" required>
                    <button class="password-toggle" type="button" data-password-toggle="regPassword" aria-label="Tampilkan password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold" for="regPasswordConfirm">Konfirmasi password</label>
                <div class="password-wrap">
                    <input class="form-control" id="regPasswordConfirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                    <button class="password-toggle" type="button" data-password-toggle="regPasswordConfirm" aria-label="Tampilkan konfirmasi password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button class="btn btn-primary w-100 py-2" type="submit">
                Daftar Akun <i class="bi bi-arrow-right ms-1"></i>
            </button>

            <p class="text-center mt-3 mb-0 small text-muted">
                Sudah punya akun? <a class="fw-semibold text-decoration-none" href="<?= e(app_url('/auth/login.php')) ?>">Masuk di sini</a>
            </p>
        </form>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(app_url('/assets/js/app.js')) ?>"></script>
</body>
</html>

