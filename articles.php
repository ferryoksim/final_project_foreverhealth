<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_login($conn);

$allowedCategories = ['gizi', 'tidur', 'olahraga', 'jantung', 'mental', 'gaya_hidup'];
$selectedCategory = trim((string)($_GET['category'] ?? ''));
if (!in_array($selectedCategory, $allowedCategories, true)) {
    $selectedCategory = '';
}
$searchQuery = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT a.id, a.title, a.category, a.summary, a.image, a.source, a.created_at, u.name AS author_name
        FROM articles a
        JOIN users u ON u.id = a.author_id
        WHERE 1=1';
$types = '';
$params = [];

if ($selectedCategory !== '') {
    $sql .= ' AND a.category = ?';
    $types .= 's';
    $params[] = $selectedCategory;
}

if ($searchQuery !== '') {
    $sql .= ' AND a.title LIKE ?';
    $types .= 's';
    $params[] = '%' . $searchQuery . '%';
}

$sql .= ' ORDER BY a.created_at DESC, a.id DESC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Artikel Edukasi Kesehatan';
require __DIR__ . '/includes/header.php';
?>

<!-- Filter Kategori & Pencarian Judul -->
<section class="card" style="padding:1.15rem 1.4rem;">
    <form method="GET" action="articles.php" style="display:flex; gap:0.85rem; flex-wrap:wrap; align-items:flex-end;">
        <div class="form-group" style="margin-bottom:0; min-width:200px;">
            <label for="artCategory">Kategori Edukasi</label>
            <select id="artCategory" name="category" class="form-control">
                <option value="">Semua Kategori</option>
                <?php foreach ($allowedCategories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>><?= e(label_article_category($cat)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0; flex:1; min-width:220px;">
            <label for="artSearch">Cari Judul Artikel</label>
            <input type="search" id="artSearch" name="q" class="form-control" value="<?= e($searchQuery) ?>" placeholder="Ketik kata kunci judul artikel...">
        </div>

        <div style="display:flex; gap:0.55rem;">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($selectedCategory !== '' || $searchQuery !== ''): ?>
                <a href="articles.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
            <?php if (($currentUser['role'] ?? 'user') === 'admin'): ?>
                <a href="admin-articles.php" class="btn btn-secondary">+ Kelola Artikel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php if (empty($articles)): ?>
    <div class="card">
        <div class="empty-state">
            <h3 class="empty-state-title">Artikel Tidak Ditemukan</h3>
            <p class="empty-state-text">Tidak ada artikel edukasi yang cocok dengan filter kategori atau kata kunci pencarian Anda.</p>
            <a href="articles.php" class="btn btn-outline btn-sm">Tampilkan Semua Artikel</a>
        </div>
    </div>
<?php else: ?>
    <section class="grid-3">
        <?php foreach ($articles as $art): ?>
            <article class="article-card">
                <?php if (!empty($art['image']) && file_exists(UPLOAD_ARTICLES_DIR . '/' . $art['image'])): ?>
                    <img src="uploads/articles/<?= e($art['image']) ?>" alt="<?= e($art['title']) ?>" class="article-thumb">
                <?php else: ?>
                    <div class="article-thumb-placeholder">
                        <strong><?= e(label_article_category($art['category'])) ?></strong>
                        <span style="font-size:0.8rem; opacity:0.9; margin-top:0.25rem;">SDGs 3 · Edukasi Kesehatan</span>
                    </div>
                <?php endif; ?>

                <div class="article-body">
                    <div><span class="badge badge-orange"><?= e(label_article_category($art['category'])) ?></span></div>
                    <h2 class="article-title"><?= e($art['title']) ?></h2>
                    <p class="article-summary"><?= e($art['summary']) ?></p>
                    <div class="article-meta">
                        <span><?= e(format_date_id($art['created_at'])) ?></span>
                        <a href="article-detail.php?id=<?= (int)$art['id'] ?>" style="font-weight:700;">Baca Selengkapnya &rarr;</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
