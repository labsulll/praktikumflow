<?php
$semesterSearch = query_text('semester_search');
$semesterSearchQuery = http_build_query(array_filter([
    'semester_search' => $semesterSearch,
], static fn (string $value): bool => $value !== ''));
if ($semesterSearch !== '') {
    $pattern = query_like_pattern($semesterSearch);
    $stmt = $pdo->prepare(
        "SELECT * FROM semesters
         WHERE name LIKE ? ESCAPE '!'
            OR CAST(starts_on AS CHAR) LIKE ? ESCAPE '!'
            OR CAST(ends_on AS CHAR) LIKE ? ESCAPE '!'
         ORDER BY starts_on DESC"
    );
    $stmt->execute([$pattern, $pattern, $pattern]);
    $semesters = $stmt->fetchAll();
} else {
    $semesters = $pdo->query('SELECT * FROM semesters ORDER BY starts_on DESC')->fetchAll();
}
$semesterSearchSuffix = $semesterSearch !== '' ? '&' . http_build_query(['semester_search' => $semesterSearch]) : '';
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
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_semester"><input type="hidden" name="return_page" value="semesters"><input type="hidden" name="return_search" value="<?= e($semesterSearchQuery) ?>"><input type="hidden" name="id" value="<?= e($editingSemester['id'] ?? '') ?>">
            <label class="field-full">Nama semester<input name="name" required maxlength="80" value="<?= e($editingSemester['name'] ?? '') ?>" placeholder="Contoh: 2026/2027 Genap"></label>
            <label>Tanggal mulai<input type="date" name="starts_on" required value="<?= e($editingSemester['starts_on'] ?? '') ?>"></label>
            <label>Tanggal selesai<input type="date" name="ends_on" required value="<?= e($editingSemester['ends_on'] ?? '') ?>"></label>
            <label class="check-label field-full"><input type="checkbox" name="is_active" value="1" <?= !isset($editingSemester['is_active']) || (int) $editingSemester['is_active'] === 1 ? 'checked' : '' ?>>Aktifkan semester ini dan nonaktifkan semester lainnya</label>
            <div class="field-full form-actions"><button class="button button-primary" type="submit">Simpan semester</button><?php if ($editingSemester): ?><a class="button button-quiet" href="index.php?page=semesters<?= e($semesterSearchSuffix) ?>">Batal</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><div><h3>Daftar semester</h3><p><?= count($semesters) ?> semester cocok/tersimpan</p></div></div>
        <form method="get" action="index.php" class="search-controls">
            <input type="hidden" name="page" value="semesters">
            <label for="semester-search">Cari semester<input id="semester-search" type="search" name="semester_search" value="<?= e($semesterSearch) ?>" maxlength="100" placeholder="Nama semester atau tanggal (YYYY-MM-DD)"></label>
            <button class="button button-primary" type="submit">Cari</button>
            <a class="button button-quiet" href="index.php?page=semesters">Tampilkan semua</a>
        </form>
        <?php if (!$semesters): ?><div class="empty-state"><?= $semesterSearch !== '' ? 'Tidak ada semester yang cocok dengan pencarian.' : 'Belum ada data semester.' ?></div><?php else: ?><div class="simple-list"><?php foreach ($semesters as $semester): ?><div class="simple-row"><div><strong><?= e($semester['name']) ?> <?= (int) $semester['is_active'] === 1 ? '<span class="badge badge-approved">Aktif</span>' : '' ?></strong><small><?= e(date('d M Y', strtotime($semester['starts_on']))) ?> – <?= e(date('d M Y', strtotime($semester['ends_on']))) ?></small></div><div class="row-actions"><a class="text-link" href="index.php?page=semesters&edit=<?= e($semester['id']) ?><?= e($semesterSearchSuffix) ?>">Ubah</a><form method="post" data-confirm="Hapus semester ini? Semester yang sudah memiliki pemesanan tidak dapat dihapus."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_semester"><input type="hidden" name="return_page" value="semesters"><input type="hidden" name="return_search" value="<?= e($semesterSearchQuery) ?>"><input type="hidden" name="id" value="<?= e($semester['id']) ?>"><button class="text-button danger-text" type="submit">Hapus</button></form></div></div><?php endforeach; ?></div><?php endif; ?>
    </section>
</div>
