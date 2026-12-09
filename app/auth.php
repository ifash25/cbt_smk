<?php
declare(strict_types=1);

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
        ]);
    }
}

function currentUser(): ?array
{
    startAppSession();
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = currentUser();
    if ($user === null) {
        http_response_code(401);
        exit('Akses ditolak: silakan login terlebih dahulu.');
    }

    $role = (string) ($user['role'] ?? '');
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        exit('Akses ditolak: peran pengguna tidak memiliki izin.');
    }

    return $user;
}

function attemptLogin(PDO $pdo, string $username, string $password): bool
{
    startAppSession();

    $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name, role, class_name, major_code, is_active FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => trim($username)]);
    $user = $stmt->fetch();

    if (!is_array($user) || (int) ($user['is_active'] ?? 0) !== 1) {
        return false;
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'         => (int) $user['id'],
        'username'   => (string) $user['username'],
        'full_name'  => (string) $user['full_name'],
        'role'       => (string) $user['role'],
        'class_name' => $user['class_name'],
        'major_code' => $user['major_code'],
    ];

    return true;
}

function logoutUser(): void
{
    startAppSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

function csrfToken(): string
{
    startAppSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    startAppSession();
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function logActivity(PDO $pdo, ?int $userId, string $action, ?string $description = null): void
{
    try {
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (:user_id, :action, :description, :ip_address)');
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Abaikan kegagalan pencatatan log agar alur utama tidak terganggu
    }
}


