<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
$errors = [];
$preview = $_SESSION['import_preview'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'cancel') {
        unset($_SESSION['import_preview']);
        redirect(app_url('/transactions/import.php'));
    }
    if ($action === 'commit') {
        $candidate = $_SESSION['import_preview'] ?? null;
        if (!$candidate || !hash_equals((string) $candidate['token'], (string) ($_POST['preview_token'] ?? ''))) {
            $errors[] = 'Pratinjau impor tidak ditemukan atau telah kedaluwarsa. Silakan unggah ulang file.';
        } elseif ($candidate['errors']) {
            $errors[] = 'Perbaiki semua baris yang ditandai sebelum mengimpor data.';
        } else {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare('INSERT INTO transactions (user_id,category_id,payment_method_id,transaction_date,type,description,amount) VALUES (:user_id,:category_id,:method_id,:date,:type,:description,:amount)');
                foreach ($candidate['rows'] as $row) {
                    $insert->execute([':user_id' => current_user_id(), ':category_id' => $row['category_id'], ':method_id' => $row['payment_method_id'], ':date' => $row['date'], ':type' => $row['type'], ':description' => $row['description'], ':amount' => $row['amount']]);
                }
                $pdo->commit();
                unset($_SESSION['import_preview']);
                flash('success', count($candidate['rows']) . ' transaksi berhasil diimpor.');
                redirect(app_url('/transactions/index.php'));
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $exception;
            }
        }
    } elseif ($action === 'preview') {
        unset($_SESSION['import_preview']);
        if (!is_file($autoload)) {
            $errors[] = 'Pustaka PhpSpreadsheet belum tersedia. Jalankan composer install terlebih dahulu.';
        } elseif (!isset($_FILES['spreadsheet']) || $_FILES['spreadsheet']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Pilih file Excel yang valid untuk diunggah.';
        } else {
            $file = $_FILES['spreadsheet'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['xlsx', 'xls'], true)) $errors[] = 'Format file harus .xlsx atau .xls.';
            if ((int) $file['size'] > 5 * 1024 * 1024) $errors[] = 'Ukuran file maksimal 5 MB.';
            if (!is_uploaded_file($file['tmp_name'])) $errors[] = 'File unggahan tidak dapat diverifikasi.';
            if (!$errors) {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $allowedMimes = $extension === 'xlsx'
                    ? ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream']
                    : ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/octet-stream'];
                if (!in_array($mime, $allowedMimes, true)) $errors[] = 'Jenis file tidak cocok dengan dokumen Excel.';
            }
            if (!$errors) {
                require_once $autoload;
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
                    $reader->setReadDataOnly(true);
                    $worksheetInfo = $reader->listWorksheetInfo($file['tmp_name']);
                    if (!$worksheetInfo || $worksheetInfo[0]['totalRows'] > 5001 || $worksheetInfo[0]['totalColumns'] > 64) {
                        throw new RuntimeException('Workbook dibatasi hingga 5.000 baris transaksi dan 64 kolom.');
                    }
                    $sheet = $reader->load($file['tmp_name'])->getActiveSheet();
                    $all = $sheet->toArray(null, true, true, false);
                    if (count($all) < 2) throw new RuntimeException('File tidak memiliki baris transaksi.');
                    $headers = array_map(function ($value) { return strtolower(trim((string) $value)); }, $all[0]);
                    $aliases = [
                        'date' => ['tanggal', 'transaction_date', 'date'],
                        'type' => ['jenis', 'type'],
                        'category' => ['kategori', 'category'],
                        'description' => ['keterangan', 'deskripsi', 'description'],
                        'amount' => ['jumlah', 'jumlah uang', 'amount'],
                        'method' => ['metode pembayaran', 'metode', 'payment_method'],
                    ];
                    $columns = [];
                    foreach ($aliases as $key => $names) {
                        foreach ($headers as $index => $header) if (in_array($header, $names, true)) { $columns[$key] = $index; break; }
                    }
                    if (count($columns) !== count($aliases)) throw new RuntimeException('Kolom wajib: Tanggal, Jenis, Kategori, Keterangan, Jumlah, Metode Pembayaran.');
                    if (count($all) > 5001) throw new RuntimeException('File maksimal berisi 5.000 baris transaksi.');

                    $stmt = $pdo->prepare('SELECT id,name,type FROM categories WHERE user_id=:user_id');
                    $stmt->execute([':user_id' => current_user_id()]);
                    $categoryMap = [];
                    foreach ($stmt->fetchAll() as $item) $categoryMap[strtolower($item['name']) . '|' . $item['type']] = $item;
                    $stmt = $pdo->prepare('SELECT id,name FROM payment_methods WHERE user_id=:user_id');
                    $stmt->execute([':user_id' => current_user_id()]);
                    $methodMap = [];
                    foreach ($stmt->fetchAll() as $item) $methodMap[strtolower($item['name'])] = $item;

                    $validRows = []; $rowErrors = [];
                    foreach (array_slice($all, 1, null, true) as $rowIndex => $row) {
                        $excelRow = $rowIndex + 1;
                        $values = [];
                        foreach ($columns as $key => $index) $values[$key] = $row[$index] ?? '';
                        if (implode('', array_map('strval', $values)) === '') continue;
                        $typeValue = strtolower(trim((string) $values['type']));
                        $type = in_array($typeValue, ['pemasukan', 'income'], true) ? 'income' : (in_array($typeValue, ['pengeluaran', 'expense'], true) ? 'expense' : '');
                        $dateValue = $values['date'];
                        if (is_numeric($dateValue) && (float) $dateValue > 10000) $date = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $dateValue)->format('Y-m-d');
                        else {
                            $timestamp = strtotime(str_replace('/', '-', (string) $dateValue));
                            $date = $timestamp ? date('Y-m-d', $timestamp) : '';
                        }
                        $amount = is_numeric($values['amount']) ? (float) $values['amount'] : 0;
                        $description = trim((string) $values['description']);
                        $categoryName = strtolower(trim((string) $values['category']));
                        $methodName = strtolower(trim((string) $values['method']));
                        $category = $type ? ($categoryMap[$categoryName . '|' . $type] ?? null) : null;
                        $method = $methodMap[$methodName] ?? null;
                        $rowError = [];
                        if (!$type) $rowError[] = 'jenis harus Pemasukan/Pengeluaran';
                        if (!$date || !valid_date($date)) $rowError[] = 'tanggal tidak valid';
                        if ($amount <= 0 || $amount > 9999999999999.99 || !is_finite($amount)) $rowError[] = 'jumlah harus lebih dari nol dan tidak melebihi batas database';
                        if ($description === '' || mb_strlen($description) > 255) $rowError[] = 'keterangan wajib diisi (maksimal 255 karakter)';
                        if (!$category) $rowError[] = 'kategori tidak ditemukan atau jenisnya tidak cocok';
                        if (!$method) $rowError[] = 'metode pembayaran tidak ditemukan';
                        if ($rowError) $rowErrors[] = ['row' => $excelRow, 'message' => implode('; ', $rowError)];
                        else $validRows[] = ['date' => $date, 'type' => $type, 'category' => $categoryName, 'category_id' => (int) $category['id'], 'description' => $description, 'amount' => $amount, 'method' => $methodName, 'payment_method_id' => (int) $method['id']];
                    }
                    if (!$validRows && !$rowErrors) throw new RuntimeException('Tidak ada baris transaksi untuk diimpor.');
                    $preview = ['token' => bin2hex(random_bytes(24)), 'rows' => $validRows, 'errors' => $rowErrors];
                    $_SESSION['import_preview'] = $preview;
                } catch (Throwable $exception) {
                    $errors[] = 'File tidak dapat dibaca: ' . $exception->getMessage();
                }
            }
        }
    }
}
$pageTitle = 'Import Excel'; $activePage = 'transactions';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">IMPOR DATA</div><h1>Import transaksi</h1><p>Unggah Excel, tinjau validasi, lalu konfirmasi penyimpanan.</p></div><a class="btn btn-light" href="<?= e(app_url('/transactions/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i> Kembali</a></div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<div class="panel mb-3"><h2 class="panel-title">Format file</h2><p class="panel-subtitle">Kolom baris pertama wajib: Tanggal, Jenis, Kategori, Keterangan, Jumlah, Metode Pembayaran. Kategori dan metode harus sudah tersedia di akun Anda.</p><form class="row g-2 align-items-end mt-2" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="preview"><div class="col-md-8"><label class="form-label fw-semibold">File Excel (.xlsx atau .xls), maksimal 5 MB</label><input class="form-control" type="file" name="spreadsheet" accept=".xlsx,.xls" required></div><div class="col-md-4"><button class="btn btn-primary w-100"><i class="bi bi-eye me-1"></i> Unggah & pratinjau</button></div></form></div>
<?php if ($preview): ?><div class="panel"><div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="panel-title">Pratinjau data</h2><div class="panel-subtitle"><?= count($preview['rows']) ?> baris valid · <?= count($preview['errors']) ?> baris bermasalah</div></div></div>
<?php if ($preview['errors']): ?><div class="alert alert-warning"><strong>Perbaiki file sumber sebelum melanjutkan:</strong><ul class="mb-0 mt-2"><?php foreach ($preview['errors'] as $issue): ?><li>Baris <?= (int) $issue['row'] ?>: <?= e($issue['message']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="table-responsive"><table class="table"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th>Metode</th><th class="text-end">Jumlah</th></tr></thead><tbody><?php foreach (array_slice($preview['rows'],0,100) as $row): ?><tr><td><?= e($row['date']) ?></td><td><?= $row['type']==='income'?'Pemasukan':'Pengeluaran' ?></td><td><?= e($row['category']) ?></td><td><?= e($row['description']) ?></td><td><?= e($row['method']) ?></td><td class="text-end"><?= e(rupiah($row['amount'])) ?></td></tr><?php endforeach; ?></tbody></table><?php if (count($preview['rows']) > 100): ?><div class="small text-muted">Tampilan dibatasi 100 baris pertama; semua baris valid akan diimpor.</div><?php endif; ?></div>
<div class="d-flex justify-content-end gap-2"><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-light">Batalkan</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="commit"><input type="hidden" name="preview_token" value="<?= e($preview['token']) ?>"><button class="btn btn-primary" <?= $preview['errors'] || !$preview['rows'] ? 'disabled' : '' ?>><i class="bi bi-check2 me-1"></i> Impor <?= count($preview['rows']) ?> transaksi</button></form></div></div><?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
