<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);

$articleId = (int)($_GET['id'] ?? 0);
if ($articleId <= 0) {
    flash_set('error', 'Artikel tidak ditemukan.');
    redirect('articles.php');
}

$stmt = $conn->prepare('SELECT a.id, a.title, a.category, a.summary, a.content, a.image, a.source, a.created_at, a.updated_at, u.name AS author_name
                        FROM articles a
                        JOIN users u ON u.id = a.author_id
                        WHERE a.id = ? LIMIT 1');
$stmt->bind_param('i', $articleId);
$stmt->execute();
$article = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$article) {
    flash_set('error', 'Artikel yang Anda cari tidak tersedia.');
    redirect('articles.php');
}

// Ambil 3 artikel terkait lainnya
$stmt = $conn->prepare('SELECT id, title, category, summary, created_at FROM articles WHERE id <> ? ORDER BY created_at DESC LIMIT 3');
$stmt->bind_param('i', $articleId);
$stmt->execute();
$relatedArticles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Detail Artikel Edukasi';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:1rem;">
    <a href="articles.php" class="btn btn-outline btn-sm">&larr; Kembali ke Daftar Artikel</a>
</div>

<article class="card" style="max-width:880px;">
    <div style="margin-bottom:0.85rem;">
        <span class="badge badge-teal"><?= e(label_article_category($article['category'])) ?></span>
    </div>

    <h1 style="margin:0 0 0.65rem; font-size:1.75rem; line-height:1.28;"><?= e($article['title']) ?></h1>

    <div style="font-size:0.84rem; color:var(--text-light); margin-bottom:1.25rem; display:flex; flex-wrap:wrap; gap:1rem;">
        <span>Penulis: <strong><?= e($article['author_name']) ?></strong></span>
        <span>Dipublikasikan: <?= e(format_date_id($article['created_at'])) ?></span>
        <?php if (!empty($article['source'])): ?>
            <span>Sumber: <em><?= e($article['source']) ?></em></span>
        <?php endif; ?>
    </div>

    <?php if (!empty($article['image']) && file_exists(UPLOAD_ARTICLES_DIR . '/' . $article['image'])): ?>
        <img src="uploads/articles/<?= e($article['image']) ?>" alt="<?= e($article['title']) ?>" style="width:100%; max-height:380px; object-fit:cover; border-radius:var(--radius-md); margin-bottom:1.35rem;">
    <?php endif; ?>

    <div style="background:var(--primary-soft); border-left:4px solid var(--primary); padding:0.9rem 1.1rem; border-radius:0 var(--radius-sm) var(--radius-sm) 0; margin-bottom:1.35rem; font-weight:500; color:var(--primary-dark);">
        <?= e($article['summary']) ?>
    </div>

    <div style="font-size:1rem; line-height:1.8; color:var(--text);">
        <?= nl2br(e($article['content'])) ?>
    </div>

    <div class="disclaimer-box" style="margin-top:1.75rem;">
        <strong>Disclaimer Medis:</strong> Informasi pada artikel ini bersifat edukatif dan bukan pengganti saran, diagnosis, atau perawatan medis. Konsultasikan dengan tenaga kesehatan untuk kondisi tertentu.
    </div>
</article>

<?php if (!empty($relatedArticles)): ?>
<section class="card" style="max-width:880px;">
    <h2 class="card-title" style="margin-bottom:1rem;">Baca Juga Artikel Lainnya</h2>
    <div class="grid-3">
        <?php foreach ($relatedArticles as $rel): ?>
            <div style="border:1px solid var(--border); border-radius:var(--radius-md); padding:1rem; background:var(--bg);">
                <span class="badge badge-teal" style="margin-bottom:0.45rem;"><?= e(label_article_category($rel['category'])) ?></span>
                <h3 style="margin:0 0 0.4rem; font-size:0.96rem;"><?= e($rel['title']) ?></h3>
                <p style="margin:0 0 0.7rem; font-size:0.82rem; color:var(--text-muted);"><?= e($rel['summary']) ?></p>
                <a href="article-detail.php?id=<?= (int)$rel['id'] ?>" style="font-size:0.83rem; font-weight:700;">Baca Artikel &rarr;</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
