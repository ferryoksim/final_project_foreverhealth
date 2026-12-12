<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Cek apakah pengguna sudah login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Ambil data user yang sedang login dari database.
 */
function current_user(mysqli $conn): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    static $cachedUser = null;
    if ($cachedUser !== null && (int)$cachedUser['id'] === (int)$_SESSION['user_id']) {
        return $cachedUser;
    }

    $userId = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT id, name, email, role, gender, birth_date, height_cm, weight_kg, activity_level, photo, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        $_SESSION = [];
        session_destroy();
        return null;
    }

    $cachedUser = $user;
    return $user;
}

/**
 * Wajibkan login untuk mengakses halaman terproteksi.
 */
function require_login(mysqli $conn): array
{
    $user = current_user($conn);
    if (!$user) {
        flash_set('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Wajibkan role admin untuk halaman pengelolaan artikel.
 */
function require_admin(mysqli $conn): array
{
    $user = require_login($conn);
    if (($user['role'] ?? 'user') !== 'admin') {
        flash_set('error', 'Akses ditolak. Halaman ini khusus untuk Administrator.');
        redirect('dashboard.php');
    }
    return $user;
}
