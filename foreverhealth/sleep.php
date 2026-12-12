<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$goals = ensure_user_goals($conn, $userId);

// Handle POST: create, update, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('sleep.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM sleep_logs WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected > 0) {
                flash_set('success', 'Catatan tidur berhasil dihapus.');
            } else {
                flash_set('error', 'Data tidak ditemukan atau tidak berhak dihapus.');
            }
        }
        redirect('sleep.php');
    }

    if ($action === 'save') {
        $editId = (int)($_POST['id'] ?? 0);
        $sleepDate = trim((string)($_POST['sleep_date'] ?? ''));
        $bedTime = trim((string)($_POST['bed_time'] ?? ''));
        $wakeTime = trim((string)($_POST['wake_time'] ?? ''));
        $quality = (int)($_POST['quality'] ?? 0);
        $notes = trim((string)($_POST['notes'] ?? ''));

        $errors = [];

        if (!is_valid_past_or_today_date($sleepDate)) {
            $errors[] = 'Tanggal tidur tidak valid atau tidak boleh di masa depan.';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $bedTime)) {
            $errors[] = 'Format jam tidur tidak valid.';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $wakeTime)) {
            $errors[] = 'Format jam bangun tidak valid.';
        }

        if ($quality < 1 || $quality > 5) {
            $errors[] = 'Kualitas tidur harus bernilai antara 1 sampai 5.';
        }

        if (mb_strlen($notes) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if (!empty($errors)) {
            flash_set('error', implode(' ', $errors));
            redirect($editId > 0 ? 'sleep.php?edit=' . $editId : 'sleep.php');
        }

        $bedTimeSql = strlen($bedTime) === 5 ? $bedTime . ':00' : $bedTime;
        $wakeTimeSql = strlen($wakeTime) === 5 ? $wakeTime . ':00' : $wakeTime;
        $durationMinutes = calc_sleep_duration_minutes($bedTimeSql, $wakeTimeSql);
        $notesVal = $notes !== '' ? $notes : null;

        if ($editId > 0) {
            // Pastikan tidak bentrok tanggal dengan catatan lain milik user
            $chk = $conn->prepare('SELECT id FROM sleep_logs WHERE user_id = ? AND sleep_date = ? AND id <> ? LIMIT 1');
            $chk->bind_param('isi', $userId, $sleepDate, $editId);
            $chk->execute();
            $dup = $chk->get_result()->fetch_assoc();
            $chk->close();

            if ($dup) {
                flash_set('error', 'Sudah ada catatan tidur lain pada tanggal ' . format_date_id($sleepDate) . '.');
                redirect('sleep.php?edit=' . $editId);
            }

            $stmt = $conn->prepare('UPDATE sleep_logs SET sleep_date = ?, bed_time = ?, wake_time = ?, duration_minutes = ?, quality = ?, notes = ? WHERE id = ? AND user_id = ?');
            $stmt->bind_param('sssiisii', $sleepDate, $bedTimeSql, $wakeTimeSql, $durationMinutes, $quality, $notesVal, $editId, $userId);
            $stmt->execute();
            $stmt->close();

            flash_set('success', 'Catatan tidur berhasil diperbarui.');
        } else {
            // Satu catatan per tanggal per user: jika tanggal sama sudah ada, perbarui catatan tersebut
            $chk = $conn->prepare('SELECT id FROM sleep_logs WHERE user_id = ? AND sleep_date = ? LIMIT 1');
            $chk->bind_param('is', $userId, $sleepDate);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();

            if ($existing) {
                $existingId = (int)$existing['id'];
                $stmt = $conn->prepare('UPDATE sleep_logs SET bed_time = ?, wake_time = ?, duration_minutes = ?, quality = ?, notes = ? WHERE id = ? AND user_id = ?');
                $stmt->bind_param('ssiisii', $bedTimeSql, $wakeTimeSql, $durationMinutes, $quality, $notesVal, $existingId, $userId);
                $stmt->execute();
                $stmt->close();
                flash_set('success', 'Catatan tidur pada ' . format_date_id($sleepDate) . ' diperbarui.');
            } else {
                $stmt = $conn->prepare('INSERT INTO sleep_logs (user_id, sleep_date, bed_time, wake_time, duration_minutes, quality, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('isssiis', $userId, $sleepDate, $bedTimeSql, $wakeTimeSql, $durationMinutes, $quality, $notesVal);
                $stmt->execute();
                $stmt->close();
                flash_set('success', 'Catatan tidur berhasil ditambahkan.');
            }
        }

        redirect('sleep.php');
    }
}

// Ambil data edit jika ada ?edit=id
$editRecord = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, sleep_date, bed_time, wake_time, duration_minutes, quality, notes FROM sleep_logs WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $editId, $userId);
        $stmt->execute();
        $editRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Ringkasan 7 hari terakhir
$sevenDaysAgo = date('Y-m-d', strtotime('-6 days'));
$today = date('Y-m-d');
$stmt = $conn->prepare('SELECT AVG(duration_minutes) AS avg_mins, AVG(quality) AS avg_qual, COUNT(*) AS cnt FROM sleep_logs WHERE user_id = ? AND sleep_date BETWEEN ? AND ?');
$stmt->bind_param('iss', $userId, $sevenDaysAgo, $today);
$stmt->execute();
$avgRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

$avgMinutes = (int)round((float)($avgRow['avg_mins'] ?? 0));
$avgQuality = round((float)($avgRow['avg_qual'] ?? 0), 1);
$count7Days = (int)($avgRow['cnt'] ?? 0);

// Semua riwayat tidur user
$stmt = $conn->prepare('SELECT id, sleep_date, bed_time, wake_time, duration_minutes, quality, notes FROM sleep_logs WHERE user_id = ? ORDER BY sleep_date DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$latestLog = $logs[0] ?? null;
$latestCat = $latestLog ? sleep_category((int)$latestLog['duration_minutes']) : null;

$pageTitle = 'Tracker Jam Tidur';
require __DIR__ . '/includes/header.php';
?>

<!-- Ringkasan Atas -->
<section class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Tidur Terakhir</div>
        <?php if ($latestLog): ?>
            <div class="stat-value"><?= e(format_duration_hours_minutes((int)$latestLog['duration_minutes'])) ?></div>
            <span class="badge <?= e($latestCat['badge']) ?>"><?= e($latestCat['label']) ?></span>
            <div class="stat-meta">Tanggal: <?= e(format_date_id($latestLog['sleep_date'])) ?></div>
        <?php else: ?>
            <div class="stat-value">-</div>
            <div class="stat-meta">Belum ada catatan tidur.</div>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <div class="stat-label">Rata-rata 7 Hari Terakhir</div>
        <?php if ($count7Days > 0):
            $avgCat = sleep_category($avgMinutes);
        ?>
            <div class="stat-value"><?= e(format_duration_hours_minutes($avgMinutes)) ?></div>
            <span class="badge <?= e($avgCat['badge']) ?>"><?= e($avgCat['label']) ?></span>
            <div class="stat-meta">Dari <?= $count7Days ?> catatan tidur · Kualitas rata-rata <?= $avgQuality ?>/5</div>
        <?php else: ?>
            <div class="stat-value">-</div>
            <div class="stat-meta">Belum ada data 7 hari terakhir.</div>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <div class="stat-label">Target Tidur Harian</div>
        <div class="stat-value"><?= e((string)$goals['sleep_target_hours']) ?> <span class="stat-unit">jam</span></div>
        <div class="stat-meta">Rekomendasi dewasa: 7–9 jam · <a href="profile.php">Ubah target</a></div>
    </div>
</section>

<!-- Form Tambah / Ubah -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $editRecord ? 'Ubah Catatan Tidur' : 'Catat Jam Tidur Baru' ?></h2>
            <p class="card-subtitle">Jika jam bangun lebih kecil dari jam tidur, sistem otomatis menghitungnya melewati tengah malam. Satu catatan per tanggal.</p>
        </div>
        <?php if ($editRecord): ?>
            <a href="sleep.php" class="btn btn-outline btn-sm">Batal Ubah</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="sleep.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editRecord['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="sleepDate">Tanggal Tidur</label>
                <input type="date" id="sleepDate" name="sleep_date" class="form-control" max="<?= e($today) ?>" value="<?= e($editRecord['sleep_date'] ?? $today) ?>" required>
            </div>

            <div class="form-group">
                <label for="bedTime">Jam Mulai Tidur</label>
                <input type="time" id="bedTime" name="bed_time" class="form-control" value="<?= e(isset($editRecord['bed_time']) ? substr($editRecord['bed_time'], 0, 5) : '23:00') ?>" required>
            </div>

            <div class="form-group">
                <label for="wakeTime">Jam Bangun</label>
                <input type="time" id="wakeTime" name="wake_time" class="form-control" value="<?= e(isset($editRecord['wake_time']) ? substr($editRecord['wake_time'], 0, 5) : '06:30') ?>" required>
            </div>

            <div class="form-group">
                <label for="sleepQuality">Kualitas Tidur (1–5)</label>
                <select id="sleepQuality" name="quality" class="form-control" required>
                    <?php
                    $qualLabels = [
                        1 => '1 - Sangat Buruk',
                        2 => '2 - Kurang Nyenyak',
                        3 => '3 - Cukup',
                        4 => '4 - Nyenyak',
                        5 => '5 - Sangat Nyenyak',
                    ];
                    $selQual = (int)($editRecord['quality'] ?? 4);
                    foreach ($qualLabels as $val => $lbl):
                    ?>
                        <option value="<?= $val ?>" <?= $selQual === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="sleepNotes">Catatan (Opsional)</label>
            <input type="text" id="sleepNotes" name="notes" class="form-control" maxlength="255" value="<?= e($editRecord['notes'] ?? '') ?>" placeholder="Misal: Tidur nyenyak tanpa terbangun, minum teh hangat sebelum tidur">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Catatan Tidur' ?></button>
            <?php if ($editRecord): ?>
                <a href="sleep.php" class="btn btn-outline">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Tabel Riwayat Tidur -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Tidur Anda</h2>
            <p class="card-subtitle">Total <?= count($logs) ?> catatan tersimpan</p>
        </div>
    </div>

    <?php if (empty($logs)): ?>
        <div class="empty-state">
            <h3 class="empty-state-title">Belum Ada Riwayat Tidur</h3>
            <p class="empty-state-text">Mulai catat jam tidur dan jam bangun Anda pada formulir di atas untuk memantau kualitas istirahat.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Tidur &ndash; Bangun</th>
                        <th>Durasi</th>
                        <th>Kategori</th>
                        <th>Kualitas</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $row):
                        $cat = sleep_category((int)$row['duration_minutes']);
                    ?>
                        <tr>
                            <td><strong><?= e(format_date_id($row['sleep_date'])) ?></strong></td>
                            <td><?= e(substr($row['bed_time'], 0, 5)) ?> &ndash; <?= e(substr($row['wake_time'], 0, 5)) ?></td>
                            <td><?= e(format_duration_hours_minutes((int)$row['duration_minutes'])) ?></td>
                            <td><span class="badge <?= e($cat['badge']) ?>"><?= e($cat['label']) ?></span></td>
                            <td><?= (int)$row['quality'] ?> / 5</td>
                            <td><?= e($row['notes'] ?: '-') ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="sleep.php?edit=<?= (int)$row['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <form method="POST" action="sleep.php" class="inline-form" onsubmit="return confirm('Hapus catatan tidur tanggal <?= e(format_date_id($row['sleep_date'])) ?>?');">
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
