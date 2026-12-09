<?php
require_once __DIR__ . '/config/app.php';
if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    http_response_code(403);
    exit('Setup telah ditutup karena akun sudah dibuat. Silakan masuk.');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Nama wajib diisi dan maksimal 120 karakter.';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) $errors[] = 'Username harus 3–60 karakter (huruf, angka, titik, garis bawah, atau strip).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (strlen($password) < 8) $errors[] = 'Password minimal 8 karakter.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO users (name, username, email, password) VALUES (:name, :username, :email, :password)');
            $stmt->execute([':name' => $name, ':username' => $username, ':email' => $email, ':password' => password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();
            $categoryStmt = $pdo->prepare('INSERT INTO categories (user_id, name, type) VALUES (:user_id, :name, :type)');
            foreach (['Gaji' => 'income', 'Penjualan' => 'income', 'Bonus' => 'income', 'Investasi' => 'income', 'Pendapatan lainnya' => 'income', 'Makanan' => 'expense', 'Transportasi' => 'expense', 'Belanja' => 'expense', 'Tagihan' => 'expense', 'Pendidikan' => 'expense', 'Kesehatan' => 'expense', 'Hiburan' => 'expense', 'Pengeluaran lainnya' => 'expense'] as $category => $type) {
                $categoryStmt->execute([':user_id' => $userId, ':name' => $category, ':type' => $type]);
            }
            $methodStmt = $pdo->prepare('INSERT INTO payment_methods (user_id, name) VALUES (:user_id, :name)');
            foreach (['Tunai', 'Transfer bank', 'Kartu debit', 'E-wallet'] as $method) $methodStmt->execute([':user_id' => $userId, ':name' => $method]);
            $pdo->commit();
            flash('success', 'Akun berhasil dibuat. Silakan masuk.');
            redirect(app_url('/auth/login.php'));
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((string) $exception->getCode() === '23000') {
                $errors[] = 'Username atau email tersebut sudah digunakan.';
            } else {
                throw $exception;
            }
        }
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Buat Akun · Arus</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= e(app_url('/assets/css/app.css')) ?>" rel="stylesheet"></head><body>
<div class="auth-page"><section class="auth-visual"><a class="brand mb-0" href="#"><span class="brand-mark"><i class="bi bi-wallet2"></i></span><span>arus<span class="brand-dot">.</span><small>PERSONAL FINANCE</small></span></a><h1>Mulai perjalanan finansial Anda.</h1><p>Akun Anda akan menjadi satu-satunya akun awal. Data transaksi, kategori, dan metode pembayaran terpisah untuk setiap pengguna.</p></section>
<section class="auth-form-wrap"><form class="auth-form" method="post"><div class="eyebrow">PENYIAPAN PERTAMA</div><h2>Buat akun Anda</h2><p class="muted">Form ini hanya tersedia sebelum akun pertama dibuat.</p>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label fw-semibold">Nama lengkap</label><input class="form-control" name="name" maxlength="120" value="<?= e($_POST['name'] ?? '') ?>" required></div>
<div class="mb-3"><label class="form-label fw-semibold">Username</label><input class="form-control" name="username" maxlength="60" value="<?= e($_POST['username'] ?? '') ?>" required></div>
<div class="mb-3"><label class="form-label fw-semibold">Email</label><input class="form-control" type="email" name="email" maxlength="190" value="<?= e($_POST['email'] ?? '') ?>" required></div>
<div class="mb-4"><label class="form-label fw-semibold">Password (minimal 8 karakter)</label><div class="password-wrap"><input class="form-control" id="setupPassword" type="password" name="password" minlength="8" required><button class="password-toggle" type="button" data-password-toggle="setupPassword"><i class="bi bi-eye"></i></button></div></div>
<button class="btn btn-primary w-100 py-2">Buat akun</button><a class="d-block text-center mt-3 small" href="<?= e(app_url('/auth/login.php')) ?>">Kembali ke login</a>
</form></section></div><script src="<?= e(app_url('/assets/js/app.js')) ?>"></script></body></html>
