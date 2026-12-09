<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
if (!valid_date($from)) $from = date('Y-m-01');
if (!valid_date($to)) $to = date('Y-m-d');
$type = in_array($_GET['type'] ?? '', ['income', 'expense'], true) ? (string) $_GET['type'] : '';
$categoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
$group = in_array($_GET['group'] ?? '', ['day', 'week', 'month', 'year'], true) ? (string) $_GET['group'] : 'month';
$conditions = ['t.user_id=:user_id', 't.transaction_date BETWEEN :from_date AND :to_date'];
$params = [':user_id' => current_user_id(), ':from_date' => $from, ':to_date' => $to];
if ($type !== '') { $conditions[] = 't.type=:type'; $params[':type'] = $type; }
if ($categoryId && $categoryId > 0) { $conditions[] = 't.category_id=:category_id'; $params[':category_id'] = $categoryId; }
$where = implode(' AND ', $conditions);
$summaryStmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN t.type='income' THEN t.amount ELSE 0 END),0) AS income_total, COALESCE(SUM(CASE WHEN t.type='expense' THEN t.amount ELSE 0 END),0) AS expense_total, COUNT(*) AS transaction_count FROM transactions t WHERE $where");
$summaryStmt->execute($params); $summary = $summaryStmt->fetch();
$groupExpressions = ['day' => "DATE_FORMAT(t.transaction_date,'%Y-%m-%d')", 'week' => "CONCAT(YEAR(t.transaction_date),'-W',LPAD(WEEK(t.transaction_date,3),2,'0'))", 'month' => "DATE_FORMAT(t.transaction_date,'%Y-%m')", 'year' => 'YEAR(t.transaction_date)'];
$groupExpr = $groupExpressions[$group];
$groupStmt = $pdo->prepare("SELECT $groupExpr AS period, COALESCE(SUM(CASE WHEN t.type='income' THEN t.amount ELSE 0 END),0) AS income_total, COALESCE(SUM(CASE WHEN t.type='expense' THEN t.amount ELSE 0 END),0) AS expense_total FROM transactions t WHERE $where GROUP BY period ORDER BY period DESC");
$groupStmt->execute($params); $groups = $groupStmt->fetchAll();
$transactionStmt = $pdo->prepare("SELECT t.*,c.name AS category_name,pm.name AS payment_method_name FROM transactions t JOIN categories c ON c.id=t.category_id AND c.user_id=t.user_id JOIN payment_methods pm ON pm.id=t.payment_method_id AND pm.user_id=t.user_id WHERE $where ORDER BY t.transaction_date DESC,t.id DESC LIMIT 500");
$transactionStmt->execute($params); $rows = $transactionStmt->fetchAll();
$categoryStmt = $pdo->prepare('SELECT id,name,type FROM categories WHERE user_id=:user_id ORDER BY name');
$categoryStmt->execute([':user_id' => current_user_id()]); $categories = $categoryStmt->fetchAll();
$pdfQuery = ['from' => $from, 'to' => $to];
if ($type !== '') $pdfQuery['type'] = $type;
if ($categoryId) $pdfQuery['category_id'] = $categoryId;
$pageTitle = 'Laporan'; $activePage = 'reports';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">ANALISIS KEUANGAN</div><h1>Laporan</h1><p>Ringkasan harian, mingguan, bulanan, dan tahunan.</p></div><a class="btn btn-outline-primary" href="<?= e(app_url('/transactions/export_pdf.php?' . http_build_query($pdfQuery))) ?>"><i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF</a></div>
<form class="filter-bar row g-2 align-items-end" method="get">
<div class="col-6 col-lg"><label>DARI TANGGAL</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="col-6 col-lg"><label>SAMPAI TANGGAL</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
<div class="col-6 col-lg"><label>KELOMPOK</label><select class="form-select" name="group"><option value="day" <?= $group==='day'?'selected':'' ?>>Harian</option><option value="week" <?= $group==='week'?'selected':'' ?>>Mingguan</option><option value="month" <?= $group==='month'?'selected':'' ?>>Bulanan</option><option value="year" <?= $group==='year'?'selected':'' ?>>Tahunan</option></select></div>
<div class="col-6 col-lg"><label>JENIS</label><select class="form-select" name="type"><option value="">Semua jenis</option><option value="income" <?= $type==='income'?'selected':'' ?>>Pemasukan</option><option value="expense" <?= $type==='expense'?'selected':'' ?>>Pengeluaran</option></select></div>
<div class="col-8 col-lg"><label>KATEGORI</label><select class="form-select" name="category_id"><option value="">Semua kategori</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?> (<?= $category['type']==='income'?'Pemasukan':'Pengeluaran' ?>)</option><?php endforeach; ?></select></div><div class="col-4 col-lg-auto"><button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button></div>
</form>
<div class="row g-3 mb-3"><div class="col-md-4"><div class="report-total"><span>Total pemasukan</span><strong class="text-success"><?= e(rupiah($summary['income_total'])) ?></strong></div></div><div class="col-md-4"><div class="report-total"><span>Total pengeluaran</span><strong class="text-danger"><?= e(rupiah($summary['expense_total'])) ?></strong></div></div><div class="col-md-4"><div class="report-total"><span>Saldo akhir</span><strong><?= e(rupiah($summary['income_total'] - $summary['expense_total'])) ?></strong></div></div></div>
<div class="panel mb-3"><h2 class="panel-title">Ringkasan <?= e(['day'=>'harian','week'=>'mingguan','month'=>'bulanan','year'=>'tahunan'][$group]) ?></h2><div class="panel-subtitle mb-3">Maksimal 500 transaksi ditampilkan pada tabel detail.</div><div class="table-responsive"><table class="table"><thead><tr><th>Periode</th><th class="text-end">Pemasukan</th><th class="text-end">Pengeluaran</th><th class="text-end">Saldo</th></tr></thead><tbody><?php if (!$groups): ?><tr><td colspan="4"><div class="empty-state">Tidak ada data pada periode ini.</div></td></tr><?php else: foreach ($groups as $item): ?><tr><td><strong><?= e($item['period']) ?></strong></td><td class="text-end text-success"><?= e(rupiah($item['income_total'])) ?></td><td class="text-end text-danger"><?= e(rupiah($item['expense_total'])) ?></td><td class="text-end fw-bold"><?= e(rupiah($item['income_total']-$item['expense_total'])) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
<div class="panel"><h2 class="panel-title">Detail transaksi</h2><div class="table-responsive mt-3"><table class="table"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th>Jenis</th><th class="text-end">Jumlah</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="5"><div class="empty-state">Belum ada transaksi.</div></td></tr><?php else: foreach ($rows as $row): ?><tr><td><?= e(date('d M Y',strtotime($row['transaction_date']))) ?></td><td><?= e($row['description']) ?></td><td><?= e($row['category_name']) ?></td><td><span class="type-badge <?= $row['type']==='income'?'type-income':'type-expense' ?>"><?= $row['type']==='income'?'Pemasukan':'Pengeluaran' ?></span></td><td class="text-end fw-bold"><?= e(rupiah($row['amount'])) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
