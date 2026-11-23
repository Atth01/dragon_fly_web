<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/ScheduleController.php';

// Wajib login
requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

$canManage = in_array($role, ['admin', 'management'], true);

// Inisialisasi controller
$controller = new ScheduleController($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================================
// 1. DAFTAR JADWAL
// =====================================
if ($action === 'index') {

    $schedules = $controller->index();

    $pageTitle = 'Manajemen Jadwal';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/schedules/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 2. PEMBATASAN HAK AKSES
// =====================================
if (!$canManage) {

    http_response_code(403);

    require APP_ROOT . '/app/Views/errors/403.php';

    exit;
}

// =====================================
// 3. FORM TAMBAH JADWAL
// =====================================
if ($action === 'create') {

    $programs = $controller->getActivePrograms();

    $pageTitle = 'Tambah Jadwal';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/schedules/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 4. PROSES SIMPAN JADWAL
// =====================================
if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->store($_POST);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/schedules.php?message=created');

    } else {

        header(
            'Location: ' . APP_URL .
            '/schedules.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 5. FORM EDIT JADWAL
// =====================================
if ($action === 'edit' && $id > 0) {

    $schedule = $controller->show($id);

    if (!$schedule) {

        header('Location: ' . APP_URL . '/schedules.php?message=error');
        exit;
    }

    $programs = $controller->getActivePrograms();

    $pageTitle = 'Edit Jadwal';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/schedules/edit.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 6. PROSES UPDATE JADWAL
// =====================================
if ($action === 'update' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->update($id, $_POST);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/schedules.php?message=updated');

    } else {

        header(
            'Location: ' . APP_URL .
            '/schedules.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 7. PROSES UBAH STATUS
// =====================================
if ($action === 'status' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->changeStatus(
        $id,
        $_POST['status'] ?? ''
    );

    header(
        'Location: ' . APP_URL . '/schedules.php?message=' .
        ($result['success'] ? 'status_updated' : 'error') .
        '&detail=' . urlencode($result['message'])
    );

    exit;
}

// =====================================
// 8. PROSES HAPUS JADWAL
// =====================================
if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->delete($id);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/schedules.php?message=deleted');

    } else {

        header(
            'Location: ' . APP_URL .
            '/schedules.php?message=delete_error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 9. HALAMAN TIDAK DITEMUKAN
// =====================================
http_response_code(404);

echo 'Halaman tidak ditemukan.';
