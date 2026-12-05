<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/actions.php';

if ($user = current_user()) {
    $activeUser = $pdo->prepare('SELECT id, name, npm, class_name, email, role, is_active FROM users WHERE id = ?');
    $activeUser->execute([(int) $user['id']]);
    $freshUser = $activeUser->fetch();
    if (!$freshUser || (int) $freshUser['is_active'] !== 1) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        redirect('login');
    }
    $_SESSION['user'] = [
        'id' => (int) $freshUser['id'],
        'name' => $freshUser['name'],
        'npm' => $freshUser['npm'],
        'class_name' => $freshUser['class_name'],
        'email' => $freshUser['email'],
        'role' => $freshUser['role'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post($pdo);
}

$pageParameter = $_GET['page'] ?? null;
$page = is_string($pageParameter) ? $pageParameter : (current_user() ? 'dashboard' : 'login');
$publicPages = ['login'];
$adminPages = ['dashboard', 'labs', 'users', 'bookings', 'complaints', 'semesters'];
$assistantPages = ['dashboard', 'labs', 'bookings', 'complaints', 'profile'];

if (!current_user() && !in_array($page, $publicPages, true)) {
    redirect('login');
}
if (current_user() && $page === 'login') {
    redirect('dashboard');
}
if (current_user()) {
    $allowed = is_admin() ? $adminPages : $assistantPages;
    if (!in_array($page, $allowed, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}

$pageTitles = [
    'dashboard' => 'Dasbor',
    'labs' => 'Data Laboratorium',
    'users' => 'Akun Ketua Asisten',
    'bookings' => 'Pemesanan Ruangan',
    'complaints' => 'Laporan Kendala',
    'semesters' => 'Data Semester',
    'profile' => 'Profil Saya',
    'login' => 'Masuk',
];
$title = $pageTitles[$page] ?? 'PraktikumFlow';
$notice = take_flash();

require __DIR__ . '/includes/layout.php';
