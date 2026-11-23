<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/AttendanceController.php';

// Wajib login
requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

$controller = new AttendanceController($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================================
// 1. DAFTAR SESI LATIHAN
// =====================================
if ($action === 'index') {

    $data = $controller->index();

    $sessions = $data['sessions'];
    $role = $data['user']['role'] ?? '';
    $pageTitle = 'Absensi Latihan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/attendance/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 2. DETAIL SESI DAN FORM ABSENSI
// =====================================
if ($action === 'show' && $id > 0) {

    $data = $controller->show($id);

    $session = $data['session'];
    $members = $data['members'];
    $attendance = $data['attendance'];

    $pageTitle = 'Absensi Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/attendance/show.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 3. PROSES SIMPAN ABSENSI
// =====================================
if (
    $action === 'store' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    try {

        $controller->store($id);

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=saved'
        );

    } catch (InvalidArgumentException $e) {

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=error&detail=' . urlencode($e->getMessage())
        );

    } catch (Throwable $e) {

        error_log('Attendance store error: ' . $e->getMessage());

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=error'
        );
    }

    exit;
}

// =====================================
// 4. HALAMAN TIDAK DITEMUKAN
// =====================================
http_response_code(404);

echo 'Halaman tidak ditemukan.';
