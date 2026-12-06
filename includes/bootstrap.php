<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $page = 'dashboard', array $query = []): never
{
    header('Location: index.php?' . http_build_query(['page' => $page] + $query));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('login');
    }
}

function require_role(string $role): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}

function post_string(string $key, int $maxLength = 255): string
{
    $value = trim(post_scalar_string($key, ''));
    if ($value === '' || mb_strlen($value) > $maxLength) {
        throw new InvalidArgumentException("Kolom {$key} wajib diisi (maksimal {$maxLength} karakter).");
    }
    return $value;
}

function post_scalar_string(string $key, ?string $default = null): string
{
    if (!array_key_exists($key, $_POST)) {
        if ($default !== null) {
            return $default;
        }
        throw new InvalidArgumentException("Nilai {$key} tidak valid.");
    }

    if (!is_string($_POST[$key])) {
        throw new InvalidArgumentException("Nilai {$key} harus berupa teks.");
    }

    return $_POST[$key];
}

function post_optional_string(string $key, int $maxLength): string
{
    $value = trim(post_scalar_string($key, ''));
    if (mb_strlen($value) > $maxLength) {
        throw new InvalidArgumentException("Kolom {$key} maksimal {$maxLength} karakter.");
    }
    return $value;
}

function post_integer(string $key, ?int $default = null): int
{
    $value = post_scalar_string($key, $default === null ? null : (string) $default);
    if ($value === '' && $default !== null) {
        return $default;
    }

    $integer = filter_var($value, FILTER_VALIDATE_INT);
    if ($integer === false) {
        throw new InvalidArgumentException("Nilai {$key} harus berupa bilangan bulat.");
    }

    return $integer;
}

function post_id(string $key, bool $allowZero = false): int
{
    $id = post_integer($key, $allowZero ? 0 : null);
    if ($id < 1 && !$allowZero) {
        throw new InvalidArgumentException("Nilai {$key} harus berupa ID positif.");
    }

    return $id;
}

function post_checkbox(string $key): bool
{
    if (!array_key_exists($key, $_POST)) {
        return false;
    }

    if (!is_string($_POST[$key]) || $_POST[$key] !== '1') {
        throw new InvalidArgumentException("Nilai {$key} tidak valid.");
    }

    return true;
}

function post_string_array(string $key, bool $optional = false): array
{
    if (!array_key_exists($key, $_POST) && $optional) {
        return [];
    }

    $values = $_POST[$key] ?? null;
    if (!is_array($values) || !array_is_list($values)) {
        throw new InvalidArgumentException("Nilai {$key} harus berupa daftar teks.");
    }

    foreach ($values as $value) {
        if (!is_string($value)) {
            throw new InvalidArgumentException("Setiap nilai {$key} harus berupa teks.");
        }
    }

    return $values;
}

function post_integer_array(string $key, bool $optional = false): array
{
    $values = post_string_array($key, $optional);
    $integers = [];
    foreach ($values as $value) {
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer < 1) {
            throw new InvalidArgumentException("Setiap nilai {$key} harus berupa ID yang valid.");
        }
        $integers[] = (int) $integer;
    }

    return array_values(array_unique($integers));
}

function query_integer(string $key): ?int
{
    $value = $_GET[$key] ?? null;
    if (!is_string($value) || $value === '') {
        return null;
    }

    $integer = filter_var($value, FILTER_VALIDATE_INT);
    return $integer === false ? null : (int) $integer;
}

function query_text(string $key, int $maxLength = 100): string
{
    $value = $_GET[$key] ?? null;
    if (!is_string($value)) {
        return '';
    }

    return mb_substr(trim($value), 0, $maxLength);
}

function query_like_pattern(string $value): string
{
    return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function post_return_search(string $page): array
{
    $allowedKeys = match ($page) {
        'labs' => ['building_search', 'room_search', 'facility_search'],
        'semesters' => ['semester_search'],
        'users' => ['user_search', 'trash_search'],
        default => [],
    };
    $rawQuery = $_POST['return_search'] ?? null;
    if (!is_string($rawQuery) || $rawQuery === '' || strlen($rawQuery) > 1024) {
        return [];
    }

    parse_str($rawQuery, $values);
    $filters = [];
    foreach ($allowedKeys as $key) {
        if (isset($values[$key]) && is_string($values[$key])) {
            $value = mb_substr(trim($values[$key]), 0, 100);
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }
    }

    return $filters;
}

function post_return_page(string $default = 'dashboard'): string
{
    $page = $_POST['return_page'] ?? null;
    $allowed = ['dashboard', 'login', 'labs', 'users', 'bookings', 'complaints', 'semesters'];
    return is_string($page) && in_array($page, $allowed, true) ? $page : $default;
}

function valid_time(string $time): bool
{
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
}

function booking_meeting_dates(string $semesterStartsOn, string $semesterEndsOn, string $day, int $count): array
{
    $dayNumbers = [
        'Senin' => 1,
        'Selasa' => 2,
        'Rabu' => 3,
        'Kamis' => 4,
        'Jumat' => 5,
        'Sabtu' => 6,
        'Minggu' => 7,
    ];
    if (!isset($dayNumbers[$day]) || $count < 1 || $count > 10) {
        throw new InvalidArgumentException('Jumlah atau hari pertemuan tidak valid.');
    }

    $semesterStart = DateTimeImmutable::createFromFormat('!Y-m-d', $semesterStartsOn);
    $semesterEnd = DateTimeImmutable::createFromFormat('!Y-m-d', $semesterEndsOn);
    if (!$semesterStart || !$semesterEnd || $semesterEnd < $semesterStart) {
        throw new InvalidArgumentException('Rentang tanggal semester tidak valid.');
    }

    $meetings = [];
    $today = new DateTimeImmutable('today');
    for ($week = 3; $week <= 13 && count($meetings) < $count; $week++) {
        if ($week === 10) {
            continue;
        }

        $weekStart = $semesterStart->modify('+' . (($week - 1) * 7) . ' days');
        $offset = ($dayNumbers[$day] - (int) $weekStart->format('N') + 7) % 7;
        $date = $weekStart->modify('+' . $offset . ' days');
        if ($date < $today || $date > $semesterEnd) {
            continue;
        }

        $meetings[] = [
            'meeting_number' => count($meetings) + 1,
            'week_number' => $week,
            'scheduled_date' => $date->format('Y-m-d'),
        ];
    }

    if (count($meetings) !== $count) {
        throw new InvalidArgumentException('Tidak cukup tanggal pertemuan yang tersisa. Tanggal praktikum harus masih berada dalam semester dan belum lewat.');
    }

    return $meetings;
}

function load_booking_details(PDO $pdo, array $bookings): array
{
    $bookingIds = array_values(array_unique(array_map(
        static fn (array $booking): int => (int) $booking['id'],
        $bookings
    )));
    if (!$bookingIds) {
        return [];
    }

    $details = [];
    foreach ($bookingIds as $bookingId) {
        $details[$bookingId] = ['materials' => [], 'meetings' => []];
    }
    $placeholders = implode(',', array_fill(0, count($bookingIds), '?'));

    $stmt = $pdo->prepare(
        "SELECT booking_id, material_name, meeting_count
         FROM booking_materials
         WHERE booking_id IN ({$placeholders})
         ORDER BY booking_id, sort_order, id"
    );
    $stmt->execute($bookingIds);
    foreach ($stmt->fetchAll() as $material) {
        $details[(int) $material['booking_id']]['materials'][] = $material;
    }

    $stmt = $pdo->prepare(
        "SELECT booking_id, meeting_number, week_number, scheduled_date
         FROM booking_meetings
         WHERE booking_id IN ({$placeholders})
         ORDER BY booking_id, meeting_number"
    );
    $stmt->execute($bookingIds);
    foreach ($stmt->fetchAll() as $meeting) {
        $details[(int) $meeting['booking_id']]['meetings'][] = $meeting;
    }

    return $details;
}

function valid_account_password(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/^[A-Za-z0-9]+$/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function booking_status(string $status): string
{
    return ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$status] ?? $status;
}

function complaint_status(string $status): string
{
    return ['reported' => 'Dilaporkan', 'processing' => 'Diproses', 'handling' => 'Sedang Ditangani', 'resolved' => 'Selesai'][$status] ?? $status;
}

function next_complaint_status(string $status): ?string
{
    return ['reported' => 'processing', 'processing' => 'handling', 'handling' => 'resolved'][$status] ?? null;
}
