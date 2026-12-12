<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);
$userId = (int)$currentUser['id'];
$userAge = calculate_age($currentUser['birth_date'] ?? null);
$nowLocalInput = date('Y-m-d\TH:i');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid.');
        redirect('heart-rate.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM heart_rate_logs WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected > 0) {
                flash_set('success', 'Catatan detak jantung berhasil dihapus.');
            } else {
                flash_set('error', 'Data tidak ditemukan.');
            }
        }
        redirect('heart-rate.php');
    }

    if ($action === 'save') {
        $editId = (int)($_POST['id'] ?? 0);
        $measuredInput = trim((string)($_POST['measured_at'] ?? ''));
        $bpm = filter_input(INPUT_POST, 'bpm', FILTER_VALIDATE_INT);
        $condition = trim((string)($_POST['condition_type'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        $errors = [];
        $parsedMeasured = parse_valid_past_or_now_datetime($measuredInput);

        if ($parsedMeasured === null) {
            $errors[] = 'Waktu pengukuran tidak valid atau tidak boleh di masa depan.';
        }
        if ($bpm === false || $bpm === null || $bpm < 30 || $bpm > 220) {
            $errors[] = 'Detak jantung harus berupa angka antara 30 sampai 220 bpm.';
        }
        if (!in_array($condition, ['resting', 'active', 'post_workout'], true)) {
            $errors[] = 'Kondisi pengukuran tidak valid.';
        }
        if (mb_strlen($notes) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if (!empty($errors)) {
            flash_set('error', implode(' ', $errors));
            redirect($editId > 0 ? 'heart-rate.php?edit=' . $editId : 'heart-rate.php');
        }

        $notesVal = $notes !== '' ? $notes : null;

        if ($editId > 0) {
            $stmt = $conn->prepare('UPDATE heart_rate_logs SET measured_at = ?, bpm = ?, condition_type = ?, notes = ? WHERE id = ? AND user_id = ?');
            $stmt->bind_param('sissii', $parsedMeasured, $bpm, $condition, $notesVal, $editId, $userId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Catatan detak jantung berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare('INSERT INTO heart_rate_logs (user_id, measured_at, bpm, condition_type, notes) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('isiss', $userId, $parsedMeasured, $bpm, $condition, $notesVal);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Catatan detak jantung berhasil disimpan.');
        }

        redirect('heart-rate.php');
    }
}

// Edit record jika ada
$editRecord = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, measured_at, bpm, condition_type, notes FROM heart_rate_logs WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $editId, $userId);
        $stmt->execute();
        $editRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Rata-rata detak istirahat 7 hari terakhir
$sevenDaysAgoDt = date('Y-m-d 00:00:00', strtotime('-6 days'));
$stmt = $conn->prepare('SELECT AVG(bpm) AS avg_rest, COUNT(*) AS cnt FROM heart_rate_logs WHERE user_id = ? AND condition_type = "resting" AND measured_at >= ?');
$stmt->bind_param('is', $userId, $sevenDaysAgoDt);
$stmt->execute();
$restAvgRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

$avgRestingBpm = $restAvgRow['avg_rest'] !== null ? (int)round((float)$restAvgRow['avg_rest']) : null;

// Riwayat detak jantung
$stmt = $conn->prepare('SELECT id, measured_at, bpm, condition_type, notes FROM heart_rate_logs WHERE user_id = ? ORDER BY measured_at DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$latestLog = $logs[0] ?? null;

// Data grafik 10 pengukuran terbaru (urut kronologis)
$chartLogs = array_reverse(array_slice($logs, 0, 10));
$hrChartPayload = [
    'labels' => array_map(fn($r) => date('d/m H:i', strtotime($r['measured_at'])), $chartLogs),
    'values' => array_map(fn($r) => (int)$r['bpm'], $chartLogs),
];

$pageTitle = 'Tracker Detak Jantung';
$extraScripts = ['assets/vendor/chart.min.js', 'script/charts.js'];
require __DIR__ . '/includes/header.php';
?>

<!-- Ringkasan Detak Jantung -->
<section class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Pengukuran Terakhir</div>
        <?php if ($latestLog):
            $lbl = hr_label((int)$latestLog['bpm'], $latestLog['condition_type'], $userAge);
        ?>
            <div class="stat-value"><?= (int)$latestLog['bpm'] ?> <span class="stat-unit">bpm</span></div>
            <span class="badge <?= e($lbl['badge']) ?>"><?= e($lbl['label']) ?></span>
            <div class="stat-meta"><?= e(label_hr_condition($latestLog['condition_type'])) ?> · <?= e(date('d M Y H:i', strtotime($latestLog['measured_at']))) ?></div>
        <?php else: ?>
            <div class="stat-value">-</div>
            <div class="stat-meta">Belum ada catatan detak jantung.</div>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <div class="stat-label">Rata-rata Istirahat (7 Hari)</div>
        <?php if ($avgRestingBpm !== null):
            $restLbl = hr_label($avgRestingBpm, 'resting', $userAge);
        ?>
            <div class="stat-value"><?= $avgRestingBpm ?> <span class="stat-unit">bpm</span></div>
            <span class="badge <?= e($restLbl['badge']) ?>"><?= e($restLbl['label']) ?></span>
            <div class="stat-meta">Normal istirahat dewasa: 60–100 bpm</div>
        <?php else: ?>
            <div class="stat-value">-</div>
            <div class="stat-meta">Belum ada pengukuran kondisi istirahat 7 hari terakhir.</div>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <div class="stat-label">Estimasi Detak Maksimum (HRmax)</div>
        <?php $effAge = $userAge ?? 25; ?>
        <div class="stat-value"><?= 220 - $effAge ?> <span class="stat-unit">bpm</span></div>
        <div class="stat-meta">Rumus 220 &minus; usia (<?= $effAge ?> thn<?= $userAge === null ? ', default' : '' ?>)</div>
    </div>
</section>

<!-- Grafik BPM Terbaru -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Grafik Tren Detak Jantung Terbaru</h2>
            <p class="card-subtitle">Menampilkan hingga 10 pengukuran terakhir dalam denyut per menit (bpm)</p>
        </div>
    </div>
    <div class="chart-box" style="height:230px;">
        <canvas id="heartRateChart"></canvas>
    </div>
</section>

<!-- Form Tambah / Ubah -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $editRecord ? 'Ubah Catatan Detak Jantung' : 'Catat Detak Jantung Baru' ?></h2>
            <p class="card-subtitle">Masukkan hasil pengukuran manual dalam satuan bpm (30 – 220 bpm).</p>
        </div>
        <?php if ($editRecord): ?>
            <a href="heart-rate.php" class="btn btn-outline btn-sm">Batal Ubah</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="heart-rate.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editRecord['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="hrMeasuredAt">Tanggal &amp; Waktu Pengukuran</label>
                <input type="datetime-local" id="hrMeasuredAt" name="measured_at" class="form-control" max="<?= e($nowLocalInput) ?>" value="<?= e(isset($editRecord['measured_at']) ? date('Y-m-d\TH:i', strtotime($editRecord['measured_at'])) : $nowLocalInput) ?>" required>
            </div>

            <div class="form-group">
                <label for="hrBpm">Detak Jantung (bpm)</label>
                <input type="number" id="hrBpm" name="bpm" class="form-control" min="30" max="220" value="<?= e((string)($editRecord['bpm'] ?? '')) ?>" placeholder="Contoh: 74" required>
            </div>

            <div class="form-group">
                <label for="hrCondition">Kondisi Pengukuran</label>
                <select id="hrCondition" name="condition_type" class="form-control" required>
                    <?php
                    $conditions = ['resting' => 'Istirahat', 'active' => 'Aktif', 'post_workout' => 'Setelah Olahraga'];
                    $selCond = $editRecord['condition_type'] ?? 'resting';
                    foreach ($conditions as $k => $v):
                    ?>
                        <option value="<?= e($k) ?>" <?= $selCond === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="hrNotes">Catatan (Opsional)</label>
            <input type="text" id="hrNotes" name="notes" class="form-control" maxlength="255" value="<?= e($editRecord['notes'] ?? '') ?>" placeholder="Misal: Diukur pagi hari setelah bangun tidur">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Catatan' ?></button>
        </div>
    </form>

    <div class="disclaimer-box">
        <strong>Perhatian:</strong> Fitur pencatat detak jantung ini bukan alat medis dan tidak digunakan untuk diagnosis gangguan kardiovaskular. Segera hubungi tenaga medis apabila Anda mengalami nyeri dada, sesak napas, atau pusing berat.
    </div>
</section>

<!-- Tabel Riwayat -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Pengukuran Detak Jantung</h2>
            <p class="card-subtitle">Total <?= count($logs) ?> pengukuran tersimpan</p>
        </div>
    </div>

    <?php if (empty($logs)): ?>
        <div class="empty-state">
            <h3 class="empty-state-title">Belum Ada Riwayat Detak Jantung</h3>
            <p class="empty-state-text">Catat hasil pengukuran denyut nadi Anda pada formulir di atas.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu Pengukuran</th>
                        <th>BPM</th>
                        <th>Kondisi</th>
                        <th>Kategori / Zona</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $row):
                        $lbl = hr_label((int)$row['bpm'], $row['condition_type'], $userAge);
                    ?>
                        <tr>
                            <td><strong><?= e(date('d M Y, H:i', strtotime($row['measured_at']))) ?></strong></td>
                            <td><strong><?= (int)$row['bpm'] ?></strong> bpm</td>
                            <td><?= e(label_hr_condition($row['condition_type'])) ?></td>
                            <td><span class="badge <?= e($lbl['badge']) ?>"><?= e($lbl['label']) ?></span></td>
                            <td><?= e($row['notes'] ?: '-') ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="heart-rate.php?edit=<?= (int)$row['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <form method="POST" action="heart-rate.php" class="inline-form" onsubmit="return confirm('Hapus catatan detak jantung ini?');">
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

<script>
window.FH_HR_CHART = <?= json_encode($hrChartPayload, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
