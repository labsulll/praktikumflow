<?php
$userId = (int) current_user()['id'];
if (is_admin()) {
    $stats = [
        ['label' => 'Laboratorium', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM rooms WHERE is_lab = 1')->fetchColumn(), 'icon' => '▦', 'tone' => 'blue'],
        ['label' => 'Ketua Asisten', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'ketua_asisten' AND is_active = 1")->fetchColumn(), 'icon' => '♙', 'tone' => 'purple'],
        ['label' => 'Total Pemesanan', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM bookings b JOIN users u ON u.id = b.user_id WHERE u.is_active = 1')->fetchColumn(), 'icon' => '▣', 'tone' => 'orange'],
        ['label' => 'Menunggu Persetujuan', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM bookings b JOIN users u ON u.id = b.user_id WHERE b.status = 'pending' AND u.is_active = 1")->fetchColumn(), 'icon' => '◷', 'tone' => 'yellow'],
        ['label' => 'Laporan Belum Selesai', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM complaints c JOIN users u ON u.id = c.user_id WHERE c.status <> 'resolved' AND u.is_active = 1")->fetchColumn(), 'icon' => '⚑', 'tone' => 'red'],
    ];
    $recentBookings = $pdo->query(
        'SELECT b.id, b.course_name, b.class_name, b.department_name, b.day_of_week, b.start_time, b.status, r.name AS room_name, u.name AS user_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.user_id
         WHERE u.is_active = 1
         ORDER BY b.created_at DESC LIMIT 5'
    )->fetchAll();
    $recentComplaints = $pdo->query(
        'SELECT c.title, c.status, c.reported_at, r.name AS room_name, u.name AS user_name
         FROM complaints c JOIN rooms r ON r.id = c.room_id JOIN users u ON u.id = c.user_id
         WHERE u.is_active = 1
         ORDER BY c.created_at DESC LIMIT 5'
    )->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
    $stmt->execute([$userId]);
    $myBookings = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'approved'");
    $stmt->execute([$userId]);
    $approved = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$userId]);
    $pending = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM complaints WHERE user_id = ?');
    $stmt->execute([$userId]);
    $myComplaints = (int) $stmt->fetchColumn();
    $stats = [
        ['label' => 'Pemesanan Saya', 'value' => $myBookings, 'icon' => '▣', 'tone' => 'blue'],
        ['label' => 'Disetujui', 'value' => $approved, 'icon' => '✓', 'tone' => 'green'],
        ['label' => 'Menunggu', 'value' => $pending, 'icon' => '◷', 'tone' => 'yellow'],
        ['label' => 'Laporan Kendala', 'value' => $myComplaints, 'icon' => '⚑', 'tone' => 'red'],
    ];
    $stmt = $pdo->prepare(
        "SELECT b.id, b.course_name, b.class_name, b.department_name, b.day_of_week, b.start_time, b.end_time, b.status, r.name AS room_name, s.name AS semester_name
         FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN semesters s ON s.id = b.semester_id
         WHERE b.user_id = ? ORDER BY FIELD(b.day_of_week, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), b.start_time LIMIT 8"
    );
    $stmt->execute([$userId]);
    $mySchedule = $stmt->fetchAll();
}
$dashboardBookings = is_admin() ? $recentBookings : $mySchedule;
$bookingDetails = load_booking_details($pdo, $dashboardBookings);
?>
<section class="welcome-row">
    <div><span class="eyebrow">RINGKASAN</span><h2>Halo, <?= e(explode(' ', current_user()['name'])[0]) ?> 👋</h2><p><?= is_admin() ? 'Pantau aktivitas laboratorium dan tindak lanjuti pengajuan terbaru.' : 'Berikut ringkasan jadwal praktikum dan laporan Anda.' ?></p></div>
    <?php if (!is_admin()): ?><a class="button button-primary" href="index.php?page=bookings">Ajukan pemesanan <span>＋</span></a><?php endif; ?>
</section>
<section class="stats-grid <?= is_admin() ? 'stats-five' : '' ?>">
    <?php foreach ($stats as $stat): ?>
        <article class="stat-card"><div class="stat-icon tone-<?= e($stat['tone']) ?>"><?= e($stat['icon']) ?></div><div><span><?= e($stat['label']) ?></span><strong><?= e($stat['value']) ?></strong></div></article>
    <?php endforeach; ?>
</section>
<?php if (is_admin()): ?>
    <div class="dashboard-grid">
        <section class="panel"><div class="panel-heading"><div><h3>Pemesanan terbaru</h3><p>Pengajuan dari ketua asisten</p></div><a class="text-link" href="index.php?page=bookings">Lihat semua →</a></div>
            <?php if (!$recentBookings): ?><div class="empty-state">Belum ada pengajuan pemesanan.</div><?php else: ?>
                <div class="table-wrap"><table><thead><tr><th>Kelas & materi</th><th>Ketua asisten</th><th>Jurusan</th><th>Jadwal</th><th>Pemakaian sampai</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($recentBookings as $booking): ?><?php $details = $bookingDetails[(int) $booking['id']]; ?><tr><td><strong><?= e($booking['class_name']) ?> · <?= e($booking['room_name']) ?></strong><?php if ($details['materials']): ?><?php foreach ($details['materials'] as $material): ?><small><?= e($material['material_name']) ?> · <?= e($material['meeting_count']) ?> pertemuan</small><?php endforeach; ?><?php else: ?><small><?= e($booking['course_name']) ?></small><?php endif; ?></td><td><?= e($booking['user_name']) ?></td><td><?= e($booking['department_name'] ?: 'Belum dicatat') ?></td><td><?= e($booking['day_of_week']) ?>, <?= e(substr($booking['start_time'], 0, 5)) ?></td><td><?= $details['meetings'] ? e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) : '—' ?></td><td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(booking_status($booking['status'])) ?></span></td></tr><?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </section>
        <section class="panel"><div class="panel-heading"><div><h3>Laporan terbaru</h3><p>Kendala fasilitas laboratorium</p></div><a class="text-link" href="index.php?page=complaints">Lihat semua →</a></div>
            <?php if (!$recentComplaints): ?><div class="empty-state">Belum ada laporan kendala.</div><?php else: ?>
                <div class="compact-list"><?php foreach ($recentComplaints as $complaint): ?><div class="compact-item"><span class="list-dot"></span><div><strong><?= e($complaint['title']) ?></strong><small><?= e($complaint['room_name']) ?> · <?= e($complaint['user_name']) ?></small></div><span class="badge badge-<?= e($complaint['status']) ?>"><?= e(complaint_status($complaint['status'])) ?></span></div><?php endforeach; ?></div>
            <?php endif; ?>
        </section>
    </div>
<?php else: ?>
    <section class="panel"><div class="panel-heading"><div><h3>Jadwal praktikum saya</h3><p>Tanggal pertemuan yang diajukan selama semester</p></div><a class="text-link" href="index.php?page=bookings">Kelola pemesanan →</a></div>
        <?php if (!$mySchedule): ?><div class="empty-state">Belum ada jadwal. Ajukan pemesanan ruangan untuk memulai.</div><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Kelas</th><th>Materi & sesi</th><th>Jurusan</th><th>Semester</th><th>Ruangan</th><th>Hari & waktu</th><th>Pemakaian sampai</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($mySchedule as $booking): ?><?php $details = $bookingDetails[(int) $booking['id']]; ?><tr><td><?= e($booking['class_name']) ?></td><td><?php if ($details['materials']): ?><?php foreach ($details['materials'] as $material): ?><small><?= e($material['material_name']) ?> · <?= e($material['meeting_count']) ?> pertemuan</small><?php endforeach; ?><?php else: ?><?= e($booking['course_name']) ?><?php endif; ?></td><td><?= e($booking['department_name'] ?: 'Belum dicatat') ?></td><td><?= e($booking['semester_name']) ?></td><td><?= e($booking['room_name']) ?></td><td><?= e($booking['day_of_week']) ?><small><?= e(substr($booking['start_time'], 0, 5)) ?>–<?= e(substr($booking['end_time'], 0, 5)) ?></small></td><td><?= $details['meetings'] ? e(date('d/m/Y', strtotime($details['meetings'][count($details['meetings']) - 1]['scheduled_date']))) : '—' ?></td><td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(booking_status($booking['status'])) ?></span></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
