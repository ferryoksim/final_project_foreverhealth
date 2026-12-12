<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$goals = ensure_user_goals($conn, $userId);
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid.');
        redirect('profile.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $gender = trim((string)($_POST['gender'] ?? ''));
        $birthDate = trim((string)($_POST['birth_date'] ?? ''));
        $heightRaw = trim((string)($_POST['height_cm'] ?? ''));
        $weightRaw = trim((string)($_POST['weight_kg'] ?? ''));
        $activity = trim((string)($_POST['activity_level'] ?? 'sedentary'));

        $sleepTargetRaw = trim((string)($_POST['sleep_target_hours'] ?? '8.0'));
        $stepTarget = filter_input(INPUT_POST, 'step_target', FILTER_VALIDATE_INT);
        $calTargetRaw = trim((string)($_POST['calorie_target'] ?? ''));

        $errors = [];

        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors[] = 'Nama harus terdiri dari 3 sampai 100 karakter.';
        }

        $genderVal = null;
        if ($gender !== '') {
            if (!in_array($gender, ['male', 'female'], true)) {
                $errors[] = 'Gender tidak valid.';
            } else {
                $genderVal = $gender;
            }
        }

        $birthDateVal = null;
        if ($birthDate !== '') {
            $age = calculate_age($birthDate);
            if ($age === null || $age < 10 || $age > 100) {
                $errors[] = 'Tanggal lahir tidak valid (usia harus antara 10 sampai 100 tahun).';
            } else {
                $birthDateVal = $birthDate;
            }
        }

        $heightVal = null;
        if ($heightRaw !== '') {
            $h = filter_var($heightRaw, FILTER_VALIDATE_FLOAT);
            if ($h === false || $h < 50 || $h > 250) {
                $errors[] = 'Tinggi badan harus antara 50 sampai 250 cm.';
            } else {
                $heightVal = round((float)$h, 1);
            }
        }

        $weightVal = null;
        if ($weightRaw !== '') {
            $w = filter_var($weightRaw, FILTER_VALIDATE_FLOAT);
            if ($w === false || $w < 20 || $w > 300) {
                $errors[] = 'Berat badan harus antara 20 sampai 300 kg.';
            } else {
                $weightVal = round((float)$w, 1);
            }
        }

        if (!in_array($activity, ['sedentary', 'light', 'moderate', 'active', 'very_active'], true)) {
            $errors[] = 'Level aktivitas tidak valid.';
        }

        $sleepTarget = filter_var($sleepTargetRaw, FILTER_VALIDATE_FLOAT);
        if ($sleepTarget === false || $sleepTarget < 4.0 || $sleepTarget > 14.0) {
            $errors[] = 'Target tidur harus antara 4,0 sampai 14,0 jam.';
        } else {
            $sleepTarget = round((float)$sleepTarget, 1);
        }

        if ($stepTarget === false || $stepTarget === null || $stepTarget < 100 || $stepTarget > 100000) {
            $errors[] = 'Target langkah harus antara 100 sampai 100.000.';
        }

        $calTargetVal = null;
        if ($calTargetRaw !== '') {
            $ct = filter_var($calTargetRaw, FILTER_VALIDATE_INT);
            if ($ct === false || $ct < 1200 || $ct > 10000) {
                $errors[] = 'Target kalori harus antara 1.200 sampai 10.000 kkal.';
            } else {
                $calTargetVal = (int)$ct;
            }
        }

        // Upload foto profil jika ada
        $uploadedPhoto = null;
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = handle_image_upload($_FILES['photo'], UPLOAD_PROFILES_DIR);
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } else {
                $uploadedPhoto = $up['filename'];
            }
        }

        if (!empty($errors)) {
            if ($uploadedPhoto !== null) {
                @unlink(UPLOAD_PROFILES_DIR . '/' . $uploadedPhoto);
            }
            flash_set('error', implode(' ', $errors));
            redirect('profile.php');
        }

        $finalPhoto = $currentUser['photo'];
        if ($uploadedPhoto !== null) {
            $finalPhoto = $uploadedPhoto;
            if (!empty($currentUser['photo'])) {
                $oldPhoto = UPLOAD_PROFILES_DIR . '/' . $currentUser['photo'];
                if (is_file($oldPhoto)) {
                    @unlink($oldPhoto);
                }
            }
        }

        $stmt = $conn->prepare('UPDATE users SET name = ?, gender = ?, birth_date = ?, height_cm = ?, weight_kg = ?, activity_level = ?, photo = ? WHERE id = ?');
        $stmt->bind_param('sssddssi', $name, $genderVal, $birthDateVal, $heightVal, $weightVal, $activity, $finalPhoto, $userId);
        $stmt->execute();
        $stmt->close();

        $gStmt = $conn->prepare('UPDATE user_goals SET sleep_target_hours = ?, step_target = ?, calorie_target = ? WHERE user_id = ?');
        $gStmt->bind_param('diii', $sleepTarget, $stepTarget, $calTargetVal, $userId);
        $gStmt->execute();
        $gStmt->close();

        flash_set('success', 'Profil dan target kesehatan berhasil diperbarui.');
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $oldPassword = (string)($_POST['old_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $pwRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pwRow || !password_verify($oldPassword, $pwRow['password'])) {
            flash_set('error', 'Kata sandi lama tidak sesuai.');
            redirect('profile.php');
        }

        if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            flash_set('error', 'Kata sandi baru minimal 8 karakter dan mengandung minimal 1 huruf serta 1 angka.');
            redirect('profile.php');
        }

        if ($newPassword !== $confirmPassword) {
            flash_set('error', 'Konfirmasi kata sandi baru tidak cocok.');
            redirect('profile.php');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $upd->bind_param('si', $newHash, $userId);
        $upd->execute();
        $upd->close();

        flash_set('success', 'Kata sandi berhasil diperbarui.');
        redirect('profile.php');
    }
}

$pageTitle = 'Profil & Target Kesehatan';
require __DIR__ . '/includes/header.php';
?>

<section class="grid-2">
    <!-- Form Profil & Target -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Data Diri &amp; Target Harian</h2>
                <p class="card-subtitle">Email akun: <strong><?= e($currentUser['email']) ?></strong></p>
            </div>
        </div>

        <form method="POST" action="profile.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div style="display:flex; align-items:center; gap:1rem; margin-bottom:1.1rem;">
                <?php if (!empty($currentUser['photo']) && file_exists(UPLOAD_PROFILES_DIR . '/' . $currentUser['photo'])): ?>
                    <img src="uploads/profiles/<?= e($currentUser['photo']) ?>" alt="Foto Profil" style="width:64px; height:64px; border-radius:50%; object-fit:cover; border:2px solid var(--primary);">
                <?php else: ?>
                    <span class="user-avatar-fallback" style="width:64px; height:64px; font-size:1.5rem;"><?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?></span>
                <?php endif; ?>
                <div class="form-group" style="margin-bottom:0; flex:1;">
                    <label for="profPhoto">Foto Profil (JPG/PNG/WEBP, Maks. 2 MB)</label>
                    <input type="file" id="profPhoto" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="profName">Nama Lengkap</label>
                    <input type="text" id="profName" name="name" class="form-control" minlength="3" maxlength="100" value="<?= e($currentUser['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="profGender">Jenis Kelamin</label>
                    <select id="profGender" name="gender" class="form-control">
                        <option value="">-- Pilih Gender --</option>
                        <option value="male" <?= ($currentUser['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="female" <?= ($currentUser['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="profBirth">Tanggal Lahir</label>
                    <input type="date" id="profBirth" name="birth_date" class="form-control" max="<?= e($today) ?>" value="<?= e($currentUser['birth_date'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="profActivity">Level Aktivitas</label>
                    <select id="profActivity" name="activity_level" class="form-control">
                        <?php foreach (['sedentary', 'light', 'moderate', 'active', 'very_active'] as $lvl): ?>
                            <option value="<?= e($lvl) ?>" <?= ($currentUser['activity_level'] ?? 'sedentary') === $lvl ? 'selected' : '' ?>><?= e(label_activity_level($lvl)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="profHeight">Tinggi Badan (cm)</label>
                    <input type="number" id="profHeight" name="height_cm" class="form-control" step="0.1" min="50" max="250" value="<?= e((string)($currentUser['height_cm'] ?? '')) ?>" placeholder="165">
                </div>

                <div class="form-group">
                    <label for="profWeight">Berat Badan (kg)</label>
                    <input type="number" id="profWeight" name="weight_kg" class="form-control" step="0.1" min="20" max="300" value="<?= e((string)($currentUser['weight_kg'] ?? '')) ?>" placeholder="60">
                </div>
            </div>

            <hr style="border:none; border-top:1px solid var(--border); margin:1rem 0 1.1rem;">
            <h3 style="margin:0 0 0.75rem; font-size:0.96rem;">Target Kesehatan Harian</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label for="goalSleep">Target Tidur (jam/hari)</label>
                    <input type="number" id="goalSleep" name="sleep_target_hours" class="form-control" step="0.5" min="4" max="14" value="<?= e((string)($goals['sleep_target_hours'] ?? '8.0')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="goalSteps">Target Langkah (langkah/hari)</label>
                    <input type="number" id="goalSteps" name="step_target" class="form-control" min="100" max="100000" value="<?= e((string)($goals['step_target'] ?? '8000')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="goalCalories">Target Kalori (kkal/hari)</label>
                    <input type="number" id="goalCalories" name="calorie_target" class="form-control" min="1200" max="10000" value="<?= e((string)($goals['calorie_target'] ?? '2000')) ?>" placeholder="2000">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Profil &amp; Target</button>
        </form>
    </div>

    <!-- Form Ganti Password -->
    <div>
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Ubah Kata Sandi</h2>
                    <p class="card-subtitle">Wajib memasukkan kata sandi lama untuk keamanan akun.</p>
                </div>
            </div>

            <form method="POST" action="profile.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="oldPass">Kata Sandi Lama</label>
                    <div class="password-wrap">
                        <input type="password" id="oldPass" name="old_password" class="form-control" required>
                        <button type="button" class="password-toggle" data-toggle-password="oldPass">Lihat</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="newPass">Kata Sandi Baru</label>
                    <div class="password-wrap">
                        <input type="password" id="newPass" name="new_password" class="form-control" minlength="8" placeholder="Min. 8 karakter (huruf &amp; angka)" required>
                        <button type="button" class="password-toggle" data-toggle-password="newPass">Lihat</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirmNewPass">Konfirmasi Kata Sandi Baru</label>
                    <div class="password-wrap">
                        <input type="password" id="confirmNewPass" name="confirm_password" class="form-control" minlength="8" required>
                        <button type="button" class="password-toggle" data-toggle-password="confirmNewPass">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-secondary">Perbarui Kata Sandi</button>
            </form>
        </div>

        <?php if (!empty($currentUser['height_cm']) && !empty($currentUser['weight_kg'])):
            $bmiNow = calc_bmi((float)$currentUser['weight_kg'], (float)$currentUser['height_cm']);
        ?>
        <div class="card">
            <h3 class="card-title" style="margin-bottom:0.5rem;">Status BMI Profil Anda</h3>
            <p style="margin:0; font-size:0.95rem;">
                BMI Saat Ini: <strong><?= e((string)$bmiNow['bmi']) ?> kg/m&sup2;</strong>
                <span class="badge <?= e($bmiNow['badge']) ?>" style="margin-left:0.4rem;"><?= e($bmiNow['category']) ?></span>
            </p>
            <p class="card-subtitle" style="margin-top:0.45rem;">Gunakan <a href="calculator.php">Kalkulator Kalori</a> untuk menghitung kebutuhan BMR &amp; TDEE berdasarkan profil ini.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
