<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$old = [
    'name'  => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $old['name'] = $name;
        $old['email'] = $email;

        // Validasi PHP sesuai PRD Bagian 10
        $nameLen = mb_strlen($name);
        if ($nameLen < 3 || $nameLen > 100) {
            $errors[] = 'Nama lengkap harus terdiri dari 3 sampai 100 karakter.';
        }

        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid atau melebihi 150 karakter.';
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password minimal 8 karakter serta mengandung minimal 1 huruf dan 1 angka.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Konfirmasi password tidak cocok dengan password.';
        }

        if (empty($errors)) {
            // Cek keunikan email
            $checkStmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $checkStmt->bind_param('s', $email);
            $checkStmt->execute();
            $exists = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($exists) {
                $errors[] = 'Alamat email tersebut sudah terdaftar. Silakan gunakan email lain atau masuk.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = 'user';
                $activity = 'sedentary';

                $insStmt = $conn->prepare('INSERT INTO users (name, email, password, role, activity_level) VALUES (?, ?, ?, ?, ?)');
                $insStmt->bind_param('sssss', $name, $email, $hashedPassword, $role, $activity);
                $insStmt->execute();
                $newUserId = (int)$conn->insert_id;
                $insStmt->close();

                // Inisialisasi target default di user_goals
                ensure_user_goals($conn, $newUserId);

                flash_set('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.');
                redirect('login.php');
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
    <title>Daftar Akun · <?= e(APP_NAME) ?></title>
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

            <h2>Mulai Perjalanan Hidup Lebih Sehat Hari Ini</h2>
            <p>Catat kebiasaan harian Anda secara terstruktur dan pantau progresnya melalui grafik mingguan yang mudah dipahami.</p>

            <ul class="auth-highlights">
                <li><strong>5 Pelacak Harian:</strong> Tidur, Langkah Kaki, Asupan Kalori, Detak Jantung, dan Latihan Fisik.</li>
                <li><strong>Kalkulator Kalori Personal:</strong> Hitung BMR, TDEE, dan BMI langsung dari profil tubuh Anda.</li>
                <li><strong>Edukasi Terkurasi:</strong> Artikel kesehatan berbasis sumber tepercaya untuk mendukung Target SDGs 3.4.</li>
            </ul>
        </div>

        <p style="font-size:0.8rem; opacity:0.85;">&copy; <?= date('Y') ?> Forever Health · Health &amp; Wellbeing Tracker</p>
    </div>

    <div class="auth-form-panel">
        <div class="auth-card">
            <h1>Buat Akun Baru</h1>
            <p class="auth-sub">Isi data di bawah untuk mulai mencatat kesehatan harian Anda.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" style="flex-direction:column; align-items:flex-start; gap:0.35rem;">
                    <?php foreach ($errors as $err): ?>
                        <div>&bull; <?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" id="registerForm" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="regName">Nama Lengkap</label>
                    <input type="text" id="regName" name="name" class="form-control" value="<?= e($old['name']) ?>" placeholder="Contoh: Rina Putri" required minlength="3" maxlength="100">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="regEmail">Alamat Email</label>
                    <input type="email" id="regEmail" name="email" class="form-control" value="<?= e($old['email']) ?>" placeholder="nama@email.com" required maxlength="150">
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="regPassword">Kata Sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="regPassword" name="password" class="form-control" placeholder="Min. 8 karakter (huruf &amp; angka)" required minlength="8">
                        <button type="button" class="password-toggle" data-toggle-password="regPassword">Lihat</button>
                    </div>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="regConfirmPassword">Konfirmasi Kata Sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="regConfirmPassword" name="confirm_password" class="form-control" placeholder="Ulangi kata sandi" required minlength="8">
                        <button type="button" class="password-toggle" data-toggle-password="regConfirmPassword">Lihat</button>
                    </div>
                    <div class="field-error"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
            </form>

            <p style="margin:1.2rem 0 0; font-size:0.88rem; text-align:center; color:var(--text-muted);">
                Sudah punya akun? <a href="login.php" style="font-weight:600;">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>

<script src="script/main.js"></script>
<script src="script/validation.js"></script>
</body>
</html>
