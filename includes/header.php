<?php
$pageTitle = $pageTitle ?? 'Ringkasan';
$activePage = $activePage ?? '';
$flashMessage = get_flash();
$monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$displayDate = date('d') . ' ' . $monthNames[(int) date('n')] . ' ' . date('Y');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Arus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(app_url('/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" id="sidebarToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-muted small"><?= e($displayDate) ?></span>
                <a class="user-chip text-decoration-none text-reset" href="<?= e(app_url('/settings/index.php')) ?>" title="Pengaturan profil"><?= render_avatar($_SESSION['user_avatar'] ?? null, $_SESSION['user_name'] ?? 'U') ?><span class="d-none d-sm-inline"><?= e($_SESSION['user_name'] ?? '') ?></span></a>
                <form method="post" action="<?= e(app_url('/auth/logout.php')) ?>" class="m-0"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-outline-secondary" type="submit" title="Keluar"><i class="bi bi-box-arrow-right"></i></button></form>
            </div>
        </header>
        <section class="page-content">
            <?php if ($flashMessage): ?>
                <div class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flashMessage['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
