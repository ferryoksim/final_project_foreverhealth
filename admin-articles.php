<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_admin($conn);
$adminId = (int)$currentUser['id'];
$allowedCategories = ['gizi', 'tidur', 'olahraga', 'jantung', 'mental', 'gaya_hidup'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Token keamanan tidak valid.');
        redirect('admin-articles.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('SELECT image FROM articles WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row) {
                $del = $conn->prepare('DELETE FROM articles WHERE id = ?');
                $del->bind_param('i', $id);
                $del->execute();
                $del->close();

                if (!empty($row['image'])) {
                    $imgPath = UPLOAD_ARTICLES_DIR . '/' . $row['image'];
                    if (is_file($imgPath)) {
                        @unlink($imgPath);
                    }
                }
                flash_set('success', 'Artikel berhasil dihapus.');
            } else {
                flash_set('error', 'Artikel tidak ditemukan.');
            }
        }
        redirect('admin-articles.php');
    }

    if ($action === 'save') {
        $editId = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $category = trim((string)($_POST['category'] ?? ''));
        $summary = trim((string)($_POST['summary'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $source = trim((string)($_POST['source'] ?? ''));

        $errors = [];

        if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 200) {
            $errors[] = 'Judul artikel harus terdiri dari 5 sampai 200 karakter.';
        }
        if (!in_array($category, $allowedCategories, true)) {
            $errors[] = 'Kategori artikel tidak valid.';
        }
        if ($summary === '' || mb_strlen($summary) > 300) {
            $errors[] = 'Ringkasan wajib diisi (maks. 300 karakter).';
        }
        if ($content === '' || mb_strlen($content) < 30) {
            $errors[] = 'Isi artikel minimal 30 karakter.';
        }
        if (mb_strlen($source) > 255) {
            $errors[] = 'Sumber maksimal 255 karakter.';
        }

        // Proses upload gambar sampul jika ada
        $uploadedFilename = null;
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = handle_image_upload($_FILES['image'], UPLOAD_ARTICLES_DIR);
            if (!$uploadRes['ok']) {
                $errors[] = $uploadRes['error'];
            } else {
                $uploadedFilename = $uploadRes['filename'];
            }
        }

        if (!empty($errors)) {
            if ($uploadedFilename !== null) {
                @unlink(UPLOAD_ARTICLES_DIR . '/' . $uploadedFilename);
            }
            flash_set('error', implode(' ', $errors));
            redirect($editId > 0 ? 'admin-articles.php?edit=' . $editId : 'admin-articles.php');
        }

        $sourceVal = $source !== '' ? $source : null;

        if ($editId > 0) {
            $stmt = $conn->prepare('SELECT image FROM articles WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $editId);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$existing) {
                if ($uploadedFilename !== null) {
                    @unlink(UPLOAD_ARTICLES_DIR . '/' . $uploadedFilename);
                }
                flash_set('error', 'Artikel tidak ditemukan.');
                redirect('admin-articles.php');
            }

            $finalImage = $existing['image'];
            if ($uploadedFilename !== null) {
                $finalImage = $uploadedFilename;
                if (!empty($existing['image'])) {
                    $oldPath = UPLOAD_ARTICLES_DIR . '/' . $existing['image'];
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            }

            $upd = $conn->prepare('UPDATE articles SET title = ?, category = ?, summary = ?, content = ?, image = ?, source = ? WHERE id = ?');
            $upd->bind_param('ssssssi', $title, $category, $summary, $content, $finalImage, $sourceVal, $editId);
            $upd->execute();
            $upd->close();

            flash_set('success', 'Artikel edukasi berhasil diperbarui.');
        } else {
            $ins = $conn->prepare('INSERT INTO articles (title, category, summary, content, image, source, author_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ins->bind_param('ssssssi', $title, $category, $summary, $content, $uploadedFilename, $sourceVal, $adminId);
            $ins->execute();
            $ins->close();

            flash_set('success', 'Artikel edukasi baru berhasil dipublikasikan.');
        }

        redirect('admin-articles.php');
    }
}

$editRecord = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, title, category, summary, content, image, source FROM articles WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $editRecord = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$stmt = $conn->prepare('SELECT a.id, a.title, a.category, a.summary, a.image, a.source, a.created_at, u.name AS author_name
                        FROM articles a
                        JOIN users u ON u.id = a.author_id
                        ORDER BY a.created_at DESC, a.id DESC');
$stmt->execute();
$articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Kelola Artikel Edukasi (Admin)';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title"><?= $editRecord ? 'Ubah Artikel Edukasi' : 'Tambah Artikel Edukasi Baru' ?></h2>
            <p class="card-subtitle">Gambar sampul mendukung JPG, JPEG, PNG, atau WEBP maksimal 2 MB.</p>
        </div>
        <?php if ($editRecord): ?>
            <a href="admin-articles.php" class="btn btn-outline btn-sm">Batal Ubah</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="admin-articles.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editRecord['id'] ?? 0) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="artTitle">Judul Artikel</label>
                <input type="text" id="artTitle" name="title" class="form-control" maxlength="200" value="<?= e($editRecord['title'] ?? '') ?>" placeholder="Contoh: Pentingnya Tidur Berkualitas 7–9 Jam untuk Imunitas" required>
            </div>

            <div class="form-group">
                <label for="artCat">Kategori</label>
                <select id="artCat" name="category" class="form-control" required>
                    <?php
                    $selCat = $editRecord['category'] ?? 'gizi';
                    foreach ($allowedCategories as $cat):
                    ?>
                        <option value="<?= e($cat) ?>" <?= $selCat === $cat ? 'selected' : '' ?>><?= e(label_article_category($cat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="artSource">Sumber Referensi (Opsional)</label>
                <input type="text" id="artSource" name="source" class="form-control" maxlength="255" value="<?= e($editRecord['source'] ?? '') ?>" placeholder="Contoh: Kementerian Kesehatan RI / WHO Guidelines">
            </div>

            <div class="form-group">
                <label for="artImage">Gambar Sampul (Opsional, Maks. 2 MB)</label>
                <input type="file" id="artImage" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <?php if (!empty($editRecord['image'])): ?>
                    <span class="field-hint">Gambar saat ini: <?= e($editRecord['image']) ?> (unggah baru untuk mengganti)</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="artSummary">Ringkasan Singkat (Maks. 300 karakter)</label>
            <input type="text" id="artSummary" name="summary" class="form-control" maxlength="300" value="<?= e($editRecord['summary'] ?? '') ?>" placeholder="Ringkasan poin utama artikel yang tampil di kartu daftar artikel" required>
        </div>

        <div class="form-group">
            <label for="artContent">Isi Lengkap Artikel</label>
            <textarea id="artContent" name="content" class="form-control" rows="8" placeholder="Tulis konten edukasi kesehatan secara jelas dan mudah dipahami..." required><?= e($editRecord['content'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editRecord ? 'Simpan Perubahan Artikel' : 'Publikasikan Artikel' ?></button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Semua Artikel (<?= count($articles) ?>)</h2>
            <p class="card-subtitle">Kelola artikel yang tampil kepada seluruh pengguna</p>
        </div>
        <a href="articles.php" class="btn btn-outline btn-sm">Lihat Tampilan User</a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Penulis</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $art): ?>
                    <tr>
                        <td>
                            <strong><?= e($art['title']) ?></strong>
                            <div style="font-size:0.78rem; color:var(--text-light);"><?= e($art['summary']) ?></div>
                        </td>
                        <td><span class="badge badge-orange"><?= e(label_article_category($art['category'])) ?></span></td>
                        <td><?= e($art['author_name']) ?></td>
                        <td><?= e(format_date_id($art['created_at'])) ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="article-detail.php?id=<?= (int)$art['id'] ?>" class="btn btn-secondary btn-sm">Lihat</a>
                                <a href="admin-articles.php?edit=<?= (int)$art['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                                <form method="POST" action="admin-articles.php" class="inline-form" onsubmit="return confirm('Yakin ingin menghapus artikel ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$art['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
