<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) { http_response_code(503); exit('Dompdf belum terpasang. Jalankan composer install di folder aplikasi.'); }
require_once $autoload;
$rows = transaction_rows($pdo);
$income = 0.0; $expense = 0.0;
foreach ($rows as $row) if ($row['type'] === 'income') $income += (float) $row['amount']; else $expense += (float) $row['amount'];
[$unused, $unusedParams, $filters] = transaction_filters();
$period = ($filters['from'] ?? 'Semua tanggal') . ' s.d. ' . ($filters['to'] ?? 'hari ini');
$html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#26324b;font-size:10px}h1{font-size:20px;margin:0 0 5px;color:#17264a}.muted{color:#75809a}table{width:100%;border-collapse:collapse;margin-top:18px}th{background:#17264a;color:#fff;text-align:left}th,td{padding:8px;border:1px solid #e4e8f0}.right{text-align:right}.summary{margin-top:14px;width:100%}.summary td{border:0;padding:4px}.green{color:#12835f}.red{color:#c14e58}</style></head><body>';
$html .= '<h1>Laporan Transaksi</h1><div class="muted">Arus · Dicetak ' . e(date('d/m/Y H:i')) . ' WIB</div><div class="muted">Periode: ' . e($period) . '</div>';
$html .= '<table class="summary"><tr><td>Total pemasukan</td><td class="right green"><b>' . e(rupiah($income)) . '</b></td><td>Total pengeluaran</td><td class="right red"><b>' . e(rupiah($expense)) . '</b></td><td>Saldo</td><td class="right"><b>' . e(rupiah($income - $expense)) . '</b></td></tr></table>';
$html .= '<table><thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th>Metode</th><th class="right">Jumlah</th></tr></thead><tbody>';
foreach ($rows as $row) $html .= '<tr><td>' . e(date('d/m/Y', strtotime($row['transaction_date']))) . '</td><td>' . ($row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran') . '</td><td>' . e($row['category_name']) . '</td><td>' . e($row['description']) . '</td><td>' . e($row['payment_method_name']) . '</td><td class="right">' . e(rupiah($row['amount'])) . '</td></tr>';
if (!$rows) $html .= '<tr><td colspan="6">Tidak ada transaksi pada filter ini.</td></tr>';
$html .= '</tbody></table></body></html>';
$dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('laporan-transaksi-' . date('Ymd') . '.pdf', ['Attachment' => true]);
exit;
