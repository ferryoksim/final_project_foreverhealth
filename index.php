<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user($conn);

// Ambil 3 artikel edukasi terbaru untuk pratinjau di landing page
$latestArticles = [];
try {
    $stmt = $conn->prepare('SELECT id, title, category, summary, image, created_at FROM articles ORDER BY created_at DESC LIMIT 3');
    $stmt->execute();
    $latestArticles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Throwable $e) {
    $latestArticles = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> · Pemantau Kesehatan &amp; Kesejahteraan (SDGs 3)</title>
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="public-nav">
    <div class="public-container public-nav-inner">
        <a href="index.php" class="brand-link">
            <img src="img/logo.svg" alt="Logo Forever Health" class="brand-logo">
            <div>
                <span class="brand-name">Forever Health</span>
                <span class="brand-badge">SDGs 3</span>
            </div>
        </a>

        <nav style="display:flex; align-items:center; gap:0.75rem;">
            <?php if ($user): ?>
                <a href="dashboard.php" class="btn btn-primary btn-sm">Ke Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline btn-sm">Masuk</a>
                <a href="register.php" class="btn btn-primary btn-sm">Daftar Gratis</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<section class="hero-section">
    <div class="public-container hero-grid">
        <div>
            <span class="hero-eyebrow">Mendukung SDGs 3 · Target 3.4</span>
            <h1 class="hero-title">Bangun Kebiasaan Sehat Harian dalam <span>Satu Dashboard</span></h1>
            <p class="hero-desc">
                Forever Health membantu Anda mencatat pola tidur, langkah kaki, asupan kalori, detak jantung, dan latihan fisik secara konsisten guna mencegah penyakit tidak menular serta meningkatkan kesejahteraan fisik dan mental.
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:0.85rem;">
                <?php if ($user): ?>
                    <a href="dashboard.php" class="btn btn-primary">Buka Dashboard Saya</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary">Mulai Catat Kesehatan</a>
                    <a href="login.php" class="btn btn-outline">Sudah Punya Akun</a>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <img src="img/hero-health.svg" alt="Ilustrasi Dashboard Forever Health SDGs 3">
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="public-container">
        <div class="section-heading">
            <h2>Keterkaitan dengan SDGs 3 (Good Health and Well-being)</h2>
            <p>Target 3.4 berfokus pada pencegahan penyakit tidak menular (seperti obesitas, diabetes, dan penyakit jantung) serta promosi kesehatan mental melalui kesadaran gaya hidup sehari-hari.</p>
        </div>

        <div class="grid-3">
            <div class="card">
                <span class="badge badge-teal" style="margin-bottom:0.65rem;">01 · Tidur &amp; Pemulihan</span>
                <h3 class="card-title">Tracker Jam &amp; Kualitas Tidur</h3>
                <p class="card-subtitle">Hitung durasi tidur otomatis termasuk yang melewati tengah malam, pantau kategori tidur dewasa, dan evaluasi rata-rata 7 hari terakhir.</p>
            </div>

            <div class="card">
                <span class="badge badge-success" style="margin-bottom:0.65rem;">02 · Aktivitas Fisik</span>
                <h3 class="card-title">Target Langkah &amp; Latihan MET</h3>
                <p class="card-subtitle">Tetapkan target langkah harian, pantau estimasi jarak dan kalori, serta hitung kalori terbakar latihan fisik berbasis nilai MET dan berat badan Anda.</p>
            </div>

            <div class="card">
                <span class="badge badge-info" style="margin-bottom:0.65rem;">03 · Nutrisi &amp; Jantung</span>
                <h3 class="card-title">Kalkulator BMR/TDEE &amp; Detak Jantung</h3>
                <p class="card-subtitle">Hitung kebutuhan kalori harian dengan rumus Mifflin-St Jeor, catat asupan makan, dan klasifikasikan zona detak jantung saat istirahat maupun olahraga.</p>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($latestArticles)): ?>
<section class="landing-section" style="background: var(--surface); border-top:1px solid var(--border); border-bottom:1px solid var(--border);">
    <div class="public-container">
        <div class="section-heading">
            <h2>Artikel Edukasi Kesehatan Terbaru</h2>
            <p>Baca ringkasan edukatif seputar gizi seimbang, kualitas tidur, kesehatan jantung, dan manajemen stres.</p>
        </div>

        <div class="grid-3">
            <?php foreach ($latestArticles as $art): ?>
                <article class="article-card">
                    <?php if (!empty($art['image']) && file_exists(UPLOAD_ARTICLES_DIR . '/' . $art['image'])): ?>
                        <img src="uploads/articles/<?= e($art['image']) ?>" alt="<?= e($art['title']) ?>" class="article-thumb">
                    <?php else: ?>
                        <div class="article-thumb-placeholder">
                            <strong><?= e(label_article_category($art['category'])) ?></strong>
                            <span style="font-size:0.82rem; opacity:0.9; margin-top:0.25rem;">Edukasi Forever Health</span>
                        </div>
                    <?php endif; ?>

                    <div class="article-body">
                        <div><span class="badge badge-teal"><?= e(label_article_category($art['category'])) ?></span></div>
                        <h3 class="article-title"><?= e($art['title']) ?></h3>
                        <p class="article-summary"><?= e($art['summary']) ?></p>
                        <div class="article-meta">
                            <span><?= e(format_date_id($art['created_at'])) ?></span>
                            <a href="<?= $user ? 'article-detail.php?id=' . (int)$art['id'] : 'login.php' ?>" style="font-weight:600;">Baca &rarr;</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<footer class="app-footer">
    <div class="public-container">
        <p class="disclaimer-text">
            <strong>Disclaimer Medis:</strong> Informasi pada website ini bersifat edukatif dan bukan pengganti saran, diagnosis, atau perawatan medis. Konsultasikan dengan tenaga kesehatan untuk kondisi tertentu.
        </p>
        <p class="footer-meta">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Final Project Website Health &amp; Wellbeing Tracker (SDGs 3)</p>
    </div>
</footer>

</body>
</html>
