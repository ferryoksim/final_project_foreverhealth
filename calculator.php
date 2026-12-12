<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$goals = ensure_user_goals($conn, $userId);

$profileAge = calculate_age($currentUser['birth_date'] ?? null);

$formData = [
    'gender'         => $currentUser['gender'] ?? 'male',
    'age'            => $profileAge ?? 22,
    'height_cm'      => $currentUser['height_cm'] ?? 168,
    'weight_kg'      => $currentUser['weight_kg'] ?? 62,
    'activity_level' => $currentUser['activity_level'] ?? 'moderate',
    'goal'           => 'maintain',
];

$calcResult = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid.');
        redirect('calculator.php');
    }

    $action = (string)($_POST['action'] ?? 'calculate');

    if ($action === 'save_target') {
        $targetToSave = filter_input(INPUT_POST, 'calorie_target', FILTER_VALIDATE_INT);
        if ($targetToSave === false || $targetToSave === null || $targetToSave < 1200 || $targetToSave > 10000) {
            flash_set('error', 'Target kalori tidak valid (minimal 1.200 kkal dan maksimal 10.000 kkal).');
            redirect('calculator.php');
        }

        $stmt = $conn->prepare('UPDATE user_goals SET calorie_target = ? WHERE user_id = ?');
        $stmt->bind_param('ii', $targetToSave, $userId);
        $stmt->execute();
        $stmt->close();

        flash_set('success', 'Target kalori harian berhasil disimpan sebesar ' . number_format($targetToSave, 0, ',', '.') . ' kkal/hari.');
        redirect('calculator.php');
    }

    // Hitung di server (PHP)
    $gender = (string)($_POST['gender'] ?? '');
    $age = filter_input(INPUT_POST, 'age', FILTER_VALIDATE_INT);
    $heightCm = filter_input(INPUT_POST, 'height_cm', FILTER_VALIDATE_FLOAT);
    $weightKg = filter_input(INPUT_POST, 'weight_kg', FILTER_VALIDATE_FLOAT);
    $activity = (string)($_POST['activity_level'] ?? '');
    $goal = (string)($_POST['goal'] ?? 'maintain');

    $formData = [
        'gender'         => $gender,
        'age'            => $age ?: 22,
        'height_cm'      => $heightCm ?: 168,
        'weight_kg'      => $weightKg ?: 62,
        'activity_level' => $activity,
        'goal'           => $goal,
    ];

    if (!in_array($gender, ['male', 'female'], true)) {
        $errors[] = 'Pilih jenis kelamin yang valid.';
    }
    if ($age === false || $age === null || $age < 10 || $age > 100) {
        $errors[] = 'Usia harus antara 10 sampai 100 tahun.';
    }
    if ($heightCm === false || $heightCm === null || $heightCm < 50 || $heightCm > 250) {
        $errors[] = 'Tinggi badan harus antara 50 sampai 250 cm.';
    }
    if ($weightKg === false || $weightKg === null || $weightKg < 20 || $weightKg > 300) {
        $errors[] = 'Berat badan harus antara 20 sampai 300 kg.';
    }
    if (!in_array($activity, ['sedentary', 'light', 'moderate', 'active', 'very_active'], true)) {
        $errors[] = 'Level aktivitas tidak valid.';
    }
    if (!in_array($goal, ['lose', 'maintain', 'gain'], true)) {
        $errors[] = 'Tujuan kalori tidak valid.';
    }

    if (empty($errors)) {
        $bmiData = calc_bmi((float)$weightKg, (float)$heightCm);
        $bmr = calc_bmr($gender, (float)$weightKg, (float)$heightCm, (int)$age);
        $tdee = calc_tdee($bmr, $activity);
        $goalData = calc_calorie_goal($tdee, $goal);

        $calcResult = [
            'bmi'     => $bmiData,
            'bmr'     => $bmr,
            'tdee'    => $tdee,
            'target'  => $goalData['target'],
            'warning' => $goalData['warning'],
            'goal'    => $goal,
        ];
    }
} else {
    // Hitung pratinjau awal berdasarkan data profil/default
    $bmiData = calc_bmi((float)$formData['weight_kg'], (float)$formData['height_cm']);
    $bmr = calc_bmr((string)$formData['gender'], (float)$formData['weight_kg'], (float)$formData['height_cm'], (int)$formData['age']);
    $tdee = calc_tdee($bmr, (string)$formData['activity_level']);
    $goalData = calc_calorie_goal($tdee, (string)$formData['goal']);
    $calcResult = [
        'bmi'     => $bmiData,
        'bmr'     => $bmr,
        'tdee'    => $tdee,
        'target'  => $goalData['target'],
        'warning' => $goalData['warning'],
        'goal'    => $formData['goal'],
    ];
}

$pageTitle = 'Kalkulator Kalori Harian';
require __DIR__ . '/includes/header.php';
?>

<section class="grid-2">
    <!-- Kolom Kiri: Form Kalkulator -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Hitung Kebutuhan Kalori (Mifflin-St Jeor)</h2>
                <p class="card-subtitle">Data otomatis terisi dari profil Anda jika sudah tersedia.</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="flex-direction:column; align-items:flex-start;">
                <?php foreach ($errors as $err): ?>
                    <div>&bull; <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="calculator.php" id="calorieCalculatorForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="calculate">

            <div class="form-grid">
                <div class="form-group">
                    <label for="calcGender">Jenis Kelamin</label>
                    <select id="calcGender" name="gender" class="form-control" required>
                        <option value="male" <?= $formData['gender'] === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="female" <?= $formData['gender'] === 'female' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="calcAge">Usia (tahun)</label>
                    <input type="number" id="calcAge" name="age" class="form-control" min="10" max="100" value="<?= e((string)$formData['age']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="calcHeight">Tinggi Badan (cm)</label>
                    <input type="number" id="calcHeight" name="height_cm" class="form-control" step="0.1" min="50" max="250" value="<?= e((string)$formData['height_cm']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="calcWeight">Berat Badan (kg)</label>
                    <input type="number" id="calcWeight" name="weight_kg" class="form-control" step="0.1" min="20" max="300" value="<?= e((string)$formData['weight_kg']) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="calcActivity">Level Aktivitas Harian</label>
                <select id="calcActivity" name="activity_level" class="form-control" required>
                    <?php
                    $actLevels = ['sedentary', 'light', 'moderate', 'active', 'very_active'];
                    foreach ($actLevels as $lvl):
                    ?>
                        <option value="<?= e($lvl) ?>" <?= $formData['activity_level'] === $lvl ? 'selected' : '' ?>><?= e(label_activity_level($lvl)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="calcGoal">Tujuan Pengelolaan Berat Badan</label>
                <select id="calcGoal" name="goal" class="form-control" required>
                    <option value="lose" <?= $formData['goal'] === 'lose' ? 'selected' : '' ?>>Turun Berat Badan (TDEE &minus; 500 kkal)</option>
                    <option value="maintain" <?= $formData['goal'] === 'maintain' ? 'selected' : '' ?>>Jaga Berat Badan (Sesuai TDEE)</option>
                    <option value="gain" <?= $formData['goal'] === 'gain' ? 'selected' : '' ?>>Naikkan Berat Badan (TDEE + 500 kkal)</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Hitung Kebutuhan Kalori</button>
        </form>
    </div>

    <!-- Kolom Kanan: Hasil & Simpan Target -->
    <div class="card" id="liveCalcPreview">
        <div class="card-header">
            <div>
                <h2 class="card-title">Hasil Perhitungan Tubuh &amp; Kalori</h2>
                <p class="card-subtitle">Target aktif tersimpan saat ini: <strong><?= number_format((int)($goals['calorie_target'] ?? 2000), 0, ',', '.') ?> kkal/hari</strong></p>
            </div>
        </div>

        <?php if ($calcResult): ?>
            <?php if (!empty($calcResult['warning'])): ?>
                <div class="alert alert-warning">
                    <span><?= e($calcResult['warning']) ?></span>
                </div>
            <?php endif; ?>

            <div class="stat-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr)); margin-bottom:1rem;">
                <div class="stat-card" style="background:var(--bg);">
                    <div class="stat-label">Indeks Massa Tubuh (BMI)</div>
                    <div class="stat-value" id="prevBmi" style="font-size:1.35rem;"><?= e((string)$calcResult['bmi']['bmi']) ?> <span class="badge <?= e($calcResult['bmi']['badge']) ?>"><?= e($calcResult['bmi']['category']) ?></span></div>
                    <div class="stat-meta">Normal dewasa: 18,5 – 24,9</div>
                </div>

                <div class="stat-card" style="background:var(--bg);">
                    <div class="stat-label">BMR (Basal Metabolic Rate)</div>
                    <div class="stat-value" id="prevBmr" style="font-size:1.35rem;"><?= number_format((float)$calcResult['bmr'], 0, ',', '.') ?> <span class="stat-unit">kkal</span></div>
                    <div class="stat-meta">Energi minimal saat istirahat total</div>
                </div>

                <div class="stat-card" style="background:var(--bg);">
                    <div class="stat-label">TDEE (Energi Harian)</div>
                    <div class="stat-value" id="prevTdee" style="font-size:1.35rem;"><?= number_format((float)$calcResult['tdee'], 0, ',', '.') ?> <span class="stat-unit">kkal</span></div>
                    <div class="stat-meta">Total pengeluaran kalori harian</div>
                </div>

                <div class="stat-card" style="background:var(--primary-soft); border-color:#99f6e4;">
                    <div class="stat-label" style="color:var(--primary-dark);">Rekomendasi Target Kalori</div>
                    <div class="stat-value" id="prevTarget" style="font-size:1.35rem; color:var(--primary-dark);"><?= number_format((int)$calcResult['target'], 0, ',', '.') ?> <span class="stat-unit">kkal/hari</span></div>
                    <div class="stat-meta">Batas aman minimal 1.200 kkal/hari</div>
                </div>
            </div>

            <form method="POST" action="calculator.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_target">
                <input type="hidden" name="calorie_target" value="<?= (int)$calcResult['target'] ?>">
                <button type="submit" class="btn btn-secondary btn-block">Simpan <?= number_format((int)$calcResult['target'], 0, ',', '.') ?> kkal sebagai Target Kalori</button>
            </form>
        <?php endif; ?>

        <div class="disclaimer-box">
            <strong>Disclaimer:</strong> Perhitungan BMR, TDEE, dan BMI merupakan estimasi edukatif berdasarkan rumus standar Mifflin-St Jeor dan bukan pengganti konsultasi ahli gizi atau dokter.
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
