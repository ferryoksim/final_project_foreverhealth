<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$goals = ensure_user_goals($conn, $userId);

$today = date('Y-m-d');
$sevenDaysAgo = date('Y-m-d', strtotime('-6 days'));

// 1. Durasi tidur terakhir
$stmt = $conn->prepare('SELECT sleep_date, duration_minutes, quality FROM sleep_logs WHERE user_id = ? ORDER BY sleep_date DESC LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$latestSleep = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Langkah hari ini
$stmt = $conn->prepare('SELECT steps FROM step_logs WHERE user_id = ? AND log_date = ? LIMIT 1');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$todayStepsRow = $stmt->get_result()->fetch_assoc();
$stmt->close();
$todaySteps = (int)($todayStepsRow['steps'] ?? 0);
$stepTarget = max(1, (int)($goals['step_target'] ?? 8000));
$stepPct = min(100, (int)round(($todaySteps / $stepTarget) * 100));

// 3. Kalori masuk hari ini
$stmt = $conn->prepare('SELECT COALESCE(SUM(calories), 0) AS total_cal FROM calorie_logs WHERE user_id = ? AND log_date = ?');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$todayCalRow = $stmt->get_result()->fetch_assoc();
$stmt->close();
$todayCalories = (int)($todayCalRow['total_cal'] ?? 0);
$calorieTarget = (int)($goals['calorie_target'] ?? 2000);
$calPct = $calorieTarget > 0 ? min(100, (int)round(($todayCalories / $calorieTarget) * 100)) : 0;

// 4. Detak jantung terakhir
$stmt = $conn->prepare('SELECT bpm, condition_type, measured_at FROM heart_rate_logs WHERE user_id = ? ORDER BY measured_at DESC LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$latestHr = $stmt->get_result()->fetch_assoc();
$stmt->close();
$userAge = calculate_age($currentUser['birth_date'] ?? null);

// 5. Total menit latihan minggu ini (7 hari terakhir)
$stmt = $conn->prepare('SELECT COALESCE(SUM(duration_minutes), 0) AS total_mins, COALESCE(SUM(calories_burned), 0) AS total_burn FROM workout_logs WHERE user_id = ? AND workout_date BETWEEN ? AND ?');
$stmt->bind_param('iss', $userId, $sevenDaysAgo, $today);
$stmt->execute();
$weekWorkout = $stmt->get_result()->fetch_assoc();
$stmt->close();
$weeklyWorkoutMins = (int)($weekWorkout['total_mins'] ?? 0);
$weeklyWorkoutBurn = (int)($weekWorkout['total_burn'] ?? 0);

// Data Grafik 7 Hari Terakhir (label tanggal berurutan dari 6 hari lalu s/d hari ini)
$dateKeys = [];
$dateLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dateKeys[] = $d;
    $dateLabels[] = date('d/m', strtotime($d));
}

// Map langkah 7 hari
$stepsMap = array_fill_keys($dateKeys, 0);
$stmt = $conn->prepare('SELECT log_date, steps FROM step_logs WHERE user_id = ? AND log_date BETWEEN ? AND ?');
$stmt->bind_param('iss', $userId, $sevenDaysAgo, $today);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $stepsMap[$row['log_date']] = (int)$row['steps'];
}
$stmt->close();

// Map tidur 7 hari (dalam jam desimal)
$sleepMap = array_fill_keys($dateKeys, 0);
$stmt = $conn->prepare('SELECT sleep_date, duration_minutes FROM sleep_logs WHERE user_id = ? AND sleep_date BETWEEN ? AND ?');
$stmt->bind_param('iss', $userId, $sevenDaysAgo, $today);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $sleepMap[$row['sleep_date']] = round(((int)$row['duration_minutes']) / 60, 1);
}
$stmt->close();

// Map kalori 7 hari
$calMap = array_fill_keys($dateKeys, 0);
$stmt = $conn->prepare('SELECT log_date, COALESCE(SUM(calories), 0) AS total_cal FROM calorie_logs WHERE user_id = ? AND log_date BETWEEN ? AND ? GROUP BY log_date');
$stmt->bind_param('iss', $userId, $sevenDaysAgo, $today);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $calMap[$row['log_date']] = (int)$row['total_cal'];
}
$stmt->close();

// 3 Artikel Terbaru
$stmt = $conn->prepare('SELECT id, title, category, summary, image, created_at FROM articles ORDER BY created_at DESC LIMIT 3');
$stmt->execute();
$latestArticles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$chartPayload = [
    'steps' => [
        'labels' => $dateLabels,
        'values' => array_values($stepsMap),
        'target' => $stepTarget,
    ],
    'sleep' => [
        'labels' => $dateLabels,
        'values' => array_values($sleepMap),
    ],
    'calories' => [
        'labels' => $dateLabels,
        'values' => array_values($calMap),
        'target' => $calorieTarget > 0 ? $calorieTarget : 2000,
    ],
];

$pageTitle = 'Dashboard Kesehatan';
$extraScripts = ['assets/vendor/chart.min.js', 'script/charts.js'];
require __DIR__ . '/includes/header.php';
?>

<!-- Tombol Cepat ke Setiap Modul -->
<div class="quick-actions" aria-label="Aksi Cepat">
    <a href="sleep.php" class="btn btn-secondary btn-sm">+ Catat Tidur</a>
    <a href="steps.php" class="btn btn-secondary btn-sm">+ Catat Langkah</a>
    <a href="calories.php" class="btn btn-secondary btn-sm">+ Catat Kalori</a>
    <a href="heart-rate.php" class="btn btn-secondary btn-sm">+ Detak Jantung</a>
    <a href="workouts.php" class="btn btn-secondary btn-sm">+ Catat Latihan</a>
    <a href="calculator.php" class="btn btn-outline btn-sm">Kalkulator Kalori</a>
</div>

<?php if (empty($currentUser['gender']) || empty($currentUser['height_cm']) || empty($currentUser['weight_kg'])): ?>
    <div class="alert alert-info">
        <span>Profil tubuh Anda belum lengkap. Lengkapi gender, tanggal lahir, tinggi, dan berat badan di <a href="profile.php" style="font-weight:700;">Profil</a> agar kalkulator kalori dan estimasi latihan semakin akurat.</span>
    </div>
<?php endif; ?>

<!-- Kartu Ringkasan Hari Ini -->
<section class="stat-grid">
    <!-- 1. Tidur Terakhir -->
    <div class="stat-card">
        <div>
            <div class="stat-label">Tidur Terakhir</div>
            <?php if ($latestSleep):
                $sCat = sleep_category((int)$latestSleep['duration_minutes']);
            ?>
                <div class="stat-value"><?= e(format_duration_hours_minutes((int)$latestSleep['duration_minutes'])) ?></div>
                <span class="badge <?= e($sCat['badge']) ?>"><?= e($sCat['label']) ?></span>
                <div class="stat-meta">Tanggal: <?= e(format_date_id($latestSleep['sleep_date'])) ?> · Target <?= e((string)$goals['sleep_target_hours']) ?> jam</div>
            <?php else: ?>
                <div class="stat-value">-</div>
                <div class="stat-meta">Belum ada catatan tidur. <a href="sleep.php">Catat sekarang</a></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. Langkah Hari Ini -->
    <div class="stat-card">
        <div>
            <div class="stat-label">Langkah Hari Ini</div>
            <div class="stat-value"><?= number_format($todaySteps, 0, ',', '.') ?> <span class="stat-unit">/ <?= number_format($stepTarget, 0, ',', '.') ?></span></div>
            <div class="progress-wrap">
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $stepPct ?>%;"></div>
                </div>
                <div class="progress-caption">
                    <span><?= $stepPct ?>% tercapai</span>
                    <span><?= $todaySteps >= $stepTarget ? 'Target Tercapai!' : 'Kurang ' . number_format($stepTarget - $todaySteps, 0, ',', '.') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Kalori Masuk Hari Ini -->
    <div class="stat-card">
        <div>
            <div class="stat-label">Kalori Hari Ini</div>
            <div class="stat-value"><?= number_format($todayCalories, 0, ',', '.') ?> <span class="stat-unit">kkal</span></div>
            <?php if ($calorieTarget > 0):
                $remainingCal = $calorieTarget - $todayCalories;
            ?>
                <div class="progress-wrap">
                    <div class="progress-bar">
                        <div class="progress-fill <?= $todayCalories > $calorieTarget ? 'over' : '' ?>" style="width: <?= $calPct ?>%;"></div>
                    </div>
                    <div class="progress-caption">
                        <span>Target: <?= number_format($calorieTarget, 0, ',', '.') ?> kkal</span>
                        <span><?= $remainingCal >= 0 ? 'Sisa ' . number_format($remainingCal, 0, ',', '.') : 'Lebih ' . number_format(abs($remainingCal), 0, ',', '.') ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div class="stat-meta">Target kalori belum diatur. <a href="calculator.php">Hitung target</a></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4. Detak Jantung Terakhir -->
    <div class="stat-card">
        <div>
            <div class="stat-label">Detak Jantung Terakhir</div>
            <?php if ($latestHr):
                $hrInfo = hr_label((int)$latestHr['bpm'], $latestHr['condition_type'], $userAge);
            ?>
                <div class="stat-value"><?= (int)$latestHr['bpm'] ?> <span class="stat-unit">bpm</span></div>
                <span class="badge <?= e($hrInfo['badge']) ?>"><?= e($hrInfo['label']) ?></span>
                <div class="stat-meta"><?= e(label_hr_condition($latestHr['condition_type'])) ?> · <?= e(date('d/m H:i', strtotime($latestHr['measured_at']))) ?></div>
            <?php else: ?>
                <div class="stat-value">-</div>
                <div class="stat-meta">Belum ada data detak jantung. <a href="heart-rate.php">Catat</a></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 5. Latihan Minggu Ini -->
    <div class="stat-card">
        <div>
            <div class="stat-label">Latihan 7 Hari Terakhir</div>
            <div class="stat-value"><?= number_format($weeklyWorkoutMins, 0, ',', '.') ?> <span class="stat-unit">menit</span></div>
            <span class="badge badge-orange">~<?= number_format($weeklyWorkoutBurn, 0, ',', '.') ?> kkal terbakar</span>
            <div class="stat-meta">Periode <?= e(format_date_id($sevenDaysAgo)) ?> – <?= e(format_date_id($today)) ?></div>
        </div>
    </div>
</section>

<!-- Grafik 7 Hari Terakhir -->
<section class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Langkah Harian (7 Hari Terakhir)</h2>
                <p class="card-subtitle">Target harian saat ini: <?= number_format($stepTarget, 0, ',', '.') ?> langkah</p>
            </div>
            <a href="steps.php" class="btn btn-outline btn-sm">Detail</a>
        </div>
        <div class="chart-box">
            <canvas id="stepsChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Durasi Tidur (7 Hari Terakhir)</h2>
                <p class="card-subtitle">Ideal dewasa: 7 sampai 9 jam per malam</p>
            </div>
            <a href="sleep.php" class="btn btn-outline btn-sm">Detail</a>
        </div>
        <div class="chart-box">
            <canvas id="sleepChart"></canvas>
        </div>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Tren Asupan Kalori (7 Hari Terakhir)</h2>
            <p class="card-subtitle">Ringkasan total kalori harian yang dicatat pada tracker kalori</p>
        </div>
        <a href="calories.php" class="btn btn-outline btn-sm">Detail Kalori</a>
    </div>
    <div class="chart-box" style="height:230px;">
        <canvas id="caloriesChart"></canvas>
    </div>
</section>

<!-- Tiga Artikel Terbaru -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Artikel Edukasi Kesehatan Terbaru</h2>
            <p class="card-subtitle">Tingkatkan literasi kesehatan Anda untuk pencegahan penyakit tidak menular</p>
        </div>
        <a href="articles.php" class="btn btn-secondary btn-sm">Semua Artikel</a>
    </div>

    <?php if (empty($latestArticles)): ?>
        <div class="empty-state">
            <h3 class="empty-state-title">Belum Ada Artikel</h3>
            <p class="empty-state-text">Artikel edukasi kesehatan belum tersedia saat ini.</p>
        </div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($latestArticles as $art): ?>
                <article class="article-card">
                    <?php if (!empty($art['image']) && file_exists(UPLOAD_ARTICLES_DIR . '/' . $art['image'])): ?>
                        <img src="uploads/articles/<?= e($art['image']) ?>" alt="<?= e($art['title']) ?>" class="article-thumb">
                    <?php else: ?>
                        <div class="article-thumb-placeholder">
                            <strong><?= e(label_article_category($art['category'])) ?></strong>
                            <span style="font-size:0.8rem; opacity:0.9; margin-top:0.25rem;">Forever Health Edu</span>
                        </div>
                    <?php endif; ?>

                    <div class="article-body">
                        <div><span class="badge badge-orange"><?= e(label_article_category($art['category'])) ?></span></div>
                        <h3 class="article-title"><?= e($art['title']) ?></h3>
                        <p class="article-summary"><?= e($art['summary']) ?></p>
                        <div class="article-meta">
                            <span><?= e(format_date_id($art['created_at'])) ?></span>
                            <a href="article-detail.php?id=<?= (int)$art['id'] ?>" style="font-weight:600;">Baca &rarr;</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
window.FH_CHARTS = <?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
