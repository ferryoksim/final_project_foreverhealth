<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$goals = ensure_user_goals($conn, $userId);
$today = date('Y-m-d');

$selectedDate = trim((string)($_GET['date'] ?? $today));
if (!is_valid_past_or_today_date($selectedDate)) {
    $selectedDate = $today;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid.');
        redirect('calories.php?date=' . urlencode($selectedDate));
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $returnDate = trim((string)($_POST['return_date'] ?? $today));
        if (!is_valid_past_or_today_date($returnDate)) {
            $returnDate = $today;
        }
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM calorie_logs WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected > 0) {
                flash_set('success', 'Catatan makanan berhasil dihapus.');
            } else {
                flash_set('error', 'Data tidak ditemukan.');
            }
        }
        redirect('calories.php?date=' . urlencode($returnDate));
    }

    if ($action === 'save') {
        $editId = (int)($_POST['id'] ?? 0);
        $logDate = trim((string)($_POST['log_date'] ?? ''));
        $mealType = trim((string)($_POST['meal_type'] ?? ''));
        $foodName = trim((string)($_POST['food_name'] ?? ''));
        $calories = filter_input(INPUT_POST, 'calories', FILTER_VALIDATE_INT);
        $notes = trim((string)($_POST['notes'] ?? ''));

        $allowedMeals = ['breakfast', 'lunch', 'dinner', 'snack'];
        $errors = [];

        if (!is_valid_past_or_today_date($logDate)) {
            $errors[] = 'Tanggal tidak valid atau di masa depan.';
        }
        if (!in_array($mealType, $allowedMeals, true)) {
            $errors[] = 'Waktu makan tidak valid.';
        }
        if ($foodName === '' || mb_strlen($foodName) > 150) {
            $errors[] = 'Nama makanan wajib diisi (maks. 150 karakter).';
        }
        if ($calories === false || $calories === null || $calories < 1 || $calories > 10000) {
            $errors[] = 'Kalori makanan harus bilangan bulat antara 1 sampai 10.000 kkal.';
        }
        if (mb_strlen($notes) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if (!empty($errors)) {
            flash_set('error', implode(' ', $errors));
            $redir = 'calories.php?date=' . urlencode(is_valid_past_or_today_date($logDate) ? $logDate : $today);
            if ($editId > 0) {
                $redir .= '&edit=' . $editId;
            }
            redirect($redir);
        }

        $notesVal = $notes !== '' ? $notes : null;

        if ($editId > 0) {
            $stmt = $conn->prepare('UPDATE calorie_logs SET log_date = ?, meal_type = ?, food_name = ?, calories = ?, notes = ? WHERE id = ? AND user_id = ?');
            $stmt->bind_param('sssisii', $logDate, $mealType, $foodName, $calories, $notesVal, $editId, $userId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Catatan makanan berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare('INSERT INTO calorie_logs (user_id, log_date, meal_type, food_name, calories, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('isssis', $userId, $logDate, $mealType, $foodName, $calories, $notesVal);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Asupan makanan berhasil ditambahkan.');
        }

        redirect('calories.php?date=' . urlencode($logDate));
    }
}

// Data edit jika ada
$editRecord = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, log_date, meal_type, food_name, calories, notes FROM calorie_logs WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $editId, $userId);
        $stmt->execute();
        $editRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Ambil catatan pada tanggal terpilih
$stmt = $conn->prepare('SELECT id, log_date, meal_type, food_name, calories, notes FROM calorie_logs WHERE user_id = ? AND log_date = ? ORDER BY FIELD(meal_type, "breakfast", "lunch", "dinner", "snack"), id ASC');
$stmt->bind_param('is', $userId, $selectedDate);
$stmt->execute();
$dayLogs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalCalories = 0;
$mealTotals = [
    'breakfast' => 0,
    'lunch'     => 0,
    'dinner'    => 0,
    'snack'     => 0,
];
foreach ($dayLogs as $item) {
    $cal = (int)$item['calories'];
    $totalCalories += $cal;
    if (isset($mealTotals[$item['meal_type']])) {
        $mealTotals[$item['meal_type']] += $cal;
    }
}

$calorieTarget = (int)($goals['calorie_target'] ?? 2000);
$remaining = $calorieTarget - $totalCalories;
$pct = $calorieTarget > 0 ? min(100, (int)round(($totalCalories / $calorieTarget) * 100)) : 0;

$pageTitle = 'Tracker Kalori Harian';
require __DIR__ . '/includes/header.php';
?>

<!-- Filter Tanggal & Ringkasan Kalori -->
<section class="card" style="padding:1.1rem 1.4rem;">
    <form method="GET" action="calories.php" style="display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
        <div class="form-group" style="margin-bottom:0; min-width:220px;">
            <label for="filterDate">Filter Tanggal Catatan</label>
            <input type="date" id="filterDate" name="date" class="form-control" max="<?= e($today) ?>" value="<?= e($selectedDate) ?>">
        </div>
        <div style="display:flex; gap:0.6rem;">
            <button type="submit" class="btn btn-secondary">Tampilkan Tanggal</button>
            <?php if ($selectedDate !== $today): ?>
                <a href="calories.php" class="btn btn-outline">Hari Ini</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="stat-grid">
    <div class="stat-card" style="grid-column: span 2;">
        <div class="stat-label">Total Asupan Kalori · <?= e(format_date_id($selectedDate)) ?></div>
        <div class="stat-value"><?= number_format($totalCalories, 0, ',', '.') ?> <span class="stat-unit">/ <?= number_format($calorieTarget, 0, ',', '.') ?> kkal</span></div>
        <div class="progress-wrap">
            <div class="progress-bar">
                <div class="progress-fill <?= $totalCalories > $calorieTarget ? 'over' : '' ?>" style="width: <?= $pct ?>%;"></div>
            </div>
            <div class="progress-caption">
                <span><?= $pct ?>% dari target harian</span>
                <span>
                    <?php if ($remaining >= 0): ?>
                        Sisa kebutuhan: <strong><?= number_format($remaining, 0, ',', '.') ?> kkal</strong>
                    <?php else: ?>
                        Melebihi target: <strong style="color:var(--danger);">+<?= number_format(abs($remaining), 0, ',', '.') ?> kkal</strong>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        <div class="stat-meta">Target diambil dari <a href="calculator.php">Kalkulator Kalori</a> atau <a href="profile.php">Profil</a>.</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Rincian Per Waktu Makan</div>
        <div style="font-size:0.86rem; display:grid; gap:0.35rem; margin-top:0.2rem;">
            <div style="display:flex; justify-content:space-between;"><span>Sarapan:</span><strong><?= number_format($mealTotals['breakfast'], 0, ',', '.') ?> kkal</strong></div>
            <div style="display:flex; justify-content:space-between;"><span>Makan Siang:</span><strong><?= number_format($mealTotals['lunch'], 0, ',', '.') ?> kkal</strong></div>
            <div style="display:flex; justify-content:space-between;"><span>Makan Malam:</span><strong><?= number_format($mealTotals['dinner'], 0, ',', '.') ?> kkal</strong></div>
            <div style="display:flex; justify-content:space-between;"><span>Camilan:</span><strong><?= number_format($mealTotals['snack'], 0, ',', '.') ?> kkal</strong></div>
        </div>
    </div>
</section>

<!-- Form Tambah / Ubah Makanan -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $editRecord ? 'Ubah Catatan Makanan' : 'Catat Asupan Makanan' ?></h2>
            <p class="card-subtitle">Masukkan nama makanan/minuman beserta perkiraan kalorinya (1 – 10.000 kkal).</p>
        </div>
        <?php if ($editRecord): ?>
            <a href="calories.php?date=<?= e($selectedDate) ?>" class="btn btn-outline btn-sm">Batal Ubah</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="calories.php?date=<?= e($selectedDate) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editRecord['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="calDate">Tanggal</label>
                <input type="date" id="calDate" name="log_date" class="form-control" max="<?= e($today) ?>" value="<?= e($editRecord['log_date'] ?? $selectedDate) ?>" required>
            </div>

            <div class="form-group">
                <label for="mealType">Waktu Makan</label>
                <select id="mealType" name="meal_type" class="form-control" required>
                    <?php
                    $meals = ['breakfast' => 'Sarapan', 'lunch' => 'Makan Siang', 'dinner' => 'Makan Malam', 'snack' => 'Camilan'];
                    $selMeal = $editRecord['meal_type'] ?? 'breakfast';
                    foreach ($meals as $k => $v):
                    ?>
                        <option value="<?= e($k) ?>" <?= $selMeal === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="foodName">Nama Makanan / Minuman</label>
                <input type="text" id="foodName" name="food_name" class="form-control" maxlength="150" value="<?= e($editRecord['food_name'] ?? '') ?>" placeholder="Contoh: Nasi merah, dada ayam panggang & sayur" required>
            </div>

            <div class="form-group">
                <label for="calAmount">Kalori (kkal)</label>
                <input type="number" id="calAmount" name="calories" class="form-control" min="1" max="10000" value="<?= e((string)($editRecord['calories'] ?? '')) ?>" placeholder="Contoh: 450" required>
            </div>
        </div>

        <div class="form-group">
            <label for="calNotes">Catatan (Opsional)</label>
            <input type="text" id="calNotes" name="notes" class="form-control" maxlength="255" value="<?= e($editRecord['notes'] ?? '') ?>" placeholder="Misal: 1 porsi sedang, tanpa gula tambahan">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editRecord ? 'Simpan Perubahan' : 'Tambah Asupan' ?></button>
        </div>
    </form>
</section>

<!-- Tabel Catatan Makanan Tanggal Terpilih -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Asupan Tanggal <?= e(format_date_id($selectedDate)) ?></h2>
            <p class="card-subtitle"><?= count($dayLogs) ?> item tercatat</p>
        </div>
    </div>

    <?php if (empty($dayLogs)): ?>
        <div class="empty-state">
            <h3 class="empty-state-title">Belum Ada Catatan Makanan pada Tanggal Ini</h3>
            <p class="empty-state-text">Tambahkan menu sarapan, makan siang, makan malam, atau camilan Anda pada formulir di atas.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu Makan</th>
                        <th>Nama Makanan</th>
                        <th>Kalori</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dayLogs as $row): ?>
                        <tr>
                            <td><span class="badge badge-orange"><?= e(label_meal_type($row['meal_type'])) ?></span></td>
                            <td><strong><?= e($row['food_name']) ?></strong></td>
                            <td><?= number_format((int)$row['calories'], 0, ',', '.') ?> kkal</td>
                            <td><?= e($row['notes'] ?: '-') ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="calories.php?date=<?= e($selectedDate) ?>&edit=<?= (int)$row['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <form method="POST" action="calories.php?date=<?= e($selectedDate) ?>" class="inline-form" onsubmit="return confirm('Hapus catatan makanan <?= e($row['food_name']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <input type="hidden" name="return_date" value="<?= e($selectedDate) ?>">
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
