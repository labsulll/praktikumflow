<?php
$rooms = $pdo->query("SELECT id, name FROM rooms WHERE is_lab = 1 ORDER BY name")->fetchAll();
if (is_admin()) {
    $stmt = $pdo->query(
        'SELECT c.*, r.name AS room_name, u.name AS user_name
         FROM complaints c JOIN rooms r ON r.id = c.room_id JOIN users u ON u.id = c.user_id
         WHERE u.is_active = 1
         ORDER BY FIELD(c.status, "reported", "processing", "handling", "resolved"), c.reported_at DESC'
    );
    $trashedComplaints = $pdo->query(
        'SELECT c.*, r.name AS room_name, u.name AS user_name
         FROM complaints c JOIN rooms r ON r.id = c.room_id JOIN users u ON u.id = c.user_id
         WHERE u.is_active = 0 ORDER BY c.reported_at DESC'
    )->fetchAll();
} else {
    $stmt = $pdo->prepare(
        'SELECT c.*, r.name AS room_name, u.name AS user_name
         FROM complaints c JOIN rooms r ON r.id = c.room_id JOIN users u ON u.id = c.user_id
         WHERE c.user_id = ? AND u.is_active = 1 ORDER BY c.reported_at DESC'
    );
    $stmt->execute([(int) current_user()['id']]);
    $trashedComplaints = [];
}
$complaints = $stmt->fetchAll();
?>
<?php if (!is_admin()): ?>
    <section class="welcome-row"><div><span class="eyebrow">PELAPORAN FASILITAS</span><h2>Laporkan kendala</h2><p>Sampaikan masalah fasilitas agar admin dapat menindaklanjuti.</p></div></section>
    <section class="panel section-gap"><div class="panel-heading"><div><h3>Buat laporan kendala</h3><p>Jelaskan kendala dengan ringkas dan sertakan informasi yang membantu.</p></div></div>
        <?php if (!$rooms): ?><div class="alert alert-error">Belum ada laboratorium untuk dipilih.</div><?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_complaint"><input type="hidden" name="return_page" value="complaints">
            <label>Ruangan laboratorium<select name="room_id" required><option value="">Pilih ruangan</option><?php foreach ($rooms as $room): ?><option value="<?= e($room['id']) ?>"><?= e($room['name']) ?></option><?php endforeach; ?></select></label>
            <label>Kategori kendala<select name="category" required><?php foreach (['Komputer', 'Proyektor', 'AC', 'Lampu / listrik', 'Perlengkapan praktikum', 'Lainnya'] as $category): ?><option value="<?= e($category) ?>"><?= e($category) ?></option><?php endforeach; ?></select></label>
            <label class="field-full">Judul laporan<input name="title" required maxlength="160" placeholder="Contoh: Komputer nomor 12 tidak dapat digunakan"></label>
            <label class="field-full">Deskripsi kendala<textarea name="description" rows="4" required maxlength="3000" placeholder="Jelaskan kondisi dan lokasi kendala secara rinci"></textarea></label>
            <div class="field-full form-actions"><button class="button button-primary" type="submit">Kirim laporan <span>→</span></button></div>
        </form><?php endif; ?>
    </section>
<?php else: ?>
    <section class="welcome-row"><div><span class="eyebrow">TINDAK LANJUT FASILITAS</span><h2>Laporan kendala laboratorium</h2><p>Perbarui status penanganan laporan yang masuk.</p></div></section>
<?php endif; ?>
<section class="panel section-gap"><div class="panel-heading"><div><h3><?= is_admin() ? 'Semua laporan' : 'Laporan saya' ?></h3><p><?= count($complaints) ?> laporan tercatat</p></div></div>
    <?php if (!$complaints): ?><div class="empty-state">Belum ada laporan kendala.</div><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Laporan</th><th>Ruangan</th><?php if (is_admin()): ?><th>Pelapor</th><?php endif; ?><th>Tanggal</th><th>Status</th><?php if (is_admin()): ?><th>Perbarui status</th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($complaints as $complaint): ?><tr>
        <td><strong><?= e($complaint['title']) ?></strong><small><?= e($complaint['category']) ?> · <?= e($complaint['description']) ?></small></td>
        <td><?= e($complaint['room_name']) ?></td><?php if (is_admin()): ?><td><?= e($complaint['user_name']) ?></td><?php endif; ?>
        <td><?= e(date('d M Y', strtotime($complaint['reported_at']))) ?></td><td><span class="badge badge-<?= e($complaint['status']) ?>"><?= e(complaint_status($complaint['status'])) ?></span></td>
        <?php if (is_admin()): ?><td><form method="post" class="status-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_complaint_status"><input type="hidden" name="return_page" value="complaints"><input type="hidden" name="id" value="<?= e($complaint['id']) ?>"><select name="status" aria-label="Status laporan"><?php $nextStatus = next_complaint_status($complaint['status']); ?><option value="<?= e($complaint['status']) ?>"><?= e(complaint_status($complaint['status'])) ?> (status saat ini)</option><?php if ($nextStatus !== null): ?><option value="<?= e($nextStatus) ?>"><?= e(complaint_status($nextStatus)) ?></option><?php endif; ?></select><button class="button button-small button-quiet" type="submit">Simpan</button></form><?php endif; ?>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<?php if (is_admin()): ?>
    <section class="panel section-gap">
        <div class="panel-heading"><div><h3>Tempat sampah laporan</h3><p><?= count($trashedComplaints) ?> laporan dari akun ketua asisten yang ada di tempat sampah. Pulihkan akun untuk mengembalikan seluruh laporannya.</p></div></div>
        <?php if (!$trashedComplaints): ?>
            <div class="empty-state">Tidak ada laporan dari akun di tempat sampah.</div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Laporan</th><th>Ruangan</th><th>Pelapor</th><th>Tanggal</th><th>Status</th><th>Akun</th></tr></thead><tbody>
            <?php foreach ($trashedComplaints as $complaint): ?>
                <tr>
                    <td><strong><?= e($complaint['title']) ?></strong><small><?= e($complaint['category']) ?> · <?= e($complaint['description']) ?></small></td>
                    <td><?= e($complaint['room_name']) ?></td>
                    <td><?= e($complaint['user_name']) ?></td>
                    <td><?= e(date('d M Y', strtotime($complaint['reported_at']))) ?></td>
                    <td><span class="badge badge-<?= e($complaint['status']) ?>"><?= e(complaint_status($complaint['status'])) ?></span></td>
                    <td>
                        <form method="post" data-confirm="Pulihkan akun <?= e($complaint['user_name']) ?>? Semua laporan akun ini akan kembali ke daftar aktif.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="restore_user">
                            <input type="hidden" name="return_page" value="complaints">
                            <input type="hidden" name="id" value="<?= e($complaint['user_id']) ?>">
                            <button class="text-button" type="submit">Pulihkan akun</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
