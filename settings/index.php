<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$userId = current_user_id();
$hasAvatarColumn = ensure_user_avatar_column($pdo);
$avatarSelect = $hasAvatarColumn ? ', avatar' : '';

$userStmt = $pdo->prepare("SELECT id, name, username, email, password, created_at{$avatarSelect} FROM users WHERE id = :id LIMIT 1");
$userStmt->execute([':id' => $userId]);
$user = $userStmt->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    redirect(app_url('/auth/login.php'));
}

if ($hasAvatarColumn) {
    $_SESSION['user_avatar'] = $user['avatar'] ?? null;
}

$avatarErrors = [];
$profileErrors = [];
$passwordErrors = [];
$formValues = [
    'name' => $user['name'],
    'username' => $user['username'],
    'email' => $user['email'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload_avatar') {
        if (!$hasAvatarColumn) {
            $avatarErrors[] = 'Kolom foto profil pada database belum tersedia.';
        } elseif (!isset($_FILES['avatar'])) {
            $avatarErrors[] = 'Pilih file foto terlebih dahulu.';
        } else {
            $file = $_FILES['avatar'];
            $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
                $avatarErrors[] = 'Ukuran foto terlalu besar. Maksimal 2 MB.';
            } elseif ($errorCode === UPLOAD_ERR_NO_FILE) {
                $avatarErrors[] = 'Pilih file foto terlebih dahulu.';
            } elseif ($errorCode !== UPLOAD_ERR_OK) {
                $avatarErrors[] = 'Gagal mengunggah file foto. Silakan coba lagi.';
            } elseif ((int) $file['size'] > 2 * 1024 * 1024) {
                $avatarErrors[] = 'Ukuran foto maksimal 2 MB.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $avatarErrors[] = 'File unggahan tidak dapat diverifikasi.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                ];
                if (!isset($allowedTypes[$mime]) || @getimagesize($file['tmp_name']) === false) {
                    $avatarErrors[] = 'Format foto harus berupa gambar JPG, PNG, WEBP, atau GIF yang valid.';
                } else {
                    $dir = avatar_storage_dir();
                    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                        $avatarErrors[] = 'Folder penyimpanan foto tidak dapat dibuat.';
                    } else {
                        $newFilename = sprintf('avatar_%d_%s.%s', $userId, bin2hex(random_bytes(8)), $allowedTypes[$mime]);
                        $destination = $dir . '/' . $newFilename;
                        if (!move_uploaded_file($file['tmp_name'], $destination)) {
                            $avatarErrors[] = 'Gagal menyimpan file foto ke server.';
                        } else {
                            try {
                                $stmt = $pdo->prepare('UPDATE users SET avatar = :avatar WHERE id = :id');
                                $stmt->execute([':avatar' => $newFilename, ':id' => $userId]);
                                remove_avatar_file($user['avatar'] ?? null);
                                $_SESSION['user_avatar'] = $newFilename;
                                flash('success', 'Foto profil berhasil diperbarui.');
                                redirect(app_url('/settings/index.php'));
                            } catch (Throwable $exception) {
                                @unlink($destination);
                                throw $exception;
                            }
                        }
                    }
                }
            }
        }
    } elseif ($action === 'delete_avatar') {
        if ($hasAvatarColumn && !empty($user['avatar'])) {
            $stmt = $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = :id');
            $stmt->execute([':id' => $userId]);
            remove_avatar_file($user['avatar']);
            $_SESSION['user_avatar'] = null;
            flash('success', 'Foto profil berhasil dihapus.');
        }
        redirect(app_url('/settings/index.php'));
    } elseif ($action === 'update_profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));

        $formValues = [
            'name' => $name,
            'username' => $username,
            'email' => $email,
        ];

        if ($name === '' || mb_strlen($name) > 120) {
            $profileErrors[] = 'Nama lengkap wajib diisi dan maksimal 120 karakter.';
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
            $profileErrors[] = 'Username harus 3–60 karakter (huruf, angka, titik, garis bawah, atau strip).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $profileErrors[] = 'Format email tidak valid atau terlalu panjang (maksimal 190 karakter).';
        }

        if (!$profileErrors) {
            $dupStmt = $pdo->prepare('SELECT username, email FROM users WHERE (username = :username OR email = :email) AND id <> :id LIMIT 1');
            $dupStmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':id' => $userId,
            ]);
            $existing = $dupStmt->fetch();
            if ($existing) {
                if (strcasecmp($existing['username'], $username) === 0) {
                    $profileErrors[] = 'Username tersebut sudah digunakan oleh akun lain.';
                }
                if (strcasecmp($existing['email'], $email) === 0) {
                    $profileErrors[] = 'Email tersebut sudah digunakan oleh akun lain.';
                }
            }
        }

        if (!$profileErrors) {
            try {
                $updateStmt = $pdo->prepare('UPDATE users SET name = :name, username = :username, email = :email WHERE id = :id');
                $updateStmt->execute([
                    ':name' => $name,
                    ':username' => $username,
                    ':email' => $email,
                    ':id' => $userId,
                ]);
                $_SESSION['user_name'] = $name;
                flash('success', 'Profil berhasil diperbarui.');
                redirect(app_url('/settings/index.php'));
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $profileErrors[] = 'Username atau email tersebut sudah digunakan oleh akun lain.';
                } else {
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'update_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || !password_verify($currentPassword, $user['password'])) {
            $passwordErrors[] = 'Password saat ini tidak sesuai.';
        }
        if (strlen($newPassword) < 8) {
            $passwordErrors[] = 'Password baru minimal harus 8 karakter.';
        }
        if ($newPassword !== $confirmPassword) {
            $passwordErrors[] = 'Konfirmasi password baru tidak cocok.';
        }
        if (!$passwordErrors && password_verify($newPassword, $user['password'])) {
            $passwordErrors[] = 'Password baru tidak boleh sama dengan password saat ini.';
        }

        if (!$passwordErrors) {
            $passStmt = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
            $passStmt->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id' => $userId,
            ]);
            session_regenerate_id(true);
            flash('success', 'Password berhasil diperbarui.');
            redirect(app_url('/settings/index.php'));
        }
    } else {
        $profileErrors[] = 'Permintaan tidak valid.';
    }
}

$hasActiveAvatar = avatar_url($user['avatar'] ?? null) !== null;
$pageTitle = 'Pengaturan Profil';
$activePage = 'settings';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">AKUN &amp; KEAMANAN</div>
        <h1>Pengaturan profil</h1>
        <p>Perbarui foto, informasi akun, dan kata sandi Anda.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <div class="panel">
            <?php if ($avatarErrors): ?>
                <div class="alert alert-danger mb-3">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($avatarErrors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <?= render_avatar($user['avatar'] ?? null, $user['name'], 'avatar', 'width:64px;height:64px;font-size:22px;', 'avatarPreview') ?>
                    <div>
                        <div class="fw-bold fs-6"><?= e($user['name']) ?></div>
                        <div class="text-muted small">@<?= e($user['username']) ?> · <?= e($user['email']) ?></div>
                        <div class="text-muted small mt-1">
                            <i class="bi bi-calendar3 me-1"></i>Bergabung sejak <?= e(date('d M Y', strtotime($user['created_at']))) ?>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="post" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2 m-0">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="upload_avatar">
                        <input class="form-control form-control-sm" style="max-width:230px;" type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" data-avatar-input="avatarPreview" aria-label="Pilih foto profil" required>
                        <button class="btn btn-primary btn-sm" type="submit">
                            <i class="bi bi-upload me-1"></i> Simpan foto
                        </button>
                    </form>
                    <?php if ($hasActiveAvatar): ?>
                        <form method="post" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_avatar">
                            <button class="btn btn-outline-danger btn-sm" type="submit" data-confirm-delete>
                                <i class="bi bi-trash me-1"></i> Hapus foto
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-text mt-2">Format foto yang didukung: JPG, PNG, WEBP, atau GIF (maksimal 2 MB).</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="panel h-100">
            <div class="mb-3">
                <h2 class="panel-title">Informasi profil</h2>
                <div class="panel-subtitle">Ubah nama tampilan, username, dan alamat email akun Anda</div>
            </div>

            <?php if ($profileErrors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($profileErrors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="profileName">Nama lengkap</label>
                    <input class="form-control" id="profileName" type="text" name="name" maxlength="120" value="<?= e($formValues['name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="profileUsername">Username</label>
                    <input class="form-control" id="profileUsername" type="text" name="username" maxlength="60" value="<?= e($formValues['username']) ?>" autocomplete="username" required>
                    <div class="form-text">3–60 karakter (huruf, angka, titik, garis bawah, atau strip).</div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold" for="profileEmail">Email</label>
                    <input class="form-control" id="profileEmail" type="email" name="email" maxlength="190" value="<?= e($formValues['email']) ?>" autocomplete="email" required>
                </div>

                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-check2 me-1"></i> Simpan perubahan
                </button>
            </form>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="panel h-100">
            <div class="mb-3">
                <h2 class="panel-title">Ubah password</h2>
                <div class="panel-subtitle">Gunakan kata sandi yang kuat minimal 8 karakter</div>
            </div>

            <?php if ($passwordErrors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($passwordErrors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_password">

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="currentPassword">Password saat ini</label>
                    <div class="password-wrap">
                        <input class="form-control" id="currentPassword" type="password" name="current_password" autocomplete="current-password" required>
                        <button class="password-toggle" type="button" data-password-toggle="currentPassword" aria-label="Tampilkan password saat ini">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="newPassword">Password baru</label>
                    <div class="password-wrap">
                        <input class="form-control" id="newPassword" type="password" name="new_password" minlength="8" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" data-password-toggle="newPassword" aria-label="Tampilkan password baru">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold" for="confirmPassword">Konfirmasi password baru</label>
                    <div class="password-wrap">
                        <input class="form-control" id="confirmPassword" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" data-password-toggle="confirmPassword" aria-label="Tampilkan konfirmasi password baru">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button class="btn btn-outline-primary" type="submit">
                    <i class="bi bi-shield-lock me-1"></i> Perbarui password
                </button>
            </form>
        </div>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
