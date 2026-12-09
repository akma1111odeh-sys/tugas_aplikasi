<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
if (!valid_date($from)) $from = date('Y-m-01');
if (!valid_date($to)) $to = date('Y-m-d');
$params = [':user_id' => current_user_id(), ':from' => $from, ':to' => $to];
$summaryStmt = $pdo->prepare("SELECT
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income_total,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense_total,
    COUNT(*) AS transaction_count
    FROM transactions WHERE user_id = :user_id AND transaction_date BETWEEN :from AND :to");
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();
$chartStmt = $pdo->prepare("SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS month_key,
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income_total,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense_total
    FROM transactions WHERE user_id = :user_id AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month_key ORDER BY month_key");
$chartStmt->execute([':user_id' => current_user_id()]);
$monthly = $chartStmt->fetchAll();
$recentStmt = $pdo->prepare("SELECT t.*, c.name AS category_name FROM transactions t JOIN categories c ON c.id=t.category_id AND c.user_id=t.user_id
    WHERE t.user_id=:user_id AND t.transaction_date BETWEEN :from AND :to ORDER BY t.transaction_date DESC, t.id DESC LIMIT 6");
$recentStmt->execute($params);
$recent = $recentStmt->fetchAll();
$categoryStmt = $pdo->prepare("SELECT c.name, COALESCE(SUM(t.amount),0) AS total FROM categories c
    LEFT JOIN transactions t ON t.category_id=c.id AND t.user_id=c.user_id AND t.type='expense' AND t.transaction_date BETWEEN :from AND :to
    WHERE c.user_id=:user_id AND c.type='expense' GROUP BY c.id ORDER BY total DESC LIMIT 5");
$categoryStmt->execute($params);
$topCategories = $categoryStmt->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">IKHTISAR KEUANGAN</div><h1>Dashboard</h1><p>Pantau kondisi keuangan Anda dalam satu tampilan.</p></div><a class="btn btn-primary" href="<?= e(app_url('/transactions/create.php')) ?>"><i class="bi bi-plus-lg me-1"></i> Tambah transaksi</a></div>
<form class="filter-bar row g-2 align-items-end" method="get"><div class="col-6 col-md-3"><label>DARI TANGGAL</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="col-6 col-md-3"><label>SAMPAI TANGGAL</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><div class="col-12 col-md-3"><button class="btn btn-primary w-100">Terapkan filter</button></div></form>
<div class="row g-3 mb-3">
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span>Total pemasukan</span><span class="stat-icon icon-green"><i class="bi bi-arrow-down-left"></i></span></div><div class="stat-value"><?= e(rupiah($summary['income_total'])) ?></div><div class="stat-note"><?= e(date('d M', strtotime($from))) ?> – <?= e(date('d M Y', strtotime($to))) ?></div></div></div>
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span>Total pengeluaran</span><span class="stat-icon icon-red"><i class="bi bi-arrow-up-right"></i></span></div><div class="stat-value"><?= e(rupiah($summary['expense_total'])) ?></div><div class="stat-note"><?= e(date('d M', strtotime($from))) ?> – <?= e(date('d M Y', strtotime($to))) ?></div></div></div>
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span>Saldo periode</span><span class="stat-icon icon-blue"><i class="bi bi-wallet2"></i></span></div><div class="stat-value"><?= e(rupiah($summary['income_total'] - $summary['expense_total'])) ?></div><div class="stat-note">Pemasukan dikurangi pengeluaran</div></div></div>
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span>Jumlah transaksi</span><span class="stat-icon icon-purple"><i class="bi bi-receipt"></i></span></div><div class="stat-value"><?= e(number_format((int) $summary['transaction_count'])) ?></div><div class="stat-note">Dalam periode yang dipilih</div></div></div>
</div>
<div class="row g-3 mb-3"><div class="col-xl-8"><div class="panel h-100"><div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="panel-title">Arus kas bulanan</h2><div class="panel-subtitle">Pemasukan dan pengeluaran 7 bulan terakhir</div></div><span class="category-badge">6 bulan terakhir</span></div><div class="chart-wrap"><canvas id="cashflowChart"></canvas></div></div></div>
<div class="col-xl-4"><div class="panel h-100"><h2 class="panel-title">Pengeluaran per kategori</h2><div class="panel-subtitle mb-3">Periode terpilih</div>
<?php if (!$topCategories): ?><div class="empty-state"><i class="bi bi-pie-chart"></i>Belum ada data pengeluaran.</div><?php else: foreach ($topCategories as $item): ?><div class="d-flex justify-content-between small mb-2"><span><?= e($item['name']) ?></span><strong><?= e(rupiah($item['total'])) ?></strong></div><div class="progress mb-3"><div class="progress-bar" style="width:<?= $summary['expense_total'] > 0 ? min(100, (float) $item['total'] / (float) $summary['expense_total'] * 100) : 0 ?>%"></div></div><?php endforeach; endif; ?>
</div></div></div>
<div class="panel"><div class="d-flex justify-content-between align-items-center mb-2"><div><h2 class="panel-title">Transaksi terbaru</h2><div class="panel-subtitle">Aktivitas dalam rentang tanggal terpilih</div></div><a class="small text-decoration-none fw-semibold" href="<?= e(app_url('/transactions/index.php')) ?>">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
<div class="table-responsive"><table class="table"><thead><tr><th>Transaksi</th><th>Kategori</th><th>Tanggal</th><th>Jenis</th><th class="text-end">Jumlah</th></tr></thead><tbody>
<?php if (!$recent): ?><tr><td colspan="5"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada transaksi pada periode ini.</div></td></tr><?php else: foreach ($recent as $row): ?><tr><td><strong><?= e($row['description']) ?></strong></td><td><span class="category-badge"><?= e($row['category_name']) ?></span></td><td><?= e(date('d M Y', strtotime($row['transaction_date']))) ?></td><td><span class="type-badge <?= $row['type'] === 'income' ? 'type-income' : 'type-expense' ?>"><?= $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></span></td><td class="text-end fw-bold <?= $row['type'] === 'income' ? 'text-success' : 'text-danger' ?>"><?= $row['type'] === 'income' ? '+' : '−' ?><?= e(rupiah($row['amount'])) ?></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>
<script>
document.addEventListener('DOMContentLoaded',function(){var canvas=document.getElementById('cashflowChart');if(!canvas)return;new Chart(canvas,{type:'bar',data:{labels:<?= json_encode(array_map(function($item){return date('M y', strtotime($item['month_key'].'-01'));},$monthly), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>,datasets:[{label:'Pemasukan',data:<?= json_encode(array_map('floatval',array_column($monthly,'income_total'))) ?>,backgroundColor:'#36b48b',borderRadius:5},{label:'Pengeluaran',data:<?= json_encode(array_map('floatval',array_column($monthly,'expense_total'))) ?>,backgroundColor:'#f08083',borderRadius:5}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:7,font:{family:'DM Sans'}}}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{callback:function(value){return 'Rp '+new Intl.NumberFormat('id-ID',{notation:'compact'}).format(value)}}}}}});});
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
