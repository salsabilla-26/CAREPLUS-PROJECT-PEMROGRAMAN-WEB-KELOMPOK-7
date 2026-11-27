<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/database.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_to(string $url = 'index.php'): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}

function current_user(PDO $pdo): ?array
{
    $id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) {
        return null;
    }

    $statement = $pdo->prepare("SELECT id, name, email, role, status, detail, photo_path FROM users WHERE id = ?");
    $statement->execute([$id]);
    $user = $statement->fetch();
    if (!$user || $user['status'] !== 'verified') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function require_role(?array $user, array $roles): array
{
    if (!$user || !in_array($user['role'], $roles, true)) {
        throw new DomainException('Aksi ini tidak tersedia untuk akun Anda.');
    }
    return $user;
}

function role_name(string $role): string
{
    return [
        'pasien' => 'Pasien',
        'dokter' => 'Dokter',
        'apoteker' => 'Apoteker',
        'ojek' => 'Mitra Pengantaran',
        'admin' => 'Admin',
    ][$role] ?? 'Pengguna';
}

function rupiah(int|float|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function redirect_dashboard(string $tab): never
{
    redirect_to('index.php?page=dashboard&tab=' . rawurlencode($tab));
}
