<?php
require_role('ketua_asisten');

$profileStmt = $pdo->prepare(
    'SELECT name, npm, class_name, email, role, created_at
     FROM users
     WHERE id = ? AND role = ? AND is_active = 1'
);
$profileStmt->execute([(int) current_user()['id'], 'ketua_asisten']);
$profile = $profileStmt->fetch();

if (!$profile) {
    http_response_code(404);
    exit('Profil ketua asisten tidak ditemukan.');
}
?>
<section class="welcome-row">
    <div>
        <span class="eyebrow">AKUN KETUA ASISTEN</span>
        <h2>Profil Saya</h2>
        <p>Informasi akun yang terdaftar pada PraktikumFlow.</p>
    </div>
</section>

<div class="profile-grid">
    <section class="panel profile-summary">
        <div class="profile-avatar"><?= e(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></div>
        <h3><?= e($profile['name']) ?></h3>
        <p class="profile-role">Ketua Asisten</p>
        <?php if (!empty($profile['npm'])): ?>
            <span class="profile-npm">NPM <?= e($profile['npm']) ?></span>
        <?php endif; ?>
    </section>

    <section class="panel profile-details">
        <div class="panel-heading">
            <div>
                <h3>Informasi Akun</h3>
                <p>Data diambil dari akun yang dibuat admin.</p>
            </div>
        </div>
        <div class="profile-field-list">
            <div class="profile-field">
                <span>Nama Lengkap</span>
                <strong><?= e($profile['name']) ?></strong>
            </div>
            <div class="profile-field">
                <span>NPM</span>
                <strong><?= e($profile['npm'] ?: 'Belum diisi') ?></strong>
            </div>
            <div class="profile-field">
                <span>Kelas</span>
                <strong><?= e($profile['class_name'] ?: 'Belum diisi') ?></strong>
            </div>
            <div class="profile-field">
                <span>Email</span>
                <strong><?= e($profile['email']) ?></strong>
            </div>
            <div class="profile-field">
                <span>Peran</span>
                <strong>Ketua Asisten</strong>
            </div>
        </div>
    </section>
</div>
