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
        redirect('steps.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_target') {
        $newTarget = filter_input(INPUT_POST, 'step_target', FILTER_VALIDATE_INT);
        if ($newTarget === false || $newTarget === null || $newTarget < 100 || $newTarget > 100000) {
            flash_set('error', 'Target langkah harus berupa bilangan bulat antara 100 sampai 100.000.');
            redirect('steps.php');
        }

        $stmt = $conn->prepare('UPDATE user_goals SET step_target = ? WHERE user_id = ?');
        $stmt->bind_param('ii', $newTarget, $userId);
        $stmt->execute();
        $stmt->close();

        flash_set('success', 'Target langkah harian berhasil diperbarui menjadi ' . number_format($newTarget, 0, ',', '.') . ' langkah.');
        redirect('steps.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM step_logs WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $id, $userId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected > 0) {
                flash_set('success', 'Catatan langkah berhasil dihapus.');
            } else {
                flash_set('error', 'Data tidak ditemukan.');
            }
        }
        redirect('steps.php');
    }

    if ($action === 'save') {
        $logDate = trim((string)($_POST['log_date'] ?? ''));
        $steps = filter_input(INPUT_POST, 'steps', FILTER_VALIDATE_INT);

        if (!is_valid_past_or_today_date($logDate)) {
            flash_set('error', 'Tanggal langkah tidak valid atau tidak boleh di masa depan.');
            redirect('steps.php');
        }

        if ($steps === false || $steps === null || $steps < 0 || $steps > 100000) {
            flash_set('error', 'Jumlah langkah harus bilangan bulat antara 0 sampai 100.000.');
            redirect('steps.php');
        }

        // Satu catatan per tanggal per user: input ulang di tanggal sama menjadi update
        $chk = $conn->prepare('SELECT id FROM step_logs WHERE user_id = ? AND log_date = ? LIMIT 1');
        $chk->bind_param('is', $userId, $logDate);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();
        $chk->close();

        if ($existing) {
            $existingId = (int)$existing['id'];
            $stmt = $conn->prepare('UPDATE step_logs SET steps = ? WHERE id = ? AND user_id = ?');
            $stmt->bind_param('iii', $steps, $existingId, $userId);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Jumlah langkah tanggal ' . format_date_id($logDate) . ' berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare('INSERT INTO step_logs (user_id, log_date, steps) VALUES (?, ?, ?)');
            $stmt->bind_param('isi', $userId, $logDate, $steps);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Catatan langkah harian berhasil disimpan.');
        }

        redirect('steps.php');
    }
}

$stepTarget = max(1, (int)($goals['step_target'] ?? 8000));

// Langkah hari ini
$stmt = $conn->prepare('SELECT steps FROM step_logs WHERE user_id = ? AND log_date = ? LIMIT 1');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$todayRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

$todaySteps = (int)($todayRow['steps'] ?? 0);
$todayPct = min(100, (int)round(($todaySteps / $stepTarget) * 100));
$estDistanceKm = round($todaySteps * 0.0007, 2);
$estCalories = (int)round($todaySteps * 0.04);

// Edit prefill jika klik Ubah pada riwayat
$editRecord = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, log_date, steps FROM step_logs WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $editId, $userId);
        $stmt->execute();
        $editRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Semua riwayat langkah
$stmt = $conn->prepare('SELECT id, log_date, steps FROM step_logs WHERE user_id = ? ORDER BY log_date DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Target Langkah Harian';
require __DIR__ . '/includes/header.php';
?>

<!-- Ringkasan Progres Hari Ini -->
<section class="stat-grid">
    <div class="stat-card" style="grid-column: span 2;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap;">
            <div>
                <div class="stat-label">Progres Langkah Hari Ini (<?= e(format_date_id($today)) ?>)</div>
                <div class="stat-value"><?= number_format($todaySteps, 0, ',', '.') ?> <span class="stat-unit">/ <?= number_format($stepTarget, 0, ',', '.') ?> langkah</span></div>
            </div>
            <?php if ($todaySteps >= $stepTarget): ?>
                <span class="badge badge-success">Target Tercapai!</span>
            <?php else: ?>
                <span class="badge badge-warning">Belum Tercapai (kurang <?= number_format($stepTarget - $todaySteps, 0, ',', '.') ?>)</span>
            <?php endif; ?>
        </div>

        <div class="progress-wrap">
            <div class="progress-bar" style="height:12px;">
                <div class="progress-fill" style="width: <?= $todayPct ?>%;"></div>
            </div>
            <div class="progress-caption">
                <span><?= $todayPct ?>% dari target harian</span>
                <span>Estimasi jarak: <strong><?= number_format($estDistanceKm, 2, ',', '.') ?> km</strong> · Estimasi kalori: <strong>~<?= number_format($estCalories, 0, ',', '.') ?> kkal</strong></span>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Atur Target Langkah Harian</div>
        <form method="POST" action="steps.php" style="margin-top:0.35rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_target">
            <div class="form-group" style="margin-bottom:0.6rem;">
                <input type="number" name="step_target" class="form-control" min="100" max="100000" value="<?= $stepTarget ?>" required aria-label="Target Langkah Harian">
            </div>
            <button type="submit" class="btn btn-secondary btn-sm btn-block">Simpan Target</button>
        </form>
    </div>
</section>

<!-- Form Input Langkah -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $editRecord ? 'Ubah Catatan Langkah' : 'Catat Langkah Harian' ?></h2>
            <p class="card-subtitle">Satu catatan per tanggal. Jika Anda menginput ulang di tanggal yang sama, jumlah langkah pada tanggal tersebut akan diperbarui.</p>
        </div>
        <?php if ($editRecord): ?>
            <a href="steps.php" class="btn btn-outline btn-sm">Batal Ubah</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="steps.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">

        <div class="form-grid">
            <div class="form-group">
                <label for="stepDate">Tanggal</label>
                <input type="date" id="stepDate" name="log_date" class="form-control" max="<?= e($today) ?>" value="<?= e($editRecord['log_date'] ?? $today) ?>" required>
            </div>

            <div class="form-group">
                <label for="stepCount">Jumlah Langkah (0 – 100.000)</label>
                <input type="number" id="stepCount" name="steps" class="form-control" min="0" max="100000" value="<?= e((string)($editRecord['steps'] ?? '')) ?>" placeholder="Contoh: 8500" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editRecord ? 'Simpan Perubahan' : 'Simpan Langkah' ?></button>
        </div>
    </form>
</section>

<!-- Riwayat Langkah -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Langkah Harian</h2>
            <p class="card-subtitle">Estimasi jarak dihitung dengan rumus langkah &times; 0,0007 km dan kalori &times; 0,04 kkal</p>
        </div>
    </div>

    <?php if (empty($logs)): ?>
        <div class="empty-state">
            <h3 class="empty-state-title">Belum Ada Riwayat Langkah</h3>
            <p class="empty-state-text">Catat jumlah langkah harian Anda untuk melihat pencapaian target dan estimasi jarak tempuh.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jumlah Langkah</th>
                        <th>Status Target (<?= number_format($stepTarget, 0, ',', '.') ?>)</th>
                        <th>Est. Jarak</th>
                        <th>Est. Kalori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $row):
                        $st = (int)$row['steps'];
                        $achieved = $st >= $stepTarget;
                        $dist = round($st * 0.0007, 2);
                        $cal = (int)round($st * 0.04);
                    ?>
                        <tr>
                            <td><strong><?= e(format_date_id($row['log_date'])) ?></strong></td>
                            <td><?= number_format($st, 0, ',', '.') ?> langkah</td>
                            <td>
                                <?php if ($achieved): ?>
                                    <span class="badge badge-success">Tercapai</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Belum Tercapai</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($dist, 2, ',', '.') ?> km</td>
                            <td>~<?= number_format($cal, 0, ',', '.') ?> kkal</td>
                            <td>
                                <div class="table-actions">
                                    <a href="steps.php?edit=<?= (int)$row['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <form method="POST" action="steps.php" class="inline-form" onsubmit="return confirm('Hapus catatan langkah tanggal <?= e(format_date_id($row['log_date'])) ?>?');">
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
