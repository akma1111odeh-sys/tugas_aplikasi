<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(404); exit('Transaksi tidak ditemukan.'); }
$stmt = $pdo->prepare('SELECT * FROM transactions WHERE id=:id AND user_id=:user_id');
$stmt->execute([':id' => $id, ':user_id' => current_user_id()]);
$existing = $stmt->fetch();
if (!$existing) { http_response_code(404); exit('Transaksi tidak ditemukan.'); }
$formValues = $_SERVER['REQUEST_METHOD'] === 'POST' ? ['type' => (string) ($_POST['type'] ?? ''), 'category_id' => $_POST['category_id'] ?? '', 'transaction_date' => $_POST['transaction_date'] ?? '', 'amount' => $_POST['amount'] ?? '', 'payment_method_id' => $_POST['payment_method_id'] ?? '', 'description' => trim((string) ($_POST['description'] ?? ''))] : $existing;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
    $methodId = filter_var($_POST['payment_method_id'] ?? null, FILTER_VALIDATE_INT);
    $amountInput = (string) ($_POST['amount'] ?? '');
    $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
    if (!in_array($formValues['type'], ['income', 'expense'], true) || !$categoryId || !$methodId || !valid_date((string) $formValues['transaction_date']) || !preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $amountInput) || $amount === false || $amount <= 0 || $amount > 9999999999999.99 || !is_finite((float) $amount) || $formValues['description'] === '' || mb_strlen($formValues['description']) > 255) {
        $error = 'Periksa kembali seluruh data. Jumlah harus lebih dari nol dan tanggal harus valid.';
    } else {
        $categoryStmt = $pdo->prepare('SELECT id FROM categories WHERE id=:id AND user_id=:user_id AND type=:type');
        $categoryStmt->execute([':id' => $categoryId, ':user_id' => current_user_id(), ':type' => $formValues['type']]);
        $methodStmt = $pdo->prepare('SELECT id FROM payment_methods WHERE id=:id AND user_id=:user_id');
        $methodStmt->execute([':id' => $methodId, ':user_id' => current_user_id()]);
        if (!$categoryStmt->fetch() || !$methodStmt->fetch()) $error = 'Kategori atau metode pembayaran tidak valid.';
        else {
            $update = $pdo->prepare('UPDATE transactions SET category_id=:category_id,payment_method_id=:method_id,transaction_date=:date,type=:type,description=:description,amount=:amount WHERE id=:id AND user_id=:user_id');
            $update->execute([':category_id' => $categoryId, ':method_id' => $methodId, ':date' => $formValues['transaction_date'], ':type' => $formValues['type'], ':description' => $formValues['description'], ':amount' => $amount, ':id' => $id, ':user_id' => current_user_id()]);
            flash('success', 'Transaksi berhasil diperbarui.');
            redirect(app_url('/transactions/index.php'));
        }
    }
}
$pageTitle = 'Edit transaksi'; $activePage = 'transactions';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">PERBARUI CATATAN</div><h1>Edit transaksi</h1><p>Perbarui informasi transaksi yang dipilih.</p></div><a class="btn btn-light" href="<?= e(app_url('/transactions/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i> Kembali</a></div>
<div class="panel"><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $id ?>"><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><?php require __DIR__ . '/form.php'; ?><div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-light" href="<?= e(app_url('/transactions/index.php')) ?>">Batal</a><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan perubahan</button></div></form></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
