<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | PraktikumFlow</title>
    <link rel="stylesheet" href="assets/css/app.css?v=20261204-custom-meetings-v2">
</head>
<body class="<?= $page === 'login' ? 'login-body' : '' ?>">
<?php if ($page === 'login'): ?>
    <?php require __DIR__ . '/../pages/login.php'; ?>
<?php else: ?>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand-row">
                <a class="brand" href="index.php?page=dashboard">
                    <span class="brand-mark">P</span>
                    <span class="brand-copy"><strong>PraktikumFlow</strong><small>Pengelolaan Laboratorium</small></span>
                </a>
                <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-label="Ciutkan sidebar" aria-expanded="true" aria-controls="sidebar" title="Ciutkan sidebar">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="m14.5 5-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
            <div class="nav-caption">MENU UTAMA</div>
            <nav class="navigation">
                <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard"><span class="nav-icon">⌂</span> Dasbor</a>
                <a class="<?= $page === 'labs' ? 'active' : '' ?>" href="index.php?page=labs"><span class="nav-icon">▦</span> Laboratorium</a>
                <a class="<?= $page === 'bookings' ? 'active' : '' ?>" href="index.php?page=bookings"><span class="nav-icon">▣</span> Pemesanan</a>
                <a class="<?= $page === 'complaints' ? 'active' : '' ?>" href="index.php?page=complaints"><span class="nav-icon">⚑</span> Laporan Kendala</a>
                <?php if (is_admin()): ?>
                    <a class="<?= $page === 'users' ? 'active' : '' ?>" href="index.php?page=users"><span class="nav-icon">♙</span> Ketua Asisten</a>
                    <a class="<?= $page === 'semesters' ? 'active' : '' ?>" href="index.php?page=semesters"><span class="nav-icon">◷</span> Data Semester</a>
                <?php else: ?>
                    <a class="<?= $page === 'profile' ? 'active' : '' ?>" href="index.php?page=profile"><span class="nav-icon">♙</span> Profil Saya</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-foot">
                <div class="user-avatar"><?= e(mb_strtoupper(mb_substr(current_user()['name'], 0, 1))) ?></div>
                <div class="user-info"><strong><?= e(current_user()['name']) ?></strong><small><?= is_admin() ? 'Admin Laboratorium' : 'Ketua Asisten' ?></small></div>
                <form method="post" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button class="icon-button" type="submit" title="Keluar" aria-label="Keluar">⇥</button>
                </form>
            </div>
        </aside>
        <div class="main-area">
            <header class="topbar">
                <button class="menu-toggle" type="button" data-mobile-sidebar-toggle aria-label="Buka navigasi" aria-expanded="false" aria-controls="sidebar">☰</button>
                <div><span class="eyebrow">PraktikumFlow</span><h1><?= e($title) ?></h1></div>
                <span class="topbar-date"><?= e(date('d M Y')) ?></span>
            </header>
            <main class="content">
                <?php if ($notice): ?>
                    <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
                <?php endif; ?>
                <?php require __DIR__ . '/../pages/' . $page . '.php'; ?>
            </main>
            <footer class="footer">PraktikumFlow <span>•</span> Sistem Pengelolaan Laboratorium</footer>
        </div>
    </div>
<?php endif; ?>
<?php if ($page !== 'login'): ?>
<dialog class="confirm-dialog" id="confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
    <div class="confirm-dialog-card">
        <span class="confirm-dialog-icon" aria-hidden="true">!</span>
        <h2 id="confirm-dialog-title">Konfirmasi hapus permanen</h2>
        <p id="confirm-dialog-message"></p>
        <div class="confirm-dialog-actions">
            <button class="button button-quiet" type="button" data-confirm-cancel>Batal</button>
            <button class="button button-danger" type="button" data-confirm-accept>Ya, hapus permanen</button>
        </div>
    </div>
</dialog>
<?php endif; ?>
<script src="assets/js/app.js?v=20261204-custom-meetings-v2"></script>
</body>
</html>
