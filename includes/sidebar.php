<?php
declare(strict_types=1);
$activePage = basename($_SERVER['PHP_SELF'] ?? '');

$navItems = [
    ['file' => 'dashboard.php',  'label' => 'Dashboard',     'icon' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>'],
    ['file' => 'sleep.php',      'label' => 'Tidur',         'icon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>'],
    ['file' => 'steps.php',      'label' => 'Langkah',       'icon' => '<path d="M13 4v6l4 2"/><circle cx="12" cy="12" r="9"/>'],
    ['file' => 'calories.php',   'label' => 'Kalori',        'icon' => '<path d="M12 2c.5 4-3 6-3 10a5 5 0 0 0 10 0c0-3-2-5-3-7-.5 2-2 3-2 3s1-3-2-6z"/>'],
    ['file' => 'heart-rate.php', 'label' => 'Detak Jantung', 'icon' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>'],
    ['file' => 'workouts.php',   'label' => 'Latihan',       'icon' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>'],
    ['file' => 'calculator.php', 'label' => 'Kalkulator',    'icon' => '<rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/>'],
    ['file' => 'articles.php',   'label' => 'Artikel',       'icon' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>'],
    ['file' => 'profile.php',    'label' => 'Profil',        'icon' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
];
?>
<aside class="sidebar" id="appSidebar" aria-label="Navigasi Utama">
    <div class="sidebar-header">
        <a href="dashboard.php" class="brand-link">
            <img src="img/logo.svg" alt="Logo Forever Health" class="brand-logo">
            <div>
                <span class="brand-name">Forever Health</span>
                <span class="brand-badge">SDGs 3</span>
            </div>
        </a>
        <button type="button" class="btn-icon sidebar-close-btn" id="sidebarClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Menu Kesehatan</div>
        <?php foreach ($navItems as $item):
            $isActive = ($activePage === $item['file']) || ($item['file'] === 'articles.php' && $activePage === 'article-detail.php');
        ?>
            <a href="<?= e($item['file']) ?>" class="nav-item <?= $isActive ? 'active' : '' ?>">
                <svg class="nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <?= $item['icon'] ?>
                </svg>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <?php if (($currentUser['role'] ?? 'user') === 'admin'): ?>
            <div class="nav-section-label">Panel Admin</div>
            <a href="admin-articles.php" class="nav-item <?= $activePage === 'admin-articles.php' ? 'active' : '' ?>">
                <svg class="nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                <span>Kelola Artikel</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sdg-pill">
            <strong>Target SDGs 3.4</strong>
            <span>Pencegahan penyakit tidak menular &amp; promosi kesejahteraan.</span>
        </div>
    </div>
</aside>
