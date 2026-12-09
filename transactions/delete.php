<?php
require_once dirname(__DIR__) . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
verify_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(400); exit('ID transaksi tidak valid.'); }
$stmt = $pdo->prepare('DELETE FROM transactions WHERE id=:id AND user_id=:user_id');
$stmt->execute([':id' => $id, ':user_id' => current_user_id()]);
flash($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Transaksi berhasil dihapus.' : 'Transaksi tidak ditemukan.');
redirect(app_url('/transactions/index.php'));
