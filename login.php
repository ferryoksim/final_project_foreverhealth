<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$flashes = flash_get();
$error = null;
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $oldEmail = $email;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $error = 'Email atau kata sandi tidak valid.';
        } else {
            $stmt = $conn->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Pesan gagal login generik (tidak membocorkan apakah email terdaftar)
            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Email atau kata sandi tidak valid.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_role'] = $user['role'];
                ensure_user_goals($conn, (int)$user['id']);

                flash_set('success', 'Selamat datang kembali, ' . $user['name'] . '!');
                redirect('dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-side-info">
        <div>
            <a href="index.php" class="brand-link" style="color:#ffffff;">
                <img src="img/logo.svg" alt="Logo Forever Health" class="brand-logo">
                <div>
                    <span class="brand-name" style="color:#ffffff;">Forever Health</span>
                    <span class="brand-badge">SDGs 3</span>
                </div>
            </a>

            <h2>Pantau Kesehatan Harian dengan Konsisten</h2>
            <p>Masuk ke dashboard Anda untuk melihat ringkasan tidur, target langkah kaki, kalori masuk, detak jantung, dan latihan fisik 7 hari terakhir.</p>

            <ul class="auth-highlights">
                <li><strong>Akun Demo User:</strong> rina@foreverhealth.local / Password123</li>
                <li><strong>Akun Demo Admin:</strong> admin@foreverhealth.local / Password123</li>
            </ul>
        </div>

        <p style="font-size:0.8rem; opacity:0.85;">&copy; <?= date('Y') ?> Forever Health · SDGs 3 Target 3.4</p>
    </div>

    <div class="auth-form-panel">
        <div class="auth-card">
            <h1>Masuk ke Akun</h1>
            <p class="auth-sub">Silakan masukkan email dan kata sandi Anda.</p>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($error !== null): ?>
                <div class="alert alert-error">
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="loginEmail">Alamat Email</label>
                    <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($oldEmail) ?>" placeholder="nama@email.com" required maxlength="150">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="loginPassword">Kata Sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Masukkan kata sandi" required minlength="8">
                        <button type="button" class="password-toggle" data-toggle-password="loginPassword">Lihat</button>
                    </div>
                    <div class="field-error"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p style="margin:1.2rem 0 0; font-size:0.88rem; text-align:center; color:var(--text-muted);">
                Belum punya akun? <a href="register.php" style="font-weight:600;">Daftar sekarang</a>
            </p>
            <p style="margin:0.5rem 0 0; font-size:0.82rem; text-align:center;">
                <a href="index.php">&larr; Kembali ke Beranda</a>
            </p>
        </div>
    </div>
</div>

<script src="script/main.js"></script>
<script src="script/validation.js"></script>
</body>
</html>
