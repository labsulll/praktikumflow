<?php
$semesters = $pdo->query('SELECT * FROM semesters ORDER BY starts_on DESC')->fetchAll();
$editingSemester = null;
if (($semesterId = query_integer('edit')) !== null) {
    $stmt = $pdo->prepare('SELECT * FROM semesters WHERE id = ?');
    $stmt->execute([$semesterId]);
    $editingSemester = $stmt->fetch() ?: null;
}
?>
<section class="welcome-row"><div><span class="eyebrow">PERIODE PRAKTIKUM</span><h2>Kelola semester</h2><p>Pengajuan hanya dapat dibuat untuk semester yang ditandai aktif.</p></div></section>
<div class="management-grid">
    <section class="panel"><div class="panel-heading"><div><h3><?= $editingSemester ? 'Ubah semester' : 'Tambah semester' ?></h3><p>Aktifkan satu semester agar tersedia pada formulir pengajuan.</p></div></div>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_semester"><input type="hidden" name="return_page" value="semesters"><input type="hidden" name="id" value="<?= e($editingSemester['id'] ?? '') ?>">
            <label class="field-full">Nama semester<input name="name" required maxlength="80" value="<?= e($editingSemester['name'] ?? '') ?>" placeholder="Contoh: 2026/2027 Genap"></label>
            <label>Tanggal mulai<input type="date" name="starts_on" required value="<?= e($editingSemester['starts_on'] ?? '') ?>"></label>
            <label>Tanggal selesai<input type="date" name="ends_on" required value="<?= e($editingSemester['ends_on'] ?? '') ?>"></label>
            <label class="check-label field-full"><input type="checkbox" name="is_active" value="1" <?= !isset($editingSemester['is_active']) || (int) $editingSemester['is_active'] === 1 ? 'checked' : '' ?>>Aktifkan semester ini dan nonaktifkan semester lainnya</label>
            <div class="field-full form-actions"><button class="button button-primary" type="submit">Simpan semester</button><?php if ($editingSemester): ?><a class="button button-quiet" href="index.php?page=semesters">Batal</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><div><h3>Daftar semester</h3><p><?= count($semesters) ?> semester tersimpan</p></div></div>
        <?php if (!$semesters): ?><div class="empty-state">Belum ada data semester.</div><?php else: ?><div class="simple-list"><?php foreach ($semesters as $semester): ?><div class="simple-row"><div><strong><?= e($semester['name']) ?> <?= (int) $semester['is_active'] === 1 ? '<span class="badge badge-approved">Aktif</span>' : '' ?></strong><small><?= e(date('d M Y', strtotime($semester['starts_on']))) ?> – <?= e(date('d M Y', strtotime($semester['ends_on']))) ?></small></div><div class="row-actions"><a class="text-link" href="index.php?page=semesters&edit=<?= e($semester['id']) ?>">Ubah</a><form method="post" data-confirm="Hapus semester ini? Semester yang sudah memiliki pemesanan tidak dapat dihapus."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_semester"><input type="hidden" name="return_page" value="semesters"><input type="hidden" name="id" value="<?= e($semester['id']) ?>"><button class="text-button danger-text" type="submit">Hapus</button></form></div></div><?php endforeach; ?></div><?php endif; ?>
    </section>
</div>
