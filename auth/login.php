<?php
require_once dirname(__DIR__) . '/config/app.php';

if (!empty($_SESSION['user_id'])) {
    redirect(app_url('/dashboard/index.php'));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($identity === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } else {
        // Existing databases may predate the optional display-name or avatar columns.
        $nameColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'name'")->fetch();
        $avatarColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch();
        $displayName = $nameColumn ? 'name' : 'username';
        $avatarSelect = $avatarColumn ? ', avatar' : '';
        $stmt = $pdo->prepare("SELECT id, {$displayName} AS name, username, email, password{$avatarSelect} FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute([':username' => $identity, ':email' => $identity]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_avatar'] = $user['avatar'] ?? null;
            flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            redirect(app_url('/dashboard/index.php'));
        }
        $error = 'Username/email atau password tidak sesuai.';
    }
}
$setupCheck = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$flashMessage = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Arus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(app_url('/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <section class="auth-visual"><a class="brand mb-0" href="<?= e(app_url('/auth/login.php')) ?>"><span class="brand-mark"><i class="bi bi-wallet2"></i></span><span>arus<span class="brand-dot">.</span><small>PERSONAL FINANCE</small></span></a><h1>Keuangan lebih tertata, hidup lebih tenang.</h1><p>Catat setiap pemasukan dan pengeluaran, pahami pola finansial Anda, dan rencanakan masa depan dengan lebih percaya diri.</p></section>
    <section class="auth-form-wrap"><form class="auth-form" method="post">
        <div class="eyebrow">SELAMAT DATANG KEMBALI</div><h2>Masuk ke akun</h2><p class="muted">Kelola keuangan Anda dalam satu tempat.</p>
        <?php if ($flashMessage): ?><div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ((int) $setupCheck === 0): ?><div class="alert alert-info">Belum ada akun. <a href="<?= e(app_url('/setup.php')) ?>">Buat akun pertama di sini</a>.</div><?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="mb-3"><label class="form-label fw-semibold">Username atau email</label><input class="form-control" type="text" name="identity" value="<?= e($_POST['identity'] ?? '') ?>" autocomplete="username" required autofocus></div>
        <div class="mb-4"><label class="form-label fw-semibold">Password</label><div class="password-wrap"><input class="form-control" id="loginPassword" type="password" name="password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle="loginPassword" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div></div>
        <button class="btn btn-primary w-100 py-2" type="submit">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
        <p class="text-center mt-3 mb-0 small text-muted">
            Belum punya akun? <a class="fw-semibold text-decoration-none" href="<?= e(app_url('/auth/register.php')) ?>">Daftar sekarang</a>
        </p>
        <p class="text-muted small mt-4 text-center">Akun pribadi Anda dilindungi dengan enkripsi password.</p>
    </form></section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(app_url('/assets/js/app.js')) ?>"></script>
</body></html>
