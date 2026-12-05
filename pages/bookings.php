<?php
$rooms = $pdo->query("SELECT id, name, capacity FROM rooms WHERE is_lab = 1 ORDER BY name")->fetchAll();
$semesters = $pdo->query('SELECT id, name FROM semesters WHERE is_active = 1 ORDER BY starts_on DESC')->fetchAll();
if (is_admin()) {
    $bookings = $pdo->query(
        'SELECT b.*, r.name AS room_name, s.name AS semester_name, u.name AS user_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN semesters s ON s.id = b.semester_id
         JOIN users u ON u.id = b.user_id
         WHERE u.is_active = 1
         ORDER BY FIELD(b.status, "pending", "approved", "rejected"), s.starts_on DESC, b.day_of_week, b.start_time'
    )->fetchAll();
    $pendingBookings = array_values(array_filter($bookings, fn(array $booking): bool => $booking['status'] === 'pending'));
    $approvedBookings = array_values(array_filter($bookings, fn(array $booking): bool => $booking['status'] === 'approved'));
    $rejectedBookings = array_values(array_filter($bookings, fn(array $booking): bool => $booking['status'] === 'rejected'));
    $trashedBookings = $pdo->query(
        'SELECT b.*, r.name AS room_name, s.name AS semester_name, u.name AS user_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN semesters s ON s.id = b.semester_id
         JOIN users u ON u.id = b.user_id
         WHERE u.is_active = 0
         ORDER BY s.starts_on DESC, b.day_of_week, b.start_time'
    )->fetchAll();
} else {
    $scheduleStmt = $pdo->prepare(
        'SELECT b.*, r.name AS room_name, s.name AS semester_name, u.name AS user_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN semesters s ON s.id = b.semester_id
         JOIN users u ON u.id = b.user_id
         WHERE u.is_active = 1 AND b.status IN ("pending", "approved")
         ORDER BY s.starts_on DESC, FIELD(b.day_of_week, "Senin","Selasa","Rabu","Kamis","Jumat","Sabtu","Minggu"), b.start_time'
    );
    $scheduleStmt->execute();
    $scheduleBookings = $scheduleStmt->fetchAll();

    $myBookingsStmt = $pdo->prepare(
        'SELECT b.*, r.name AS room_name, s.name AS semester_name, u.name AS user_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN semesters s ON s.id = b.semester_id
         JOIN users u ON u.id = b.user_id
         WHERE u.is_active = 1 AND b.user_id = ?
         ORDER BY s.starts_on DESC, FIELD(b.day_of_week, "Senin","Selasa","Rabu","Kamis","Jumat","Sabtu","Minggu"), b.start_time'
    );
    $myBookingsStmt->execute([(int) current_user()['id']]);
    $myBookings = $myBookingsStmt->fetchAll();

    $bookings = $scheduleBookings;
    $trashedBookings = [];
}
$bookingDetails = load_booking_details($pdo, array_merge($bookings, $trashedBookings, is_admin() ? [] : $myBookings));
?>
<?php if (!is_admin()): ?>
    <section class="welcome-row"><div><span class="eyebrow">JADWAL PRAKTIKUM SEMESTER</span><h2>Ajukan pemesanan ruangan</h2><p>Jadwal dimulai minggu ke-3, mulai dari minggu ke-3–9 (sebelum UTS) dan dilanjutkan minggu ke-11–13 (setelah UTS), serta dapat berlangsung maksimal 10 pertemuan. Tidak ada praktikum pada minggu UTS ke-10 dan minggu UAS ke-15.</p></div></section>
    <section class="panel section-gap"><div class="panel-heading"><div><h3>Formulir pemesanan</h3><p>Jadwal menunggu dan disetujui sama-sama mengunci ketersediaan ruangan.</p></div></div>
        <?php if (!$semesters): ?><div class="alert alert-error">Belum ada semester aktif. Hubungi admin laboratorium.</div><?php elseif (!$rooms): ?><div class="alert alert-error">Belum ada laboratorium yang dapat dipesan.</div><?php else: ?>
        <form method="post" class="form-grid booking-form" data-booking-materials-form>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_booking"><input type="hidden" name="return_page" value="bookings">
            <div class="field-full booking-materials">
                <div class="booking-materials-heading">
                    <div><strong>Mata kuliah / materi praktikum</strong><small>Tambahkan 1–6 materi, dengan total maksimal 10 pertemuan per semester.</small></div>
                    <button class="button button-quiet button-small" type="button" data-add-material>＋ Tambah materi</button>
                </div>
                <div class="booking-material-list" data-material-list>
                    <div class="booking-material-row" data-material-row>
                        <label>Nama mata kuliah / materi<input name="material_names[]" required maxlength="150" placeholder="Contoh: Pemrograman Web"></label>
                        <label>Jumlah pertemuan<select name="material_meetings[]" required><option value="1">1 pertemuan</option><option value="2">2 pertemuan</option><option value="3">3 pertemuan</option><option value="other">Lainnya</option></select></label>
                        <label class="booking-custom-count" data-custom-count-field hidden>Jumlah lainnya<input type="number" name="material_custom_meetings[]" min="4" max="10" step="1" inputmode="numeric" placeholder="4–10"></label>
                        <button class="text-button danger-text" type="button" data-remove-material disabled>Hapus</button>
                    </div>
                </div>
                <p class="form-help" data-meeting-total role="status" tabindex="-1">Total: 1 pertemuan dari maksimal 10. Jadwal dimulai minggu ke-3, mulai dari minggu ke-3–9 (sebelum UTS) dan dilanjutkan minggu ke-11–13 (setelah UTS), serta dapat berlangsung maksimal 10 pertemuan. Tidak ada praktikum pada minggu UTS ke-10 dan minggu UAS ke-15. Tanggal yang sudah lewat tidak dapat diajukan.</p>
            </div>
            <template id="booking-material-template">
                <div class="booking-material-row" data-material-row>
                    <label>Nama mata kuliah / materi<input name="material_names[]" required maxlength="150" placeholder="Contoh: Pemrograman Web"></label>
                    <label>Jumlah pertemuan<select name="material_meetings[]" required><option value="1">1 pertemuan</option><option value="2">2 pertemuan</option><option value="3">3 pertemuan</option><option value="other">Lainnya</option></select></label>
                    <label class="booking-custom-count" data-custom-count-field hidden>Jumlah lainnya<input type="number" name="material_custom_meetings[]" min="4" max="10" step="1" inputmode="numeric" placeholder="4–10"></label>
                    <button class="text-button danger-text" type="button" data-remove-material>Hapus</button>
                </div>
            </template>
            <label>Nama kelas<input name="class_name" required maxlength="60" placeholder="Contoh: 3KA31"></label>
            <label>Nama jurusan<input name="department_name" required maxlength="120" placeholder="Contoh: Sistem Informasi"></label>
            <label>Semester<select name="semester_id" required><option value="">Pilih semester</option><?php foreach ($semesters as $semester): ?><option value="<?= e($semester['id']) ?>"><?= e($semester['name']) ?></option><?php endforeach; ?></select></label>
            <label>Laboratorium<select name="room_id" required><option value="">Pilih ruangan</option><?php foreach ($rooms as $room): ?><option value="<?= e($room['id']) ?>"><?= e($room['name']) ?> · <?= e($room['capacity']) ?> komputer</option><?php endforeach; ?></select></label>
            <label>Hari praktikum<select name="day_of_week" required><option value="">Pilih hari</option><?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day): ?><option value="<?= e($day) ?>"><?= e($day) ?></option><?php endforeach; ?></select></label>
            <label>Jam mulai<input type="time" name="start_time" required></label>
            <label>Jam selesai<input type="time" name="end_time" required></label>
            <div class="field-full form-actions"><button class="button button-primary" type="submit">Kirim pengajuan <span>→</span></button></div>
        </form><?php endif; ?>
    </section>
<?php else: ?>
    <section class="welcome-row"><div><span class="eyebrow">PENGELOLAAN JADWAL</span><h2>Pengajuan pemesanan</h2><p>Tinjau dan berikan keputusan pada pengajuan ketua asisten.</p></div></section>
<?php endif; ?>
<?php if (is_admin()): ?>
    <?php
    $renderAdminBookings = function(string $title, array $statusBookings, bool $showDecisions) use ($bookingDetails): void {
        ?>
        <section class="panel section-gap">
            <div class="panel-heading"><div><h3><?= e($title) ?></h3><p><?= count($statusBookings) ?> pemesanan tercatat</p></div></div>
            <?php if (!$statusBookings): ?>
                <div class="empty-state">Tidak ada pemesanan dengan status <?= e(strtolower($title)) ?>.</div>
            <?php else: ?>
                <div class="table-wrap"><table><thead><tr><th>Kelas & jurusan</th><th>Mata kuliah / materi</th><th>Ketua asisten</th><th>Semester</th><th>Ruangan</th><th>Hari & waktu</th><th>Tanggal pertemuan</th><th>Status</th><?= $showDecisions ? '<th>Keputusan</th>' : '' ?></tr></thead><tbody>
                <?php foreach ($statusBookings as $booking): ?>
                    <?php $details = $bookingDetails[(int) $booking['id']]; ?>
                    <tr>
                        <td><strong><?= e($booking['class_name']) ?></strong><small>Jurusan <?= e($booking['department_name'] ?: 'Belum dicatat') ?></small></td>
                        <td><?php if ($details['materials']): ?><strong><?= count($details['materials']) ?> materi</strong><?php foreach ($details['materials'] as $material): ?><small><?= e($material['material_name']) ?> · <?= e($material['meeting_count']) ?> pertemuan</small><?php endforeach; ?><?php else: ?><strong><?= e($booking['course_name']) ?></strong><small>Data materi lama</small><?php endif; ?></td>
                        <td><?= e($booking['user_name']) ?></td><td><?= e($booking['semester_name']) ?></td><td><?= e($booking['room_name']) ?></td>
                        <td><?= e($booking['day_of_week']) ?><small><?= e(substr($booking['start_time'], 0, 5)) ?>–<?= e(substr($booking['end_time'], 0, 5)) ?></small></td>
                        <td><?php if ($details['meetings']): ?><strong><?= count($details['meetings']) ?> tanggal</strong><small><?= e(date('d/m/Y', strtotime($details['meetings'][0]['scheduled_date']))) ?> – <?= e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) ?></small><details class="meeting-dates"><summary>Lihat semua tanggal</summary><ol><?php foreach ($details['meetings'] as $meeting): ?><li>Minggu <?= e($meeting['week_number']) ?> · <?= e(date('d/m/Y', strtotime($meeting['scheduled_date']))) ?></li><?php endforeach; ?></ol></details><?php else: ?><span class="muted">Tanggal belum tersedia</span><?php endif; ?></td>
                        <td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(booking_status($booking['status'])) ?></span><?php if ($booking['status'] === 'approved' && $details['meetings']): ?><small class="booking-approved-until">Dapat digunakan sampai <?= e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) ?></small><?php endif; ?></td>
                        <?php if ($showDecisions): ?>
                            <td><div class="decision-actions"><?php foreach (['approved' => 'Setujui', 'rejected' => 'Tolak'] as $status => $label): ?><form method="post" data-confirm="<?= $status === 'approved' ? 'Setujui' : 'Tolak' ?> pengajuan ini?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="return_page" value="bookings"><input type="hidden" name="id" value="<?= e($booking['id']) ?>"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="button button-small <?= $status === 'approved' ? 'button-success' : 'button-danger' ?>" type="submit"><?= e($label) ?></button></form><?php endforeach; ?></div></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </section>
        <?php
    };
    $renderAdminBookings('Menunggu', $pendingBookings, true);
    $renderAdminBookings('Disetujui', $approvedBookings, false);
    $renderAdminBookings('Ditolak', $rejectedBookings, false);
    ?>
<?php else: ?>
    <section class="panel section-gap"><div class="panel-heading"><div><h3>Jadwal penggunaan ruangan</h3><p><?= count($scheduleBookings) ?> jadwal menunggu atau disetujui</p></div></div>
        <?php if (!$scheduleBookings): ?><div class="empty-state">Belum ada jadwal penggunaan ruangan.</div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Kelas & jurusan</th><th>Mata kuliah / materi</th><th>Ketua asisten</th><th>Semester</th><th>Ruangan</th><th>Hari & waktu</th><th>Tanggal pertemuan</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($scheduleBookings as $booking): ?>
            <?php $details = $bookingDetails[(int) $booking['id']]; ?>
            <tr>
                <td><strong><?= e($booking['class_name']) ?></strong><small>Jurusan <?= e($booking['department_name'] ?: 'Belum dicatat') ?></small></td>
                <td><?php if ($details['materials']): ?><strong><?= count($details['materials']) ?> materi</strong><?php foreach ($details['materials'] as $material): ?><small><?= e($material['material_name']) ?> · <?= e($material['meeting_count']) ?> pertemuan</small><?php endforeach; ?><?php else: ?><strong><?= e($booking['course_name']) ?></strong><small>Data materi lama</small><?php endif; ?></td>
                <td><?= e($booking['user_name']) ?></td><td><?= e($booking['semester_name']) ?></td><td><?= e($booking['room_name']) ?></td>
                <td><?= e($booking['day_of_week']) ?><small><?= e(substr($booking['start_time'], 0, 5)) ?>–<?= e(substr($booking['end_time'], 0, 5)) ?></small></td>
                <td><?php if ($details['meetings']): ?><strong><?= count($details['meetings']) ?> tanggal</strong><small><?= e(date('d/m/Y', strtotime($details['meetings'][0]['scheduled_date']))) ?> – <?= e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) ?></small><details class="meeting-dates"><summary>Lihat semua tanggal</summary><ol><?php foreach ($details['meetings'] as $meeting): ?><li>Minggu <?= e($meeting['week_number']) ?> · <?= e(date('d/m/Y', strtotime($meeting['scheduled_date']))) ?></li><?php endforeach; ?></ol></details><?php else: ?><span class="muted">Tanggal belum tersedia</span><?php endif; ?></td>
                <td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(booking_status($booking['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>

    <section class="panel section-gap"><div class="panel-heading"><div><h3>Pemesanan saya</h3><p><?= count($myBookings) ?> pemesanan tercatat</p></div></div>
        <?php if (!$myBookings): ?><div class="empty-state">Belum ada pemesanan ruangan yang diajukan oleh akun Anda.</div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Kelas & jurusan</th><th>Mata kuliah / materi</th><th>Ketua asisten</th><th>Semester</th><th>Ruangan</th><th>Hari & waktu</th><th>Tanggal pertemuan</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($myBookings as $booking): ?>
            <?php $details = $bookingDetails[(int) $booking['id']]; ?>
            <tr>
                <td><strong><?= e($booking['class_name']) ?></strong><small>Jurusan <?= e($booking['department_name'] ?: 'Belum dicatat') ?></small></td>
                <td><?php if ($details['materials']): ?><strong><?= count($details['materials']) ?> materi</strong><?php foreach ($details['materials'] as $material): ?><small><?= e($material['material_name']) ?> · <?= e($material['meeting_count']) ?> pertemuan</small><?php endforeach; ?><?php else: ?><strong><?= e($booking['course_name']) ?></strong><small>Data materi lama</small><?php endif; ?></td>
                <td><?= e($booking['user_name']) ?></td><td><?= e($booking['semester_name']) ?></td><td><?= e($booking['room_name']) ?></td>
                <td><?= e($booking['day_of_week']) ?><small><?= e(substr($booking['start_time'], 0, 5)) ?>–<?= e(substr($booking['end_time'], 0, 5)) ?></small></td>
                <td><?php if ($details['meetings']): ?><strong><?= count($details['meetings']) ?> tanggal</strong><small><?= e(date('d/m/Y', strtotime($details['meetings'][0]['scheduled_date']))) ?> – <?= e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) ?></small><details class="meeting-dates"><summary>Lihat semua tanggal</summary><ol><?php foreach ($details['meetings'] as $meeting): ?><li>Minggu <?= e($meeting['week_number']) ?> · <?= e(date('d/m/Y', strtotime($meeting['scheduled_date']))) ?></li><?php endforeach; ?></ol></details><?php else: ?><span class="muted">Tanggal belum tersedia</span><?php endif; ?></td>
                <td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(booking_status($booking['status'])) ?></span><?php if ($booking['status'] === 'approved' && $details['meetings']): ?><small class="booking-approved-until">Dapat digunakan sampai <?= e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) ?></small><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>
<?php endif; ?>
<?php if (is_admin()): ?>
    <section class="panel section-gap">
        <div class="panel-heading"><div><h3>Tempat sampah pemesanan</h3><p><?= count($trashedBookings) ?> pengajuan dari akun ketua asisten yang ada di tempat sampah. Pulihkan akun untuk mengembalikan seluruh pengajuannya.</p></div></div>
        <?php if (!$trashedBookings): ?>
            <div class="empty-state">Tidak ada pengajuan dari akun di tempat sampah.</div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Kelas & jurusan</th><th>Mata kuliah / materi</th><th>Ketua asisten</th><th>Semester</th><th>Ruangan</th><th>Hari & waktu</th><th>Tanggal pertemuan</th><th>Status</th><th>Akun</th></tr></thead><tbody>
            <?php foreach ($trashedBookings as $booking): ?>
                <tr>
                    <?php $details = $bookingDetails[(int) $booking['id']]; ?>
                    <td><strong><?= e($booking['class_name']) ?></strong><small>Jurusan <?= e($booking['department_name'] ?: 'Belum dicatat') ?></small></td>
                    <td><?php if ($details['materials']): ?><strong><?= count($details['materials']) ?> materi</strong><?php foreach ($details['materials'] as $material): ?><small><?= e($material['material_name']) ?> · <?= e($material['meeting_count']) ?> pertemuan</small><?php endforeach; ?><?php else: ?><strong><?= e($booking['course_name']) ?></strong><small>Data materi lama</small><?php endif; ?></td>
                    <td><?= e($booking['user_name']) ?></td>
                    <td><?= e($booking['semester_name']) ?></td>
                    <td><?= e($booking['room_name']) ?></td>
                    <td><?= e($booking['day_of_week']) ?><small><?= e(substr($booking['start_time'], 0, 5)) ?>–<?= e(substr($booking['end_time'], 0, 5)) ?></small></td>
                    <td><?php if ($details['meetings']): ?><strong><?= count($details['meetings']) ?> tanggal</strong><small><?= e(date('d/m/Y', strtotime($details['meetings'][0]['scheduled_date']))) ?> – <?= e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) ?></small><details class="meeting-dates"><summary>Lihat semua tanggal</summary><ol><?php foreach ($details['meetings'] as $meeting): ?><li>Minggu <?= e($meeting['week_number']) ?> · <?= e(date('d/m/Y', strtotime($meeting['scheduled_date']))) ?></li><?php endforeach; ?></ol></details><?php else: ?><span class="muted">Tanggal belum tersedia</span><?php endif; ?></td>
                    <td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(booking_status($booking['status'])) ?></span></td>
                    <td>
                        <form method="post" data-confirm="Pulihkan akun <?= e($booking['user_name']) ?>? Semua pengajuan akun ini akan kembali ke daftar aktif.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="restore_user">
                            <input type="hidden" name="return_page" value="bookings">
                            <input type="hidden" name="id" value="<?= e($booking['user_id']) ?>">
                            <button class="text-button" type="submit">Pulihkan akun</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
