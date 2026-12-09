<?php
$stmt = $pdo->prepare('SELECT id,name,type FROM categories WHERE user_id=:user_id ORDER BY name');
$stmt->execute([':user_id' => current_user_id()]);
$formCategories = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT id,name FROM payment_methods WHERE user_id=:user_id ORDER BY name');
$stmt->execute([':user_id' => current_user_id()]);
$formMethods = $stmt->fetchAll();
$currentType = $formValues['type'] ?? 'expense';
?>
<div class="row g-3">
    <div class="col-md-6"><label class="form-label fw-semibold">Jenis transaksi</label>
        <div class="custom-select-wrap"><select class="form-select" name="type" data-searchable-select data-transaction-type data-category-target="#categorySelect" required>
            <option value="income" <?= $currentType === 'income' ? 'selected' : '' ?>>Pemasukan</option>
            <option value="expense" <?= $currentType === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
        </select></div>
    </div>
    <div class="col-md-6"><label class="form-label fw-semibold">Kategori</label>
        <div class="custom-select-wrap"><select class="form-select" name="category_id" id="categorySelect" data-searchable-select required>
            <option value="">Pilih kategori</option>
            <?php foreach ($formCategories as $category): ?><option value="<?= (int) $category['id'] ?>" data-type="<?= e($category['type']) ?>" <?= (string) ($formValues['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
        </select></div>
        <?php if (!$formCategories): ?><div class="form-text">Tambahkan kategori terlebih dahulu di <a href="<?= e(app_url('/categories/index.php')) ?>">Kategori & metode</a>.</div><?php endif; ?>
    </div>
    <div class="col-md-6"><label class="form-label fw-semibold">Tanggal</label><input class="form-control" type="date" name="transaction_date" value="<?= e($formValues['transaction_date'] ?? date('Y-m-d')) ?>" required></div>
    <div class="col-md-6"><label class="form-label fw-semibold">Jumlah (Rp)</label><input class="form-control" type="number" name="amount" min="1" step="0.01" value="<?= e($formValues['amount'] ?? '') ?>" placeholder="Contoh: 150000" required></div>
    <div class="col-md-6"><label class="form-label fw-semibold">Metode pembayaran</label><div class="custom-select-wrap"><select class="form-select" name="payment_method_id" data-searchable-select required><option value="">Pilih metode pembayaran</option><?php foreach ($formMethods as $method): ?><option value="<?= (int) $method['id'] ?>" <?= (string) ($formValues['payment_method_id'] ?? '') === (string) $method['id'] ? 'selected' : '' ?>><?= e($method['name']) ?></option><?php endforeach; ?></select></div><?php if (!$formMethods): ?><div class="form-text">Tambahkan metode pembayaran terlebih dahulu.</div><?php endif; ?></div>
    <div class="col-md-6"><label class="form-label fw-semibold">Keterangan</label><input class="form-control" name="description" maxlength="255" value="<?= e($formValues['description'] ?? '') ?>" placeholder="Contoh: Gaji bulanan" required></div>
</div>
