<aside class="sidebar" id="appSidebar">
    <a class="brand" href="<?= e(app_url('/dashboard/index.php')) ?>"><span class="brand-mark"><i class="bi bi-wallet2"></i></span><span>arus<span class="brand-dot">.</span><small>PERSONAL FINANCE</small></span></a>
    <div class="nav-label">MENU UTAMA</div>
    <nav class="side-nav">
        <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(app_url('/dashboard/index.php')) ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
        <a class="<?= $activePage === 'transactions' ? 'active' : '' ?>" href="<?= e(app_url('/transactions/index.php')) ?>"><i class="bi bi-arrow-left-right"></i> Transaksi</a>
        <a class="<?= $activePage === 'categories' ? 'active' : '' ?>" href="<?= e(app_url('/categories/index.php')) ?>"><i class="bi bi-tags"></i> Kategori & metode</a>
        <a class="<?= $activePage === 'reports' ? 'active' : '' ?>" href="<?= e(app_url('/reports/index.php')) ?>"><i class="bi bi-bar-chart-line"></i> Laporan</a>
        <a class="<?= $activePage === 'settings' ? 'active' : '' ?>" href="<?= e(app_url('/settings/index.php')) ?>"><i class="bi bi-gear"></i> Pengaturan</a>
    </nav>
    <div class="sidebar-bottom">
        <div class="secure-card"><i class="bi bi-shield-check"></i><strong>Data Anda terlindungi</strong><span>Catatan keuangan pribadi hanya dapat diakses akun Anda.</span></div>
        <div class="small text-white-50 mt-3">Arus Finance · v1.0</div>
    </div>
</aside>
