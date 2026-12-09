<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$userId = current_user_id();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $entity = (string) ($_POST['entity'] ?? 'category');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $name = trim((string) ($_POST['name'] ?? ''));
    try {
        if ($entity === 'category' && $action === 'save') {
            $type = (string) ($_POST['type'] ?? '');
            if ($name === '' || mb_strlen($name) > 100 || !in_array($type, ['income', 'expense'], true)) {
                throw new InvalidArgumentException('Nama kategori dan jenis yang valid wajib diisi.');
            }
            if ($id) {
                $currentStmt = $pdo->prepare('SELECT type FROM categories WHERE id=:id AND user_id=:user_id');
                $currentStmt->execute([':id' => $id, ':user_id' => $userId]);
                $currentCategory = $currentStmt->fetch();
                if (!$currentCategory) throw new InvalidArgumentException('Kategori tidak ditemukan.');
                if ($currentCategory['type'] !== $type) {
                    $usedStmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE category_id=:id AND user_id=:user_id');
                    $usedStmt->execute([':id' => $id, ':user_id' => $userId]);
                    if ((int) $usedStmt->fetchColumn() > 0) throw new InvalidArgumentException('Jenis kategori tidak dapat diubah karena sudah digunakan oleh transaksi.');
                }
                $stmt = $pdo->prepare('UPDATE categories SET name=:name, type=:type WHERE id=:id AND user_id=:user_id');
                $stmt->execute([':name' => $name, ':type' => $type, ':id' => $id, ':user_id' => $userId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (user_id,name,type) VALUES (:user_id,:name,:type)');
                $stmt->execute([':user_id' => $userId, ':name' => $name, ':type' => $type]);
            }
            flash('success', 'Kategori berhasil disimpan.');
        } elseif ($entity === 'category' && $action === 'delete' && $id) {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id=:id AND user_id=:user_id');
            $stmt->execute([':id' => $id, ':user_id' => $userId]);
            flash('success', 'Kategori berhasil dihapus.');
        } elseif ($entity === 'method' && $action === 'save') {
            if ($name === '' || mb_strlen($name) > 80) throw new InvalidArgumentException('Nama metode wajib diisi (maksimal 80 karakter).');
            if ($id) {
                $stmt = $pdo->prepare('UPDATE payment_methods SET name=:name WHERE id=:id AND user_id=:user_id');
                $stmt->execute([':name' => $name, ':id' => $id, ':user_id' => $userId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO payment_methods (user_id,name) VALUES (:user_id,:name)');
                $stmt->execute([':user_id' => $userId, ':name' => $name]);
            }
            flash('success', 'Metode pembayaran berhasil disimpan.');
        } elseif ($entity === 'method' && $action === 'delete' && $id) {
            $stmt = $pdo->prepare('DELETE FROM payment_methods WHERE id=:id AND user_id=:user_id');
            $stmt->execute([':id' => $id, ':user_id' => $userId]);
            flash('success', 'Metode pembayaran berhasil dihapus.');
        } else {
            throw new InvalidArgumentException('Permintaan tidak valid.');
        }
    } catch (InvalidArgumentException $exception) {
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ((string) $exception->getCode() === '23000') {
            $errors[] = 'Nama tersebut sudah digunakan atau masih dipakai oleh transaksi.';
        } else {
            throw $exception;
        }
    }
    if (!$errors) redirect(app_url('/categories/index.php'));
}
$stmt = $pdo->prepare('SELECT * FROM categories WHERE user_id=:user_id ORDER BY type,name');
$stmt->execute([':user_id' => $userId]);
$categories = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT * FROM payment_methods WHERE user_id=:user_id ORDER BY name');
$stmt->execute([':user_id' => $userId]);
$methods = $stmt->fetchAll();
$pageTitle = 'Kategori & metode';
$activePage = 'categories';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">PENGELOLAAN DATA</div><h1>Kategori & metode</h1><p>Atur pilihan kategori dan pembayaran untuk transaksi Anda.</p></div></div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<div class="row g-3">
<div class="col-xl-8"><div class="panel"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="panel-title">Kategori transaksi</h2><div class="panel-subtitle">Kategori pemasukan dan pengeluaran milik akun Anda</div></div><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal" data-mode="create"><i class="bi bi-plus-lg me-1"></i> Kategori</button></div>
<div class="table-responsive"><table class="table"><thead><tr><th>Nama kategori</th><th>Jenis</th><th class="text-end">Aksi</th></tr></thead><tbody>
<?php if (!$categories): ?><tr><td colspan="3"><div class="empty-state">Belum ada kategori.</div></td></tr><?php else: foreach ($categories as $category): ?><tr><td><strong><?= e($category['name']) ?></strong></td><td><span class="type-badge <?= $category['type'] === 'income' ? 'type-income' : 'type-expense' ?>"><?= $category['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></span></td><td class="text-end"><button class="btn btn-sm btn-light me-1" data-bs-toggle="modal" data-bs-target="#categoryModal" data-mode="edit" data-id="<?= (int) $category['id'] ?>" data-name="<?= e($category['name']) ?>" data-type="<?= e($category['type']) ?>"><i class="bi bi-pencil"></i></button><form class="d-inline" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="entity" value="category"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $category['id'] ?>"><button class="btn btn-sm btn-light text-danger" data-confirm-delete><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div></div>
<div class="col-xl-4"><div class="panel"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="panel-title">Metode pembayaran</h2><div class="panel-subtitle">Pilihan cara pembayaran</div></div><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#methodModal" data-mode="create"><i class="bi bi-plus-lg"></i></button></div>
<?php if (!$methods): ?><div class="empty-state">Belum ada metode pembayaran.</div><?php else: foreach ($methods as $method): ?><div class="d-flex justify-content-between align-items-center border-bottom py-2"><span><i class="bi bi-credit-card-2-front me-2 text-muted"></i><?= e($method['name']) ?></span><span><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#methodModal" data-mode="edit" data-id="<?= (int) $method['id'] ?>" data-name="<?= e($method['name']) ?>"><i class="bi bi-pencil"></i></button><form class="d-inline" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="entity" value="method"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $method['id'] ?>"><button class="btn btn-sm btn-light text-danger" data-confirm-delete><i class="bi bi-trash"></i></button></form></span></div><?php endforeach; endif; ?>
</div></div></div>
<div class="modal fade" id="categoryModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post"><div class="modal-header"><h5 class="modal-title">Tambah kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="entity" value="category"><input type="hidden" name="action" value="save"><input type="hidden" name="id"><label class="form-label">Nama kategori</label><input class="form-control mb-3" name="name" maxlength="100" required><label class="form-label">Jenis transaksi</label><select class="form-select" name="type" required><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan kategori</button></div></form></div></div>
<div class="modal fade" id="methodModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post"><div class="modal-header"><h5 class="modal-title">Tambah metode pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="entity" value="method"><input type="hidden" name="action" value="save"><input type="hidden" name="id"><label class="form-label">Nama metode</label><input class="form-control" name="name" maxlength="80" required></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form></div></div>
<script>
document.getElementById('categoryModal').addEventListener('show.bs.modal',function(event){var b=event.relatedTarget,form=this.querySelector('form');var edit=b.dataset.mode==='edit';this.querySelector('.modal-title').textContent=edit?'Edit kategori':'Tambah kategori';form.elements.id.value=edit?b.dataset.id:'';form.elements.name.value=edit?b.dataset.name:'';form.elements.type.value=edit?b.dataset.type:'income';});
document.getElementById('methodModal').addEventListener('show.bs.modal',function(event){var b=event.relatedTarget,form=this.querySelector('form'),edit=b.dataset.mode==='edit';this.querySelector('.modal-title').textContent=edit?'Edit metode pembayaran':'Tambah metode pembayaran';form.elements.id.value=edit?b.dataset.id:'';form.elements.name.value=edit?b.dataset.name:'';});
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
