<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$today = date('Y-m-d');

$userWeight = !empty($currentUser['weight_kg']) ? (float)$currentUser['weight_kg'] : 60.0;
$hasProfileWeight = !empty($currentUser['weight_kg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid.');
        redirect('workouts.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM workout_logs WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected > 0) {
                flash_set('success', 'Catatan latihan berhasil dihapus.');
            } else {
                flash_set('error', 'Data tidak ditemukan.');
            }
        }
        redirect('workouts.php');
    }

    if ($action === 'save') {
        $editId = (int)($_POST['id'] ?? 0);
        $workoutDate = trim((string)($_POST['workout_date'] ?? ''));
        $workoutType = trim((string)($_POST['workout_type'] ?? ''));
        $duration = filter_input(INPUT_POST, 'duration_minutes', FILTER_VALIDATE_INT);
        $distanceRaw = trim((string)($_POST['distance_km'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        $allowedTypes = ['walking', 'running', 'cycling', 'swimming', 'jump_rope', 'gym', 'yoga', 'other'];
        $errors = [];

        if (!is_valid_past_or_today_date($workoutDate)) {
            $errors[] = 'Tanggal latihan tidak valid atau tidak boleh di masa depan.';
        }
        if (!in_array($workoutType, $allowedTypes, true)) {
            $errors[] = 'Jenis latihan tidak valid.';
        }
        if ($duration === false || $duration === null || $duration < 1 || $duration > 1440) {
            $errors[] = 'Durasi latihan harus antara 1 sampai 1.440 menit.';
        }

        $distanceVal = null;
        if ($distanceRaw !== '') {
            $distFloat = filter_var($distanceRaw, FILTER_VALIDATE_FLOAT);
            if ($distFloat === false || $distFloat < 0 || $distFloat > 500) {
                $errors[] = 'Jarak latihan tidak valid (0 – 500 km).';
            } else {
                $distanceVal = round((float)$distFloat, 2);
            }
        }

        if (mb_strlen($notes) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if (!empty($errors)) {
            flash_set('error', implode(' ', $errors));
            redirect($editId > 0 ? 'workouts.php?edit=' . $editId : 'workouts.php');
        }

        $caloriesBurned = calc_workout_calories($workoutType, $userWeight, (int)$duration);
        $notesVal = $notes !== '' ? $notes : null;

        if ($editId > 0) {
            $stmt = $conn->prepare('UPDATE workout_logs SET workout_date = ?, workout_type = ?, duration_minutes = ?, distance_km = ?, calories_burned = ?, notes = ? WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ssidisii', $workoutDate, $workoutType, $duration, $distanceVal, $caloriesBurned, $notesVal, $editId, $userId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Catatan latihan berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare('INSERT INTO workout_logs (user_id, workout_date, workout_type, duration_minutes, distance_km, calories_burned, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('issidis', $userId, $workoutDate, $workoutType, $duration, $distanceVal, $caloriesBurned, $notesVal);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Catatan latihan berhasil ditambahkan (~' . $caloriesBurned . ' kkal terbakar).');
        }

        redirect('workouts.php');
    }
}

// Edit record jika ada
$editRecord = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, workout_date, workout_type, duration_minutes, distance_km, calories_burned, notes FROM workout_logs WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $editId, $userId);
        $stmt->execute();
        $editRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Ringkasan 7 hari terakhir
$sevenDaysAgo = date('Y-m-d', strtotime('-6 days'));
$stmt = $conn->prepare('SELECT COALESCE(SUM(duration_minutes), 0) AS total_mins, COALESCE(SUM(calories_burned), 0) AS total_cal, COUNT(*) AS sessions FROM workout_logs WHERE user_id = ? AND workout_date BETWEEN ? AND ?');
$stmt->bind_param('iss', $userId, $sevenDaysAgo, $today);
$stmt->execute();
$weekSummary = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Semua riwayat latihan
$stmt = $conn->prepare('SELECT id, workout_date, workout_type, duration_minutes, distance_km, calories_burned, notes FROM workout_logs WHERE user_id = ? ORDER BY workout_date DESC, id DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Tracker Latihan Fisik';
require __DIR__ . '/includes/header.php';
?>

<!-- Ringkasan Latihan Minggu Ini -->
<section class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Total Durasi (7 Hari Terakhir)</div>
        <div class="stat-value"><?= number_format((int)$weekSummary['total_mins'], 0, ',', '.') ?> <span class="stat-unit">menit</span></div>
        <div class="stat-meta">Rekomendasi WHO: minimal 150 menit aktivitas sedang/minggu</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Estimasi Kalori Terbakar (7 Hari)</div>
        <div class="stat-value">~<?= number_format((int)$weekSummary['total_cal'], 0, ',', '.') ?> <span class="stat-unit">kkal</span></div>
        <div class="stat-meta"><?= (int)$weekSummary['sessions'] ?> sesi latihan tercatat</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Berat Badan Acuan MET</div>
        <div class="stat-value"><?= e((string)$userWeight) ?> <span class="stat-unit">kg</span></div>
        <div class="stat-meta">
            <?php if ($hasProfileWeight): ?>
                Diambil dari data <a href="profile.php">Profil</a> Anda
            <?php else: ?>
                Default 60 kg · <a href="profile.php">Isi berat badan di Profil</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Form Tambah / Ubah Latihan -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $editRecord ? 'Ubah Catatan Latihan' : 'Catat Aktivitas Latihan' ?></h2>
            <p class="card-subtitle">Kalori terbakar dihitung otomatis menggunakan rumus MET &times; berat (kg) &times; durasi (jam).</p>
        </div>
        <?php if ($editRecord): ?>
            <a href="workouts.php" class="btn btn-outline btn-sm">Batal Ubah</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="workouts.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editRecord['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="woDate">Tanggal Latihan</label>
                <input type="date" id="woDate" name="workout_date" class="form-control" max="<?= e($today) ?>" value="<?= e($editRecord['workout_date'] ?? $today) ?>" required>
            </div>

            <div class="form-group">
                <label for="woType">Jenis Latihan</label>
                <select id="woType" name="workout_type" class="form-control" required>
                    <?php
                    $types = [
                        'walking'   => 'Jalan Kaki (MET 3.5)',
                        'running'   => 'Lari (MET 8.0)',
                        'cycling'   => 'Bersepeda (MET 7.5)',
                        'swimming'  => 'Berenang (MET 6.0)',
                        'jump_rope' => 'Lompat Tali (MET 10.0)',
                        'gym'       => 'Gym / Angkat Beban (MET 5.0)',
                        'yoga'      => 'Yoga (MET 2.5)',
                        'other'     => 'Lainnya (MET 4.0)',
                    ];
                    $selType = $editRecord['workout_type'] ?? 'walking';
                    foreach ($types as $k => $v):
                    ?>
                        <option value="<?= e($k) ?>" <?= $selType === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="woDuration">Durasi (menit)</label>
                <input type="number" id="woDuration" name="duration_minutes" class="form-control" min="1" max="1440" value="<?= e((string)($editRecord['duration_minutes'] ?? '')) ?>" placeholder="Contoh: 45" required>
            </div>

            <div class="form-group">
                <label for="woDistance">Jarak (km, Opsional)</label>
                <input type="number" id="woDistance" name="distance_km" class="form-control" step="0.01" min="0" max="500" value="<?= e((string)($editRecord['distance_km'] ?? '')) ?>" placeholder="Contoh: 5.20">
            </div>
        </div>

        <div class="form-group">
            <label for="woNotes">Catatan (Opsional)</label>
            <input type="text" id="woNotes" name="notes" class="form-control" maxlength="255" value="<?= e($editRecord['notes'] ?? '') ?>" placeholder="Misal: Jogging santai sore hari di taman kota">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Latihan' ?></button>
        </div>
    </form>
</section>

<!-- Tabel Riwayat Latihan -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Latihan Fisik</h2>
            <p class="card-subtitle">Total <?= count($logs) ?> sesi latihan tercatat</p>
        </div>
    </div>

    <?php if (empty($logs)): ?>
        <div class="empty-state">
            <h3 class="empty-state-title">Belum Ada Riwayat Latihan</h3>
            <p class="empty-state-text">Catat aktivitas olahraga Anda untuk memantau durasi mingguan dan estimasi kalori yang terbakar.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis Latihan</th>
                        <th>Durasi</th>
                        <th>Jarak</th>
                        <th>Est. Kalori Terbakar</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $row): ?>
                        <tr>
                            <td><strong><?= e(format_date_id($row['workout_date'])) ?></strong></td>
                            <td><span class="badge badge-orange"><?= e(label_workout_type($row['workout_type'])) ?></span></td>
                            <td><?= (int)$row['duration_minutes'] ?> menit</td>
                            <td><?= $row['distance_km'] !== null ? number_format((float)$row['distance_km'], 2, ',', '.') . ' km' : '-' ?></td>
                            <td>~<?= number_format((int)$row['calories_burned'], 0, ',', '.') ?> kkal</td>
                            <td><?= e($row['notes'] ?: '-') ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="workouts.php?edit=<?= (int)$row['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <form method="POST" action="workouts.php" class="inline-form" onsubmit="return confirm('Hapus catatan latihan ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
