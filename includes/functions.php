<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid atau telah kedaluwarsa. Muat ulang halaman dan coba lagi.');
    }
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect(app_url('/auth/login.php'));
    }
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $message;
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function transaction_filters(): array
{
    $filters = [];
    $params = [':user_id' => current_user_id()];
    $conditions = ['t.user_id = :user_id'];

    $from = trim((string) ($_GET['from'] ?? ''));
    $to = trim((string) ($_GET['to'] ?? ''));
    $type = (string) ($_GET['type'] ?? '');
    $category = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
    $search = trim((string) ($_GET['q'] ?? ''));

    if ($from !== '' && valid_date($from)) {
        $conditions[] = 't.transaction_date >= :date_from';
        $params[':date_from'] = $from;
        $filters['from'] = $from;
    }
    if ($to !== '' && valid_date($to)) {
        $conditions[] = 't.transaction_date <= :date_to';
        $params[':date_to'] = $to;
        $filters['to'] = $to;
    }
    if (in_array($type, ['income', 'expense'], true)) {
        $conditions[] = 't.type = :type';
        $params[':type'] = $type;
        $filters['type'] = $type;
    }
    if ($category !== false && $category !== null && $category > 0) {
        $conditions[] = 't.category_id = :category_id';
        $params[':category_id'] = $category;
        $filters['category_id'] = $category;
    }
    if ($search !== '') {
        $conditions[] = '(t.description LIKE :search_description OR c.name LIKE :search_category)';
        $params[':search_description'] = '%' . $search . '%';
        $params[':search_category'] = '%' . $search . '%';
        $filters['q'] = $search;
    }

    return [implode(' AND ', $conditions), $params, $filters];
}

function transaction_rows(PDO $pdo, bool $includeLimit = false): array
{
    [$where, $params] = transaction_filters();
    $sql = 'SELECT t.*, c.name AS category_name, pm.name AS payment_method_name
            FROM transactions t
            JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
            JOIN payment_methods pm ON pm.id = t.payment_method_id AND pm.user_id = t.user_id
            WHERE ' . $where . '
            ORDER BY t.transaction_date DESC, t.id DESC';
    if ($includeLimit) {
        $sql .= ' LIMIT 8';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function base_url_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $root = preg_replace('~/(auth|dashboard|transactions|categories|reports|settings)(/.*)?$~', '', $script);
    if ($root === $script) {
        $root = dirname($script);
    }
    $root = str_replace('\\', '/', $root);
    return $root === '/' || $root === '.' ? '' : rtrim($root, '/');
}

function app_url(string $path): string
{
    return base_url_path() . '/' . ltrim($path, '/');
}

function ensure_user_avatar_column(PDO $pdo): bool
{
    static $checked = null;
    if ($checked !== null) {
        return $checked;
    }
    try {
        $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch();
        if (!$column) {
            $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL DEFAULT NULL AFTER password");
        }
        $checked = true;
    } catch (Throwable $exception) {
        $checked = false;
    }
    return $checked;
}

function avatar_storage_dir(): string
{
    return dirname(__DIR__) . '/uploads/avatars';
}

function avatar_url(?string $filename): ?string
{
    if ($filename === null || $filename === '') {
        return null;
    }
    $safeName = basename($filename);
    if ($safeName !== $filename || !preg_match('/^[A-Za-z0-9_.-]+$/', $safeName)) {
        return null;
    }
    $fullPath = avatar_storage_dir() . '/' . $safeName;
    if (!is_file($fullPath)) {
        return null;
    }
    return app_url('/uploads/avatars/' . rawurlencode($safeName));
}

function remove_avatar_file(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }
    $safeName = basename($filename);
    if ($safeName !== $filename || !preg_match('/^[A-Za-z0-9_.-]+$/', $safeName)) {
        return;
    }
    $fullPath = avatar_storage_dir() . '/' . $safeName;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function render_avatar(?string $avatar, string $name, string $class = 'avatar', string $style = '', string $id = ''): string
{
    $url = avatar_url($avatar);
    $trimmed = trim($name);
    $initial = strtoupper($trimmed !== '' ? mb_substr($trimmed, 0, 1, 'UTF-8') : 'U');
    $attrs = 'class="' . e($class) . '"';
    if ($style !== '') {
        $attrs .= ' style="' . e($style) . '"';
    }
    if ($id !== '') {
        $attrs .= ' id="' . e($id) . '"';
    }
    if ($url !== null) {
        return '<span ' . $attrs . '><img src="' . e($url) . '" alt="' . e($name ?: 'Avatar') . '"></span>';
    }
    return '<span ' . $attrs . '>' . e($initial) . '</span>';
}
