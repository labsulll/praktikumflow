<?php
$users = $pdo->query("SELECT id, name, npm, class_name, email, created_at FROM users WHERE role = 'ketua_asisten' AND is_active = 1 ORDER BY name")->fetchAll();
$trashedUsers = $pdo->query(
    "SELECT u.id, u.name, u.npm, u.class_name, u.email,
        (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS booking_count,
        (SELECT COUNT(*) FROM complaints c WHERE c.user_id = u.id) AS complaint_count
     FROM users u WHERE u.role = 'ketua_asisten' AND u.is_active = 0 ORDER BY u.name"
)->fetchAll();
$editingUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT id, name, npm, class_name, email FROM users WHERE id = ? AND role = 'ketua_asisten' AND is_active = 1");
    $stmt->execute([(int) $_GET['edit']]);
    $editingUser = $stmt->fetch() ?: null;
}
?>
<section class="welcome-row"><div><span class="eyebrow">AKSES APLIKASI</span><h2>Kelola ketua asisten</h2><p>Buat dan kelola akun yang dapat mengajukan pemesanan serta melaporkan kendala.</p></div></section>
<div class="management-grid">
    <section class="panel"><div class="panel-heading"><div><h3><?= $editingUser ? 'Ubah akun' : 'Buat akun ketua asisten' ?></h3><p><?= $editingUser ? 'Kosongkan kata sandi bila tidak ingin mengubahnya.' : 'Akun hanya dapat dibuat oleh admin.' ?></p></div></div>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_user"><input type="hidden" name="return_page" value="users"><input type="hidden" name="id" value="<?= e($editingUser['id'] ?? '') ?>">
            <label>Nama lengkap<input name="name" required maxlength="120" value="<?= e($editingUser['name'] ?? '') ?>" placeholder="Nama ketua asisten"></label>
            <label>NPM<input name="npm" required maxlength="30" value="<?= e($editingUser['npm'] ?? '') ?>" placeholder="Masukkan NPM"></label>
            <label>Kelas<input name="class_name" required maxlength="60" value="<?= e($editingUser['class_name'] ?? '') ?>" placeholder="Contoh: 3KA31"></label>
            <label>Email<input type="email" name="email" required maxlength="190" value="<?= e($editingUser['email'] ?? '') ?>" placeholder="namaketua@praktikumflow.local"></label>
            <div class="password-form-field field-full">
                <label for="user-password">Kata sandi</label>
                <div class="password-field">
                    <input id="user-password" type="password" name="password" <?= $editingUser ? '' : 'required' ?> minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])[A-Za-z0-9]{8,}" title="Minimal 8 karakter; hanya huruf dan angka, dengan huruf kecil, huruf kapital, dan angka" autocomplete="new-password" placeholder="<?= $editingUser ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>">
                    <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi">
                        <svg class="eye-on" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                        <svg class="eye-off" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/><path d="m3 3 18 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                </div>
                <small class="form-help">Minimal 8 karakter; hanya boleh huruf dan angka, serta harus mengandung huruf kecil, huruf kapital, dan angka.</small>
            </div>
            <div class="field-full form-actions"><button class="button button-primary" type="submit"><?= $editingUser ? 'Simpan perubahan' : 'Buat akun' ?></button><?php if ($editingUser): ?><a class="button button-quiet" href="index.php?page=users">Batal</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><div><h3>Daftar ketua asisten</h3><p><?= count($users) ?> akun aktif</p></div></div>
        <?php if (!$users): ?><div class="empty-state">Belum ada akun ketua asisten.</div><?php else: ?><div class="simple-list"><?php foreach ($users as $user): ?><div class="simple-row"><div><strong><?= e($user['name']) ?></strong><small>NPM <?= e($user['npm'] ?: 'Belum diisi') ?> · Kelas <?= e($user['class_name'] ?: 'Belum diisi') ?></small><small><?= e($user['email']) ?></small></div><div class="row-actions"><a class="text-link" href="index.php?page=users&edit=<?= e($user['id']) ?>">Ubah</a><form method="post" data-confirm="Pindahkan akun <?= e($user['name']) ?> ke tempat sampah? Akun tidak dapat login sampai dipulihkan."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="return_page" value="users"><input type="hidden" name="id" value="<?= e($user['id']) ?>"><button class="text-button danger-text" type="submit">Hapus</button></form></div></div><?php endforeach; ?></div><?php endif; ?>
    </section>
</div>
<section class="panel section-gap">
    <div class="panel-heading"><div><h3>Tempat sampah</h3><p><?= count($trashedUsers) ?> akun tersimpan beserta seluruh pemesanan dan laporan terkait.</p></div></div>
    <?php if (!$trashedUsers): ?>
        <div class="empty-state">Tempat sampah kosong.</div>
    <?php else: ?>
        <div class="simple-list">
            <?php foreach ($trashedUsers as $user): ?>
                <div class="simple-row">
                    <div>
                        <strong><?= e($user['name']) ?></strong>
                        <small>NPM <?= e($user['npm'] ?: 'Belum diisi') ?> · Kelas <?= e($user['class_name'] ?: 'Belum diisi') ?></small>
                        <small><?= e($user['email']) ?></small>
                        <small><?= e($user['booking_count']) ?> pemesanan · <?= e($user['complaint_count']) ?> laporan</small>
                    </div>
                    <div class="row-actions">
                        <form method="post" data-confirm="Pulihkan akun <?= e($user['name']) ?>? Akun akan dapat login kembali.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="restore_user">
                            <input type="hidden" name="return_page" value="users">
                            <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                            <button class="text-button" type="submit">Pulihkan</button>
                        </form>
                        <form method="post" data-confirm-dialog="Yakin ingin menghapus akun <?= e($user['name']) ?> secara permanen? Semua pemesanan dan laporan terkait juga akan dihapus. Tindakan ini tidak dapat dibatalkan.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="permanent_delete_user">
                            <input type="hidden" name="return_page" value="users">
                            <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                            <button class="text-button danger-text" type="submit">Hapus permanen</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
