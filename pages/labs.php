<?php
$buildingSearch = query_text('building_search');
$roomSearch = query_text('room_search');
$facilitySearch = query_text('facility_search');

$buildings = $pdo->query('SELECT * FROM buildings ORDER BY name')->fetchAll();
if ($buildingSearch !== '') {
    $pattern = query_like_pattern($buildingSearch);
    $stmt = $pdo->prepare("SELECT * FROM buildings WHERE name LIKE ? ESCAPE '!' OR location LIKE ? ESCAPE '!' ORDER BY name");
    $stmt->execute([$pattern, $pattern]);
    $buildingList = $stmt->fetchAll();
} else {
    $buildingList = $buildings;
}

$facilities = $pdo->query('SELECT * FROM facilities ORDER BY name')->fetchAll();
if ($facilitySearch !== '') {
    $stmt = $pdo->prepare("SELECT * FROM facilities WHERE name LIKE ? ESCAPE '!' ORDER BY name");
    $stmt->execute([query_like_pattern($facilitySearch)]);
    $facilityList = $stmt->fetchAll();
} else {
    $facilityList = $facilities;
}

$roomVisibility = is_admin() ? '1 = 1' : 'r.is_lab = 1';
$roomQuery = 'SELECT r.*, b.name AS building_name,
        GROUP_CONCAT(f.name ORDER BY f.name SEPARATOR ", ") AS facility_names
     FROM rooms r JOIN buildings b ON b.id = r.building_id
     LEFT JOIN room_facilities rf ON rf.room_id = r.id
     LEFT JOIN facilities f ON f.id = rf.facility_id
     WHERE ' . $roomVisibility;
if ($roomSearch !== '') {
    $roomQuery .= " AND (
        r.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!'
        OR CAST(r.floor AS CHAR) LIKE ? ESCAPE '!'
        OR CAST(r.capacity AS CHAR) LIKE ? ESCAPE '!'
        OR EXISTS (
            SELECT 1 FROM room_facilities search_rf
            JOIN facilities search_f ON search_f.id = search_rf.facility_id
            WHERE search_rf.room_id = r.id AND search_f.name LIKE ? ESCAPE '!'
        )
    )";
}
$roomQuery .= ' GROUP BY r.id ORDER BY b.name, r.floor, r.name';
$roomStmt = $pdo->prepare($roomQuery);
if ($roomSearch !== '') {
    $pattern = query_like_pattern($roomSearch);
    $roomStmt->execute([$pattern, $pattern, $pattern, $pattern, $pattern]);
} else {
    $roomStmt->execute();
}
$rooms = $roomStmt->fetchAll();

$labsFilterQuery = http_build_query(array_filter([
    'building_search' => $buildingSearch,
    'room_search' => $roomSearch,
    'facility_search' => $facilitySearch,
], static fn (string $value): bool => $value !== ''));
$labsFilterSuffix = $labsFilterQuery !== '' ? '&' . $labsFilterQuery : '';
$roomResetUrl = 'index.php?' . http_build_query(['page' => 'labs'] + array_filter([
    'building_search' => $buildingSearch,
    'facility_search' => $facilitySearch,
], static fn (string $value): bool => $value !== ''));
$buildingResetUrl = 'index.php?' . http_build_query(['page' => 'labs'] + array_filter([
    'room_search' => $roomSearch,
    'facility_search' => $facilitySearch,
], static fn (string $value): bool => $value !== ''));
$facilityResetUrl = 'index.php?' . http_build_query(['page' => 'labs'] + array_filter([
    'building_search' => $buildingSearch,
    'room_search' => $roomSearch,
], static fn (string $value): bool => $value !== ''));
$editingRoom = null;
$editingBuilding = null;
$editingFacility = null;
if (is_admin()) {
    if (($roomId = query_integer('edit_room')) !== null) {
        $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
        $stmt->execute([$roomId]);
        $editingRoom = $stmt->fetch() ?: null;
    }
    if (($buildingId = query_integer('edit_building')) !== null) {
        $stmt = $pdo->prepare('SELECT * FROM buildings WHERE id = ?');
        $stmt->execute([$buildingId]);
        $editingBuilding = $stmt->fetch() ?: null;
    }
    if (($facilityId = query_integer('edit_facility')) !== null) {
        $stmt = $pdo->prepare('SELECT * FROM facilities WHERE id = ?');
        $stmt->execute([$facilityId]);
        $editingFacility = $stmt->fetch() ?: null;
    }
}
?>
<?php if (!is_admin()): ?>
    <section class="welcome-row"><div><span class="eyebrow">INFORMASI RUANGAN</span><h2>Laboratorium tersedia</h2><p>Lihat kapasitas dan fasilitas sebelum mengajukan jadwal praktikum.</p></div></section>
    <form method="get" action="index.php" class="search-controls">
        <input type="hidden" name="page" value="labs">
        <label for="room-search">Cari ruangan<input id="room-search" type="search" name="room_search" value="<?= e($roomSearch) ?>" maxlength="100" placeholder="Nama ruangan, gedung, fasilitas, lantai, atau kapasitas"></label>
        <button class="button button-primary" type="submit">Cari</button>
        <a class="button button-quiet" href="<?= e($roomResetUrl) ?>">Tampilkan semua</a>
    </form>
    <section class="room-grid">
        <?php if (!$rooms): ?><div class="panel empty-state"><?= $roomSearch !== '' ? 'Tidak ada ruangan yang cocok dengan pencarian.' : 'Belum ada data laboratorium.' ?></div><?php endif; ?>
        <?php foreach ($rooms as $room): ?>
            <article class="room-card"><div class="room-card-top"><span class="room-symbol">▦</span><span class="room-capacity"><?= e($room['capacity']) ?> komputer</span></div><h3><?= e($room['name']) ?></h3><p><?= e($room['building_name']) ?> · Lantai <?= e($room['floor']) ?></p><div class="facility-list"><?php foreach (array_filter(explode(', ', (string) $room['facility_names'])) as $facility): ?><span><?= e($facility) ?></span><?php endforeach; ?><?php if (!$room['facility_names']): ?><span>Belum ada fasilitas tercatat</span><?php endif; ?></div><a class="text-link" href="index.php?page=bookings">Lihat jadwal & ajukan →</a></article>
        <?php endforeach; ?>
    </section>
<?php else: ?>
    <section class="welcome-row"><div><span class="eyebrow">PENGELOLAAN DATA</span><h2>Data laboratorium</h2><p>Atur gedung, ruangan, kapasitas, dan fasilitas yang tersedia.</p></div></section>
    <div class="management-grid">
        <section class="panel"><div class="panel-heading"><div><h3><?= $editingRoom ? 'Ubah ruangan' : 'Tambah ruangan' ?></h3><p>Ruangan non-laboratorium dapat disimpan tanpa ditampilkan pada katalog.</p></div></div>
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_room"><input type="hidden" name="return_page" value="labs"><input type="hidden" name="return_search" value="<?= e($labsFilterQuery) ?>"><input type="hidden" name="id" value="<?= e($editingRoom['id'] ?? '') ?>">
                <label>Nama ruangan<input name="name" required maxlength="100" value="<?= e($editingRoom['name'] ?? '') ?>" placeholder="Contoh: Lab 121"></label>
                <label>Gedung<select name="building_id" required><option value="">Pilih gedung</option><?php foreach ($buildings as $building): ?><option value="<?= e($building['id']) ?>" <?= (int) ($editingRoom['building_id'] ?? 0) === (int) $building['id'] ? 'selected' : '' ?>><?= e($building['name']) ?></option><?php endforeach; ?></select></label>
                <label>Lantai<input type="number" name="floor" min="0" required value="<?= e($editingRoom['floor'] ?? '') ?>"></label>
                <label>Kapasitas komputer<input type="number" name="capacity" min="1" required value="<?= e($editingRoom['capacity'] ?? '') ?>"></label>
                <fieldset class="field-full"><legend>Fasilitas ruangan</legend><div class="checkbox-grid"><?php $selectedFacilityIds = []; if ($editingRoom) { $s = $pdo->prepare('SELECT facility_id FROM room_facilities WHERE room_id = ?'); $s->execute([$editingRoom['id']]); $selectedFacilityIds = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)); } foreach ($facilities as $facility): ?><label class="check-label"><input type="checkbox" name="facilities[]" value="<?= e($facility['id']) ?>" <?= in_array((int) $facility['id'], $selectedFacilityIds, true) ? 'checked' : '' ?>><?= e($facility['name']) ?></label><?php endforeach; ?><?php if (!$facilities): ?><span class="muted">Tambahkan fasilitas terlebih dahulu.</span><?php endif; ?></div></fieldset>
                <label class="check-label field-full"><input type="checkbox" name="is_lab" value="1" <?= !isset($editingRoom['is_lab']) || (int) $editingRoom['is_lab'] === 1 ? 'checked' : '' ?>>Tampilkan sebagai laboratorium yang dapat dipesan</label>
                <div class="field-full form-actions"><button class="button button-primary" type="submit">Simpan ruangan</button><?php if ($editingRoom): ?><a class="button button-quiet" href="index.php?page=labs<?= e($labsFilterSuffix) ?>">Batal</a><?php endif; ?></div>
            </form>
        </section>
        <section class="panel"><div class="panel-heading"><div><h3><?= $editingBuilding ? 'Ubah gedung' : 'Tambah gedung' ?></h3><p>Gedung yang menaungi ruang laboratorium.</p></div></div>
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_building"><input type="hidden" name="return_page" value="labs"><input type="hidden" name="return_search" value="<?= e($labsFilterQuery) ?>"><input type="hidden" name="id" value="<?= e($editingBuilding['id'] ?? '') ?>">
                <label>Nama gedung<input name="name" required maxlength="100" value="<?= e($editingBuilding['name'] ?? '') ?>" placeholder="Contoh: Gedung 1"></label>
                <label>Lokasi / keterangan<input name="location" maxlength="180" value="<?= e($editingBuilding['location'] ?? '') ?>" placeholder="Opsional"></label>
                <div class="field-full form-actions"><button class="button button-primary" type="submit">Simpan gedung</button><?php if ($editingBuilding): ?><a class="button button-quiet" href="index.php?page=labs<?= e($labsFilterSuffix) ?>">Batal</a><?php endif; ?></div>
            </form>
        </section>
        <section class="panel"><div class="panel-heading"><div><h3><?= $editingFacility ? 'Ubah fasilitas' : 'Tambah fasilitas' ?></h3><p>Fasilitas melekat pada ruangan, termasuk perlengkapan praktikum.</p></div></div>
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_facility"><input type="hidden" name="return_page" value="labs"><input type="hidden" name="return_search" value="<?= e($labsFilterQuery) ?>"><input type="hidden" name="id" value="<?= e($editingFacility['id'] ?? '') ?>">
                <label class="field-full">Nama fasilitas<input name="name" required maxlength="100" value="<?= e($editingFacility['name'] ?? '') ?>" placeholder="Contoh: Proyektor"></label>
                <div class="field-full form-actions"><button class="button button-primary" type="submit">Simpan fasilitas</button><?php if ($editingFacility): ?><a class="button button-quiet" href="index.php?page=labs<?= e($labsFilterSuffix) ?>">Batal</a><?php endif; ?></div>
            </form>
        </section>
    </div>
    <section class="panel section-gap"><div class="panel-heading"><div><h3>Daftar ruangan</h3><p><?= count($rooms) ?> ruangan cocok/tersimpan, termasuk ruangan non-laboratorium</p></div></div>
        <form method="get" action="index.php" class="search-controls">
            <input type="hidden" name="page" value="labs">
            <input type="hidden" name="building_search" value="<?= e($buildingSearch) ?>">
            <input type="hidden" name="facility_search" value="<?= e($facilitySearch) ?>">
            <label for="room-search">Cari ruangan<input id="room-search" type="search" name="room_search" value="<?= e($roomSearch) ?>" maxlength="100" placeholder="Nama, gedung, fasilitas, lantai, atau kapasitas"></label>
            <button class="button button-primary" type="submit">Cari</button>
            <a class="button button-quiet" href="<?= e($roomResetUrl) ?>">Tampilkan semua</a>
        </form>
        <?php if (!$rooms): ?><div class="empty-state"><?= $roomSearch !== '' ? 'Tidak ada ruangan yang cocok dengan pencarian.' : 'Belum ada ruangan laboratorium. Tambahkan gedung dan ruangan untuk memulai.' ?></div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Ruangan</th><th>Jenis</th><th>Gedung / lantai</th><th>Kapasitas</th><th>Fasilitas</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($rooms as $room): ?><tr><td><strong><?= e($room['name']) ?></strong></td><td><span class="badge <?= (int) $room['is_lab'] === 1 ? 'badge-approved' : 'badge-neutral' ?>"><?= (int) $room['is_lab'] === 1 ? 'Laboratorium' : 'Non-laboratorium' ?></span></td><td><?= e($room['building_name']) ?><small>Lantai <?= e($room['floor']) ?></small></td><td><?= e($room['capacity']) ?> komputer</td><td><?= e($room['facility_names'] ?: '—') ?></td><td class="action-cell"><a class="text-link" href="index.php?page=labs&edit_room=<?= e($room['id']) ?><?= e($labsFilterSuffix) ?>">Ubah</a><form method="post" data-confirm="Hapus ruangan ini? Data yang masih digunakan tidak dapat dihapus."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_room"><input type="hidden" name="return_page" value="labs"><input type="hidden" name="return_search" value="<?= e($labsFilterQuery) ?>"><input type="hidden" name="id" value="<?= e($room['id']) ?>"><button class="text-button danger-text" type="submit">Hapus</button></form></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>
    <div class="management-grid section-gap">
        <section class="panel"><div class="panel-heading"><div><h3>Data gedung</h3><p><?= count($buildingList) ?> gedung cocok/terdaftar</p></div></div>
            <form method="get" action="index.php" class="search-controls">
                <input type="hidden" name="page" value="labs">
                <input type="hidden" name="room_search" value="<?= e($roomSearch) ?>">
                <input type="hidden" name="facility_search" value="<?= e($facilitySearch) ?>">
                <label for="building-search">Cari gedung<input id="building-search" type="search" name="building_search" value="<?= e($buildingSearch) ?>" maxlength="100" placeholder="Nama atau lokasi gedung"></label>
                <button class="button button-primary" type="submit">Cari</button>
                <a class="button button-quiet" href="<?= e($buildingResetUrl) ?>">Tampilkan semua</a>
            </form>
            <?php if (!$buildingList): ?><div class="empty-state"><?= $buildingSearch !== '' ? 'Tidak ada gedung yang cocok dengan pencarian.' : 'Belum ada gedung.' ?></div><?php else: ?><div class="simple-list"><?php foreach ($buildingList as $building): ?><div class="simple-row"><div><strong><?= e($building['name']) ?></strong><small><?= e($building['location'] ?: 'Lokasi belum dicatat') ?></small></div><div class="row-actions"><a class="text-link" href="index.php?page=labs&edit_building=<?= e($building['id']) ?><?= e($labsFilterSuffix) ?>">Ubah</a><form method="post" data-confirm="Hapus gedung ini? Gedung yang masih memiliki ruangan tidak dapat dihapus."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_building"><input type="hidden" name="return_page" value="labs"><input type="hidden" name="return_search" value="<?= e($labsFilterQuery) ?>"><input type="hidden" name="id" value="<?= e($building['id']) ?>"><button class="text-button danger-text" type="submit">Hapus</button></form></div></div><?php endforeach; ?></div><?php endif; ?>
        </section>
        <section class="panel"><div class="panel-heading"><div><h3>Daftar fasilitas</h3><p><?= count($facilityList) ?> fasilitas cocok/tersedia</p></div></div>
            <form method="get" action="index.php" class="search-controls">
                <input type="hidden" name="page" value="labs">
                <input type="hidden" name="building_search" value="<?= e($buildingSearch) ?>">
                <input type="hidden" name="room_search" value="<?= e($roomSearch) ?>">
                <label for="facility-search">Cari fasilitas<input id="facility-search" type="search" name="facility_search" value="<?= e($facilitySearch) ?>" maxlength="100" placeholder="Nama fasilitas"></label>
                <button class="button button-primary" type="submit">Cari</button>
                <a class="button button-quiet" href="<?= e($facilityResetUrl) ?>">Tampilkan semua</a>
            </form>
            <?php if (!$facilityList): ?><div class="empty-state"><?= $facilitySearch !== '' ? 'Tidak ada fasilitas yang cocok dengan pencarian.' : 'Belum ada fasilitas.' ?></div><?php else: ?><div class="simple-list"><?php foreach ($facilityList as $facility): ?><div class="simple-row"><strong><?= e($facility['name']) ?></strong><div class="row-actions"><a class="text-link" href="index.php?page=labs&edit_facility=<?= e($facility['id']) ?><?= e($labsFilterSuffix) ?>">Ubah</a><form method="post" data-confirm="Hapus fasilitas ini dari seluruh ruangan?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_facility"><input type="hidden" name="return_page" value="labs"><input type="hidden" name="return_search" value="<?= e($labsFilterQuery) ?>"><input type="hidden" name="id" value="<?= e($facility['id']) ?>"><button class="text-button danger-text" type="submit">Hapus</button></form></div></div><?php endforeach; ?></div><?php endif; ?>
        </section>
    </div>
<?php endif; ?>
