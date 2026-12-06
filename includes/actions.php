<?php
declare(strict_types=1);

function handle_post(PDO $pdo): void
{
    verify_csrf();

    try {
        $action = post_string('action', 50);
        switch ($action) {
            case 'login':
                $email = trim(post_scalar_string('email', ''));
                $password = post_scalar_string('password', '');
                $stmt = $pdo->prepare('SELECT id, name, npm, class_name, email, password, role FROM users WHERE email = ? AND is_active = 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                if (!$user || !valid_account_password($password) || !password_verify($password, $user['password'])) {
                    throw new InvalidArgumentException('Email atau kata sandi tidak sesuai.');
                }
                session_regenerate_id(true);
                unset($user['password']);
                $_SESSION['user'] = $user;
                redirect('dashboard');

            case 'logout':
                $_SESSION = [];
                session_destroy();
                redirect('login');

            case 'save_building':
                require_role('admin');
                $id = post_id('id', true);
                $name = post_string('name', 100);
                $location = post_optional_string('location', 180);
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE buildings SET name = ?, location = ? WHERE id = ?');
                    $stmt->execute([$name, $location ?: null, $id]);
                    if ($stmt->rowCount() === 0) {
                        $existingBuilding = $pdo->prepare('SELECT id FROM buildings WHERE id = ?');
                        $existingBuilding->execute([$id]);
                        if (!$existingBuilding->fetch()) {
                            throw new InvalidArgumentException('Data gedung tidak ditemukan.');
                        }
                    }
                } else {
                    $stmt = $pdo->prepare('INSERT INTO buildings (name, location) VALUES (?, ?)');
                    $stmt->execute([$name, $location ?: null]);
                }
                flash('success', 'Data gedung berhasil disimpan.');
                redirect('labs', post_return_search('labs'));

            case 'delete_building':
                require_role('admin');
                $stmt = $pdo->prepare('DELETE FROM buildings WHERE id = ?');
                $stmt->execute([post_id('id')]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Data gedung tidak ditemukan.');
                }
                flash('success', 'Data gedung berhasil dihapus.');
                redirect('labs', post_return_search('labs'));

            case 'save_facility':
                require_role('admin');
                $id = post_id('id', true);
                $name = post_string('name', 100);
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE facilities SET name = ? WHERE id = ?');
                    $stmt->execute([$name, $id]);
                    if ($stmt->rowCount() === 0) {
                        $existingFacility = $pdo->prepare('SELECT id FROM facilities WHERE id = ?');
                        $existingFacility->execute([$id]);
                        if (!$existingFacility->fetch()) {
                            throw new InvalidArgumentException('Data fasilitas tidak ditemukan.');
                        }
                    }
                } else {
                    $stmt = $pdo->prepare('INSERT INTO facilities (name) VALUES (?)');
                    $stmt->execute([$name]);
                }
                flash('success', 'Data fasilitas berhasil disimpan.');
                redirect('labs', post_return_search('labs'));

            case 'delete_facility':
                require_role('admin');
                $stmt = $pdo->prepare('DELETE FROM facilities WHERE id = ?');
                $stmt->execute([post_id('id')]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Data fasilitas tidak ditemukan.');
                }
                flash('success', 'Data fasilitas berhasil dihapus.');
                redirect('labs', post_return_search('labs'));

            case 'save_room':
                require_role('admin');
                $id = post_id('id', true);
                $name = post_string('name', 100);
                $buildingId = post_id('building_id');
                $floor = post_integer('floor');
                $capacity = post_integer('capacity');
                if (!$buildingId || $floor === false || $floor < 0 || !$capacity || $capacity < 1) {
                    throw new InvalidArgumentException('Gedung, lantai, dan kapasitas harus diisi dengan benar.');
                }
                $isLab = post_checkbox('is_lab') ? 1 : 0;
                $facilityIds = post_integer_array('facilities', true);

                $pdo->beginTransaction();
                $params = [$buildingId, $floor, $name, $capacity, $isLab];
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE rooms SET building_id = ?, floor = ?, name = ?, capacity = ?, is_lab = ? WHERE id = ?');
                    $stmt->execute([...$params, $id]);
                    $roomId = $id;
                } else {
                    $stmt = $pdo->prepare('INSERT INTO rooms (building_id, floor, name, capacity, is_lab) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute($params);
                    $roomId = (int) $pdo->lastInsertId();
                }
                $pdo->prepare('DELETE FROM room_facilities WHERE room_id = ?')->execute([$roomId]);
                if ($facilityIds) {
                    $facilityStmt = $pdo->prepare('INSERT INTO room_facilities (room_id, facility_id) VALUES (?, ?)');
                    foreach ($facilityIds as $facilityId) {
                        $facilityStmt->execute([$roomId, $facilityId]);
                    }
                }
                if ($id > 0 && $stmt->rowCount() === 0) {
                    $existingRoom = $pdo->prepare('SELECT id FROM rooms WHERE id = ?');
                    $existingRoom->execute([$id]);
                    if (!$existingRoom->fetch()) {
                        throw new InvalidArgumentException('Data ruangan tidak ditemukan.');
                    }
                }
                $pdo->commit();
                flash('success', 'Data ruangan berhasil disimpan.');
                redirect('labs', post_return_search('labs'));

            case 'delete_room':
                require_role('admin');
                $stmt = $pdo->prepare('DELETE FROM rooms WHERE id = ?');
                $stmt->execute([post_id('id')]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Data ruangan tidak ditemukan.');
                }
                flash('success', 'Data ruangan berhasil dihapus.');
                redirect('labs', post_return_search('labs'));

            case 'save_user':
                require_role('admin');
                $id = post_id('id', true);
                $name = post_string('name', 120);
                $npm = post_string('npm', 30);
                $className = post_string('class_name', 60);
                $email = filter_var(trim(post_scalar_string('email', '')), FILTER_VALIDATE_EMAIL);
                $password = post_scalar_string('password', '');
                if (!$email) {
                    throw new InvalidArgumentException('Alamat email tidak valid.');
                }
                if ($id > 0) {
                    $existingUser = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'ketua_asisten'");
                    $existingUser->execute([$id]);
                    if (!$existingUser->fetch()) {
                        throw new InvalidArgumentException('Akun ketua asisten tidak ditemukan.');
                    }
                    if ($password !== '') {
                        if (!valid_account_password($password)) {
                            throw new InvalidArgumentException('Kata sandi minimal 8 karakter dan harus mengandung huruf kecil, huruf kapital, serta angka.');
                        }
                        $stmt = $pdo->prepare("UPDATE users SET name = ?, npm = ?, class_name = ?, email = ?, password = ?, role = 'ketua_asisten' WHERE id = ?");
                        $stmt->execute([$name, $npm, $className, $email, password_hash($password, PASSWORD_DEFAULT), $id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET name = ?, npm = ?, class_name = ?, email = ?, role = 'ketua_asisten' WHERE id = ?");
                        $stmt->execute([$name, $npm, $className, $email, $id]);
                    }
                } else {
                    if (!valid_account_password($password)) {
                        throw new InvalidArgumentException('Kata sandi minimal 8 karakter dan harus mengandung huruf kecil, huruf kapital, serta angka.');
                    }
                    $stmt = $pdo->prepare("INSERT INTO users (name, npm, class_name, email, password, role) VALUES (?, ?, ?, ?, ?, 'ketua_asisten')");
                    $stmt->execute([$name, $npm, $className, $email, password_hash($password, PASSWORD_DEFAULT)]);
                }
                flash('success', 'Akun ketua asisten berhasil disimpan.');
                redirect('users', post_return_search('users'));

            case 'delete_user':
                require_role('admin');
                $id = post_id('id');
                if ($id === (int) current_user()['id']) {
                    throw new InvalidArgumentException('Akun yang sedang digunakan tidak dapat dihapus.');
                }
                $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? AND role = 'ketua_asisten' AND is_active = 1");
                $stmt->execute([$id]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Akun ketua asisten tidak ditemukan atau sudah ada di tempat sampah.');
                }
                flash('success', 'Akun dipindahkan ke tempat sampah. Data pemesanan dan laporan tetap tersimpan.');
                redirect('users', post_return_search('users'));

            case 'restore_user':
                require_role('admin');
                $id = post_id('id');
                $pdo->beginTransaction();
                $trashedUser = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'ketua_asisten' AND is_active = 0 FOR UPDATE");
                $trashedUser->execute([$id]);
                if (!$trashedUser->fetch()) {
                    throw new InvalidArgumentException('Akun ketua asisten tidak ditemukan di tempat sampah.');
                }

                $bookingStmt = $pdo->prepare(
                    "SELECT id, room_id, semester_id, start_time, end_time
                     FROM bookings
                     WHERE user_id = ? AND status IN ('pending', 'approved')
                     ORDER BY room_id, id"
                );
                $bookingStmt->execute([$id]);
                $bookingsToRestore = $bookingStmt->fetchAll();
                $roomIds = array_values(array_unique(array_map(
                    static fn (array $booking): int => (int) $booking['room_id'],
                    $bookingsToRestore
                )));
                sort($roomIds);
                $lockRoom = $pdo->prepare('SELECT id FROM rooms WHERE id = ? FOR UPDATE');
                foreach ($roomIds as $roomId) {
                    $lockRoom->execute([$roomId]);
                    if (!$lockRoom->fetch()) {
                        throw new InvalidArgumentException('Ruangan pada pemesanan lama tidak ditemukan; akun tidak dipulihkan.');
                    }
                }

                foreach ($bookingsToRestore as $booking) {
                    $meetingStmt = $pdo->prepare('SELECT scheduled_date FROM booking_meetings WHERE booking_id = ? ORDER BY meeting_number');
                    $meetingStmt->execute([(int) $booking['id']]);
                    $meetingDates = $meetingStmt->fetchAll(PDO::FETCH_COLUMN);
                    if (!$meetingDates) {
                        continue;
                    }

                    $datePlaceholders = implode(',', array_fill(0, count($meetingDates), '?'));
                    $overlapStmt = $pdo->prepare(
                        "SELECT b.id, r.name AS room_name, bm.scheduled_date
                         FROM booking_meetings bm
                         JOIN bookings b ON b.id = bm.booking_id
                         JOIN users u ON u.id = b.user_id
                         JOIN rooms r ON r.id = b.room_id
                         WHERE b.room_id = ? AND b.semester_id = ? AND b.user_id <> ?
                           AND b.status IN ('pending', 'approved') AND u.is_active = 1
                           AND b.start_time < ? AND b.end_time > ?
                           AND bm.scheduled_date IN ({$datePlaceholders})
                         LIMIT 1 FOR UPDATE"
                    );
                    $overlapStmt->execute([
                        (int) $booking['room_id'],
                        (int) $booking['semester_id'],
                        $id,
                        $booking['end_time'],
                        $booking['start_time'],
                        ...$meetingDates,
                    ]);
                    $conflict = $overlapStmt->fetch();
                    if ($conflict) {
                        throw new InvalidArgumentException(
                            'Akun tidak dapat dipulihkan karena pemesanan lama bertabrakan di ' .
                            $conflict['room_name'] . ' pada ' . date('d/m/Y', strtotime($conflict['scheduled_date'])) .
                            ' dengan jadwal Menunggu atau Disetujui lainnya.'
                        );
                    }
                }

                $stmt = $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ? AND role = 'ketua_asisten' AND is_active = 0");
                $stmt->execute([$id]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Akun ketua asisten tidak ditemukan di tempat sampah.');
                }
                $pdo->commit();
                flash('success', 'Akun ketua asisten berhasil dipulihkan.');
                $returnPage = post_return_page('users');
                $destination = in_array($returnPage, ['bookings', 'complaints'], true) ? $returnPage : 'users';
                redirect($destination, $destination === 'users' ? post_return_search('users') : []);

            case 'permanent_delete_user':
                require_role('admin');
                $id = post_id('id');
                $pdo->beginTransaction();
                $trashedUser = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'ketua_asisten' AND is_active = 0 FOR UPDATE");
                $trashedUser->execute([$id]);
                if (!$trashedUser->fetch()) {
                    throw new InvalidArgumentException('Akun tidak ditemukan di tempat sampah.');
                }
                $pdo->prepare('DELETE FROM complaints WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM bookings WHERE user_id = ?')->execute([$id]);
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'ketua_asisten' AND is_active = 0");
                $stmt->execute([$id]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Akun tidak ditemukan di tempat sampah.');
                }
                $pdo->commit();
                flash('success', 'Akun dan seluruh pemesanan serta laporan terkait berhasil dihapus permanen.');
                redirect('users', post_return_search('users'));

            case 'save_semester':
                require_role('admin');
                $id = post_id('id', true);
                $name = post_string('name', 80);
                $startsOn = post_scalar_string('starts_on', '');
                $endsOn = post_scalar_string('ends_on', '');
                $active = post_checkbox('is_active') ? 1 : 0;
                $startDate = DateTime::createFromFormat('Y-m-d', $startsOn);
                $endDate = DateTime::createFromFormat('Y-m-d', $endsOn);
                if (!$startDate || $startDate->format('Y-m-d') !== $startsOn ||
                    !$endDate || $endDate->format('Y-m-d') !== $endsOn || $endsOn < $startsOn) {
                    throw new InvalidArgumentException('Tanggal mulai dan selesai semester tidak valid.');
                }
                if ($id > 0) {
                    $existingSemester = $pdo->prepare('SELECT id FROM semesters WHERE id = ?');
                    $existingSemester->execute([$id]);
                    if (!$existingSemester->fetch()) {
                        throw new InvalidArgumentException('Data semester tidak ditemukan.');
                    }
                }
                $pdo->beginTransaction();
                if ($active) {
                    $pdo->exec('UPDATE semesters SET is_active = 0');
                }
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE semesters SET name = ?, starts_on = ?, ends_on = ?, is_active = ? WHERE id = ?');
                    $stmt->execute([$name, $startsOn, $endsOn, $active, $id]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO semesters (name, starts_on, ends_on, is_active) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$name, $startsOn, $endsOn, $active]);
                }
                $pdo->commit();
                flash('success', 'Data semester berhasil disimpan.');
                redirect('semesters', post_return_search('semesters'));

            case 'delete_semester':
                require_role('admin');
                $stmt = $pdo->prepare('DELETE FROM semesters WHERE id = ?');
                $stmt->execute([post_id('id')]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Semester tidak ditemukan.');
                }
                flash('success', 'Semester berhasil dihapus.');
                redirect('semesters', post_return_search('semesters'));

            case 'save_booking':
                require_role('ketua_asisten');
                $className = post_string('class_name', 60);
                $departmentName = post_string('department_name', 120);
                $materialNames = post_string_array('material_names');
                $materialMeetingCounts = post_string_array('material_meetings');
                $customMeetingCounts = post_string_array('material_custom_meetings');
                if (count($materialNames) < 1 || count($materialNames) > 6 ||
                    count($materialNames) !== count($materialMeetingCounts) ||
                    count($materialNames) !== count($customMeetingCounts)) {
                    throw new InvalidArgumentException('Masukkan 1 sampai 6 materi dengan jumlah pertemuan yang sesuai.');
                }
                $materials = [];
                $totalMeetings = 0;
                foreach ($materialNames as $index => $materialName) {
                    if (!is_string($materialName)) {
                        throw new InvalidArgumentException('Nama materi tidak valid.');
                    }
                    $materialName = trim($materialName);
                    $meetingSelection = $materialMeetingCounts[$index] ?? null;
                    $customCountValue = $customMeetingCounts[$index] ?? null;
                    if ($materialName === '' || mb_strlen($materialName) > 150 ||
                        !is_string($meetingSelection) || !is_string($customCountValue)) {
                        throw new InvalidArgumentException('Nama materi atau jumlah pertemuan tidak valid.');
                    }
                    if (in_array($meetingSelection, ['1', '2', '3'], true) && $customCountValue === '') {
                        $meetingCount = (int) $meetingSelection;
                    } elseif ($meetingSelection === 'other') {
                        $meetingCount = filter_var($customCountValue, FILTER_VALIDATE_INT);
                        if ($meetingCount === false || $meetingCount < 4 || $meetingCount > 10) {
                            throw new InvalidArgumentException('Jumlah pertemuan lainnya harus berupa angka bulat dari 4 sampai 10.');
                        }
                    } else {
                        throw new InvalidArgumentException('Pilih jumlah pertemuan yang valid untuk setiap materi.');
                    }
                    $materials[] = ['name' => $materialName, 'meeting_count' => $meetingCount];
                    $totalMeetings += $meetingCount;
                }
                if ($totalMeetings > 10) {
                    throw new InvalidArgumentException('Total pertemuan seluruh materi maksimal 10 kali.');
                }
                $course = $materials[0]['name'];
                $semesterId = post_id('semester_id');
                $roomId = post_id('room_id');
                $day = post_scalar_string('day_of_week', '');
                $start = post_scalar_string('start_time', '');
                $end = post_scalar_string('end_time', '');
                $allowedDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                if (!$semesterId || !$roomId || !in_array($day, $allowedDays, true) ||
                    !valid_time($start) || !valid_time($end) || $start >= $end) {
                    throw new InvalidArgumentException('Lengkapi semester, ruangan, hari, dan rentang waktu yang valid.');
                }
                $pdo->beginTransaction();
                $activeSemester = $pdo->prepare('SELECT id, starts_on, ends_on FROM semesters WHERE id = ? AND is_active = 1 FOR UPDATE');
                $activeSemester->execute([$semesterId]);
                $semester = $activeSemester->fetch();
                if (!$semester) {
                    throw new InvalidArgumentException('Semester yang dipilih tidak aktif. Pilih semester aktif yang tersedia.');
                }
                $meetingDates = booking_meeting_dates(
                    $semester['starts_on'],
                    $semester['ends_on'],
                    $day,
                    $totalMeetings
                );
                $roomStmt = $pdo->prepare('SELECT id FROM rooms WHERE id = ? AND is_lab = 1 FOR UPDATE');
                $roomStmt->execute([$roomId]);
                if (!$roomStmt->fetch()) {
                    throw new InvalidArgumentException('Ruangan laboratorium tidak ditemukan.');
                }
                $datePlaceholders = implode(',', array_fill(0, count($meetingDates), '?'));
                $overlap = $pdo->prepare(
                    "SELECT b.id FROM booking_meetings bm
                     JOIN bookings b ON b.id = bm.booking_id
                     JOIN users u ON u.id = b.user_id
                     WHERE b.room_id = ? AND b.semester_id = ?
                       AND b.status IN ('pending', 'approved') AND u.is_active = 1
                       AND b.start_time < ? AND b.end_time > ?
                       AND bm.scheduled_date IN ({$datePlaceholders})
                     LIMIT 1"
                );
                $overlap->execute([
                    $roomId,
                    $semesterId,
                    $end,
                    $start,
                    ...array_column($meetingDates, 'scheduled_date'),
                ]);
                if ($overlap->fetch()) {
                    throw new InvalidArgumentException('Jadwal bentrok: ruangan sudah memiliki pengajuan menunggu atau disetujui pada salah satu tanggal pertemuan.');
                }
                $stmt = $pdo->prepare(
                    "INSERT INTO bookings (user_id, room_id, semester_id, course_name, class_name, department_name, day_of_week, start_time, end_time, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
                );
                $stmt->execute([(int) current_user()['id'], $roomId, $semesterId, $course, $className, $departmentName, $day, $start, $end]);
                $bookingId = (int) $pdo->lastInsertId();

                $materialStmt = $pdo->prepare(
                    'INSERT INTO booking_materials (booking_id, material_name, meeting_count, sort_order) VALUES (?, ?, ?, ?)'
                );
                foreach ($materials as $index => $material) {
                    $materialStmt->execute([$bookingId, $material['name'], $material['meeting_count'], $index + 1]);
                }

                $meetingStmt = $pdo->prepare(
                    'INSERT INTO booking_meetings (booking_id, meeting_number, week_number, scheduled_date) VALUES (?, ?, ?, ?)'
                );
                foreach ($meetingDates as $meeting) {
                    $meetingStmt->execute([
                        $bookingId,
                        $meeting['meeting_number'],
                        $meeting['week_number'],
                        $meeting['scheduled_date'],
                    ]);
                }
                $pdo->commit();
                flash('success', 'Pengajuan pemesanan berhasil dikirim dan menunggu persetujuan admin.');
                redirect('bookings');

            case 'update_booking_status':
                require_role('admin');
                $id = post_id('id');
                $status = post_scalar_string('status', '');
                if (!in_array($status, ['approved', 'rejected'], true)) {
                    throw new InvalidArgumentException('Status pemesanan tidak valid.');
                }
                $stmt = $pdo->prepare(
                    "UPDATE bookings b JOIN users u ON u.id = b.user_id
                     SET b.status = ?
                     WHERE b.id = ? AND b.status = 'pending' AND u.is_active = 1"
                );
                $stmt->execute([$status, $id]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Pengajuan tidak ditemukan atau akun pengaju berada di tempat sampah.');
                }
                flash('success', 'Status pemesanan berhasil diperbarui.');
                redirect('bookings');

            case 'save_complaint':
                require_role('ketua_asisten');
                $roomId = post_id('room_id');
                $category = post_string('category', 80);
                $title = post_string('title', 160);
                $description = post_string('description', 3000);
                if (!$roomId || !in_array($category, ['Komputer', 'Proyektor', 'AC', 'Lampu / listrik', 'Perlengkapan praktikum', 'Lainnya'], true)) {
                    throw new InvalidArgumentException('Pilih ruangan dan kategori kendala yang valid.');
                }
                $stmt = $pdo->prepare(
                    "INSERT INTO complaints (user_id, room_id, category, title, description, reported_at, status)
                     SELECT ?, id, ?, ?, ?, CURRENT_DATE(), 'reported' FROM rooms WHERE id = ? AND is_lab = 1"
                );
                $stmt->execute([(int) current_user()['id'], $category, $title, $description, $roomId]);
                if ($stmt->rowCount() !== 1) {
                    throw new InvalidArgumentException('Ruangan laboratorium tidak ditemukan.');
                }
                flash('success', 'Laporan kendala berhasil dikirim.');
                redirect('complaints');

            case 'update_complaint_status':
                require_role('admin');
                $id = post_id('id');
                $status = post_scalar_string('status', '');
                if (!in_array($status, ['reported', 'processing', 'handling', 'resolved'], true)) {
                    throw new InvalidArgumentException('Status laporan tidak valid.');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'SELECT c.status FROM complaints c JOIN users u ON u.id = c.user_id
                     WHERE c.id = ? AND u.is_active = 1 FOR UPDATE'
                );
                $stmt->execute([$id]);
                $currentStatus = $stmt->fetchColumn();
                if (!is_string($currentStatus)) {
                    throw new InvalidArgumentException('Laporan tidak ditemukan atau akun pelapor berada di tempat sampah.');
                }
                if ($status === $currentStatus) {
                    $pdo->commit();
                    flash('success', 'Status laporan tidak berubah. Laporan tetap berstatus ' . complaint_status($status) . '.');
                    redirect('complaints');
                }
                if (next_complaint_status($currentStatus) !== $status) {
                    throw new InvalidArgumentException('Status laporan harus mengikuti urutan Dilaporkan, Diproses, Sedang Ditangani, lalu Selesai.');
                }
                $stmt = $pdo->prepare('UPDATE complaints SET status = ? WHERE id = ?');
                $stmt->execute([$status, $id]);
                flash('success', 'Status laporan berhasil diperbarui.');
                $pdo->commit();
                redirect('complaints');

            default:
                throw new InvalidArgumentException('Aksi tidak dikenali.');
        }
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $exception->getMessage());
        $returnPage = post_return_page();
        redirect($returnPage, post_return_search($returnPage));
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $exception->getCode() === '23000') {
            flash('error', 'Data tidak dapat disimpan karena duplikat atau masih digunakan oleh data lain.');
        } else {
            error_log($exception->__toString());
            flash('error', 'Terjadi kesalahan database. Periksa konfigurasi dan log PHP, lalu coba lagi.');
        }
        $returnPage = post_return_page();
        redirect($returnPage, post_return_search($returnPage));
    }
}
