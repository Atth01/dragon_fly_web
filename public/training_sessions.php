<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/TrainingSessionController.php';

// Wajib login
requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

$canManage = in_array($role, ['admin', 'management'], true);

// Inisialisasi controller
$controller = new TrainingSessionController($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================================
// 1. DAFTAR SESI LATIHAN
// =====================================
if ($action === 'index') {

    $sessions = $controller->index();

    $pageTitle = 'Sesi Latihan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/training_sessions/index.php';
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
// 3. FORM TAMBAH SESI
// =====================================
if ($action === 'create') {

    $schedules = $controller->getActiveSchedules();

    $pageTitle = 'Tambah Sesi Latihan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/training_sessions/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 4. PROSES SIMPAN SESI
// =====================================
if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->store($_POST);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/training_sessions.php?message=created');

    } else {

        header(
            'Location: ' . APP_URL .
            '/training_sessions.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 5. FORM EDIT SESI
// =====================================
if ($action === 'edit' && $id > 0) {

    $session = $controller->show($id);

    if (!$session) {

        header('Location: ' . APP_URL . '/training_sessions.php?message=error');
        exit;
    }

    $schedules = $controller->getActiveSchedules();

    $pageTitle = 'Edit Sesi Latihan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/training_sessions/edit.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 6. PROSES UPDATE SESI
// =====================================
if ($action === 'update' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->update($id, $_POST);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/training_sessions.php?message=updated');

    } else {

        header(
            'Location: ' . APP_URL .
            '/training_sessions.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 7. HALAMAN TIDAK DITEMUKAN
// =====================================
http_response_code(404);

echo 'Halaman tidak ditemukan.';
