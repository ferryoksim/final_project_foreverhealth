<?php
declare(strict_types=1);
/**
 * Header template untuk halaman terautentikasi.
 * Variabel yang diharapkan: $pageTitle (string), $currentUser (array)
 */
$pageTitle = $pageTitle ?? APP_NAME;
$flashes = flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="btn-icon mobile-menu-btn" id="sidebarToggle" aria-label="Buka menu navigasi">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div>
                    <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
                    <p class="topbar-subtitle">SDGs 3 · Pemantau Kesehatan &amp; Kesejahteraan Harian</p>
                </div>
            </div>

            <div class="topbar-right">
                <a href="profile.php" class="user-chip" title="Lihat &amp; Ubah Profil">
                    <?php if (!empty($currentUser['photo']) && file_exists(UPLOAD_PROFILES_DIR . '/' . $currentUser['photo'])): ?>
                        <img src="uploads/profiles/<?= e($currentUser['photo']) ?>" alt="Foto <?= e($currentUser['name']) ?>" class="user-avatar">
                    <?php else: ?>
                        <span class="user-avatar-fallback"><?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?></span>
                    <?php endif; ?>
                    <span class="user-chip-info">
                        <span class="user-chip-name"><?= e($currentUser['name']) ?></span>
                        <span class="user-chip-role"><?= ($currentUser['role'] ?? 'user') === 'admin' ? 'Administrator' : 'Member' ?></span>
                    </span>
                </a>
                <a href="logout.php" class="btn btn-outline btn-sm" onclick="return confirm('Yakin ingin keluar dari akun?');">Keluar</a>
            </div>
        </header>

        <main class="content-container">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Tutup notifikasi">&times;</button>
                </div>
            <?php endforeach; ?>
