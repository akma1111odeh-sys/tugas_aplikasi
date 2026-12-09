<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) { http_response_code(503); exit('PhpSpreadsheet belum terpasang. Jalankan composer install di folder aplikasi.'); }
require_once $autoload;
$rows = transaction_rows($pdo);
$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Transaksi');
$headers = ['Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Jumlah', 'Metode Pembayaran'];
foreach ($headers as $column => $value) {
    $sheet->setCellValueExplicitByColumnAndRow($column + 1, 1, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
}
foreach ($rows as $index => $row) {
    $line = $index + 2;
    $textValues = [
        1 => $row['transaction_date'],
        2 => $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
        3 => $row['category_name'],
        4 => $row['description'],
        6 => $row['payment_method_name'],
    ];
    foreach ($textValues as $column => $value) {
        $sheet->setCellValueExplicitByColumnAndRow($column, $line, (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }
    $sheet->setCellValueByColumnAndRow(5, $line, (float) $row['amount']);
}
$sheet->getStyle('A1:F1')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '17264A']],
]);
$sheet->getStyle('E2:E' . max(2, count($rows) + 1))->getNumberFormat()->setFormatCode('"Rp" #,##0.00');
foreach (range('A', 'F') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
$sheet->freezePane('A2');
$filename = 'transaksi-' . date('Ymd-His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
exit;
