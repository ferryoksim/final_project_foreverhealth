<?php
declare(strict_types=1);

/**
 * Escape HTML output untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect aman ke URL tujuan.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Set pesan flash satu kali pakai.
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus semua pesan flash.
 */
function flash_get(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Generate atau ambil CSRF token sesi aktif.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render input hidden CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifikasi CSRF token dari request POST.
 */
function csrf_verify(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validasi format tanggal YYYY-MM-DD dan tidak boleh di masa depan.
 */
function is_valid_past_or_today_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        return false;
    }
    $today = new DateTime('today');
    return $dt <= $today;
}

/**
 * Validasi format datetime HTML (YYYY-MM-DDTHH:MM atau YYYY-MM-DD HH:MM:SS) dan tidak di masa depan.
 */
function parse_valid_past_or_now_datetime(string $input): ?string
{
    $normalized = str_replace('T', ' ', trim($input));
    if (strlen($normalized) === 16) {
        $normalized .= ':00';
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $normalized);
    if (!$dt || $dt->format('Y-m-d H:i:s') !== $normalized) {
        return null;
    }
    $now = new DateTime('now');
    if ($dt > $now) {
        return null;
    }
    return $dt->format('Y-m-d H:i:s');
}

/**
 * Hitung usia dalam tahun dari tanggal lahir.
 */
function calculate_age(?string $birthDate): ?int
{
    if (empty($birthDate)) {
        return null;
    }
    $dob = DateTime::createFromFormat('Y-m-d', $birthDate);
    if (!$dob) {
        return null;
    }
    $today = new DateTime('today');
    if ($dob > $today) {
        return null;
    }
    return (int)$dob->diff($today)->y;
}

/**
 * Hitung BMI dan kategorinya sesuai aturan PRD Bagian 8.
 */
function calc_bmi(float $weightKg, float $heightCm): array
{
    if ($heightCm <= 0 || $weightKg <= 0) {
        return ['bmi' => 0.0, 'category' => '-', 'badge' => 'badge-neutral'];
    }
    $heightM = $heightCm / 100.0;
    $bmi = $weightKg / ($heightM * $heightM);

    if ($bmi < 18.5) {
        $category = 'Kurus';
        $badge = 'badge-info';
    } elseif ($bmi < 25.0) {
        $category = 'Normal';
        $badge = 'badge-success';
    } elseif ($bmi < 30.0) {
        $category = 'Kelebihan Berat';
        $badge = 'badge-warning';
    } else {
        $category = 'Obesitas';
        $badge = 'badge-danger';
    }

    return [
        'bmi'      => round($bmi, 1),
        'category' => $category,
        'badge'    => $badge,
    ];
}

/**
 * Hitung BMR menggunakan rumus Mifflin-St Jeor (PRD Bagian 8).
 */
function calc_bmr(string $gender, float $weightKg, float $heightCm, int $age): float
{
    $base = (10.0 * $weightKg) + (6.25 * $heightCm) - (5.0 * $age);
    if ($gender === 'male') {
        return round($base + 5.0, 1);
    }
    return round($base - 161.0, 1);
}

/**
 * Hitung TDEE berdasarkan BMR dan level aktivitas (PRD Bagian 8).
 */
function calc_tdee(float $bmr, string $activityLevel): float
{
    $factors = [
        'sedentary'   => 1.2,
        'light'       => 1.375,
        'moderate'    => 1.55,
        'active'      => 1.725,
        'very_active' => 1.9,
    ];
    $factor = $factors[$activityLevel] ?? 1.2;
    return round($bmr * $factor, 1);
}

/**
 * Hitung target kalori harian berdasarkan tujuan dan batas aman 1.200 kkal.
 */
function calc_calorie_goal(float $tdee, string $goal): array
{
    $raw = match ($goal) {
        'lose'  => $tdee - 500.0,
        'gain'  => $tdee + 500.0,
        default => $tdee,
    };

    $warning = null;
    if ($raw < 1200.0) {
        $target = 1200;
        $warning = 'Hasil perhitungan berada di bawah batas aman 1.200 kkal, sehingga target disesuaikan menjadi 1.200 kkal/hari.';
    } else {
        $target = (int)round($raw);
    }

    return [
        'target'  => $target,
        'raw'     => (int)round($raw),
        'warning' => $warning,
    ];
}

/**
 * Hitung kalori terbakar dari latihan menggunakan nilai MET (PRD Bagian 8).
 */
function calc_workout_calories(string $workoutType, float $weightKg, int $durationMinutes): int
{
    $metValues = [
        'walking'   => 3.5,
        'running'   => 8.0,
        'cycling'   => 7.5,
        'swimming'  => 6.0,
        'jump_rope' => 10.0,
        'gym'       => 5.0,
        'yoga'      => 2.5,
        'other'     => 4.0,
    ];
    $met = $metValues[$workoutType] ?? 4.0;
    $hours = $durationMinutes / 60.0;
    return (int)round($met * $weightKg * $hours);
}

/**
 * Hitung durasi tidur dalam menit (mendukung melewati tengah malam).
 */
function calc_sleep_duration_minutes(string $bedTime, string $wakeTime): int
{
    $bedParts = explode(':', $bedTime);
    $wakeParts = explode(':', $wakeTime);
    $bedMins = ((int)$bedParts[0] * 60) + (int)$bedParts[1];
    $wakeMins = ((int)$wakeParts[0] * 60) + (int)$wakeParts[1];

    if ($wakeMins <= $bedMins) {
        $wakeMins += 24 * 60;
    }
    return $wakeMins - $bedMins;
}

/**
 * Format menit menjadi teks jam & menit (mis. 7 jam 30 mnt).
 */
function format_duration_hours_minutes(int $minutes): string
{
    $hrs = intdiv($minutes, 60);
    $mins = $minutes % 60;
    if ($mins === 0) {
        return $hrs . ' jam';
    }
    return $hrs . ' jam ' . $mins . ' mnt';
}

/**
 * Kategori durasi tidur dewasa (PRD Bagian 8).
 */
function sleep_category(int $durationMinutes): array
{
    $hours = $durationMinutes / 60.0;
    if ($hours < 6.0) {
        return ['label' => 'Kurang', 'badge' => 'badge-danger'];
    }
    if ($hours < 7.0) {
        return ['label' => 'Cukup', 'badge' => 'badge-warning'];
    }
    if ($hours <= 9.0) {
        return ['label' => 'Ideal', 'badge' => 'badge-success'];
    }
    return ['label' => 'Berlebih', 'badge' => 'badge-info'];
}

/**
 * Klasifikasi detak jantung berdasarkan kondisi dan usia (PRD Bagian 8).
 */
function hr_label(int $bpm, string $condition, ?int $age = null): array
{
    if ($condition === 'resting') {
        if ($bpm < 60) {
            return ['label' => 'Rendah (bisa normal pada orang terlatih)', 'badge' => 'badge-info'];
        }
        if ($bpm <= 100) {
            return ['label' => 'Normal', 'badge' => 'badge-success'];
        }
        return ['label' => 'Tinggi', 'badge' => 'badge-danger'];
    }

    $effectiveAge = ($age !== null && $age >= 10 && $age <= 100) ? $age : 25;
    $maxHr = 220 - $effectiveAge;
    $pct = ($bpm / $maxHr) * 100.0;
    $pctText = round($pct) . '% HRmax';

    if ($pct < 60.0) {
        return ['label' => 'Ringan Sekali (' . $pctText . ')', 'badge' => 'badge-info'];
    }
    if ($pct < 70.0) {
        return ['label' => 'Ringan (' . $pctText . ')', 'badge' => 'badge-success'];
    }
    if ($pct < 80.0) {
        return ['label' => 'Sedang (' . $pctText . ')', 'badge' => 'badge-orange'];
    }
    if ($pct <= 90.0) {
        return ['label' => 'Berat (' . $pctText . ')', 'badge' => 'badge-warning'];
    }
    return ['label' => 'Maksimal (' . $pctText . ')', 'badge' => 'badge-danger'];
}

/**
 * Label bahasa Indonesia untuk enum sistem.
 */
function label_activity_level(string $level): string
{
    return match ($level) {
        'sedentary'   => 'Sedentary (Minim gerak)',
        'light'       => 'Ringan (Olahraga 1–3x/minggu)',
        'moderate'    => 'Sedang (Olahraga 3–5x/minggu)',
        'active'      => 'Aktif (Olahraga 6–7x/minggu)',
        'very_active' => 'Sangat Aktif (Fisik berat harian)',
        default       => 'Sedentary',
    };
}

function label_meal_type(string $type): string
{
    return match ($type) {
        'breakfast' => 'Sarapan',
        'lunch'     => 'Makan Siang',
        'dinner'    => 'Makan Malam',
        'snack'     => 'Camilan',
        default     => $type,
    };
}

function label_workout_type(string $type): string
{
    return match ($type) {
        'walking'   => 'Jalan Kaki',
        'running'   => 'Lari',
        'cycling'   => 'Bersepeda',
        'swimming'  => 'Berenang',
        'jump_rope' => 'Lompat Tali',
        'gym'       => 'Gym / Angkat Beban',
        'yoga'      => 'Yoga',
        'other'     => 'Lainnya',
        default     => $type,
    };
}

function label_hr_condition(string $condition): string
{
    return match ($condition) {
        'resting'      => 'Istirahat',
        'active'       => 'Aktif',
        'post_workout' => 'Setelah Olahraga',
        default        => $condition,
    };
}

function label_article_category(string $category): string
{
    return match ($category) {
        'gizi'       => 'Gizi',
        'tidur'      => 'Tidur',
        'olahraga'   => 'Olahraga',
        'jantung'    => 'Kesehatan Jantung',
        'mental'     => 'Kesehatan Mental',
        'gaya_hidup' => 'Gaya Hidup',
        default      => $category,
    };
}

/**
 * Format tanggal bahasa Indonesia ringkas (mis. 05 Des 2026).
 */
function format_date_id(string $dateStr): string
{
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($dateStr);
    if (!$ts) {
        return $dateStr;
    }
    $d = date('d', $ts);
    $m = $months[(int)date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    return "$d $m $y";
}

/**
 * Upload gambar aman (jpg, jpeg, png, webp, maks 2MB, cek MIME finfo, rename acak).
 */
function handle_image_upload(array $file, string $targetDir): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah berkas gambar.'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Tipe MIME gambar tidak valid.'];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $safeExt = $allowedMimes[$mime];
    $newFilename = bin2hex(random_bytes(16)) . '.' . $safeExt;
    $destination = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan gambar ke direktori tujuan.'];
    }

    return ['ok' => true, 'filename' => $newFilename];
}

/**
 * Pastikan record user_goals selalu ada untuk user tertentu.
 */
function ensure_user_goals(mysqli $conn, int $userId): array
{
    $stmt = $conn->prepare('SELECT sleep_target_hours, step_target, calorie_target FROM user_goals WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) {
        return $res;
    }

    $ins = $conn->prepare('INSERT INTO user_goals (user_id, sleep_target_hours, step_target, calorie_target) VALUES (?, 8.0, 8000, 2000)');
    $ins->bind_param('i', $userId);
    $ins->execute();
    $ins->close();

    return [
        'sleep_target_hours' => 8.0,
        'step_target'        => 8000,
        'calorie_target'     => 2000,
    ];
}
