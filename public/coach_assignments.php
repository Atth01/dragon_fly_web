<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';

require_once APP_ROOT . '/app/Controllers/CoachAssignmentController.php';
require_once APP_ROOT . '/app/Controllers/MemberScheduleController.php';
require_once APP_ROOT . '/app/Models/Schedule.php';

// Wajib login
requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

// Hak akses hanya Admin dan Management
$canManage = in_array($role, ['admin', 'management'], true);

if (!$canManage) {
    http_response_code(403);
    require APP_ROOT . '/app/Views/errors/403.php';
    exit;
}

// Inisialisasi Controller dan Model
$coachController = new CoachAssignmentController($pdo);
$memberController = new MemberScheduleController($pdo);
$scheduleModel = new Schedule($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$baseUrl = APP_URL . '/coach_assignments.php';

// =====================================
// 1. HALAMAN MANAJEMEN PENEMPATAN
// =====================================
if ($action === 'index') {

    $assignments = $coachController->index();
    $memberAssignments = $memberController->index();

    $pageTitle = 'Manajemen Penempatan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/coach_assignments/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 2. FORM TAMBAH PENUGASAN PELATIH
// =====================================
if ($action === 'create') {

    $sessions = $coachController->getAvailableSessions();
    $coaches = $coachController->getActiveCoaches();

    $pageTitle = 'Tambah Penugasan Pelatih';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/coach_assignments/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 3. SIMPAN PENUGASAN PELATIH
// =====================================
if (
    $action === 'store' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $coachController->store($_POST);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?tab=coaches&message=created');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?tab=coaches&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 4. HAPUS PENUGASAN PELATIH
// =====================================
if (
    $action === 'delete' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $coachController->delete($id);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?tab=coaches&message=deleted');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?tab=coaches&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 5. FORM PENEMPATAN ANGGOTA
// =====================================
if ($action === 'member_create') {

    // Ambil jadwal aktif
    $schedules = array_filter(
        $scheduleModel->getAll(),
        fn($schedule) => $schedule['status'] === 'active'
    );

    // Ambil anggota yang tersedia jika jadwal dipilih
    $selectedScheduleId = isset($_GET['schedule_id'])
        ? (int) $_GET['schedule_id']
        : 0;

    $availableMembers = [];

    if ($selectedScheduleId > 0) {
        $availableMembers = $memberController
            ->getAvailableMembers($selectedScheduleId);
    }

    $pageTitle = 'Tambah Penempatan Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/member_schedules/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 6. SIMPAN PENEMPATAN ANGGOTA
// =====================================
if (
    $action === 'member_store' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $memberController->store($_POST);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?tab=members&message=created');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?tab=members&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 7. UBAH STATUS PENEMPATAN ANGGOTA
// =====================================
if (
    $action === 'member_status' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $status = $_POST['status'] ?? '';

    $result = $memberController->updateStatus($id, $status);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?tab=members&message=updated');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?tab=members&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 8. HAPUS PENEMPATAN ANGGOTA
// =====================================
if (
    $action === 'member_delete' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $memberController->delete($id);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?tab=members&message=deleted');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?tab=members&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 10. EDIT DATA
// =====================================


if ($action === 'member_edit' && $id > 0) {

    // Ambil data penempatan berdasarkan ID
    $placement = $memberController->show($id);

    if (!$placement) {
        header('Location: ' . APP_URL . '/coach_assignments.php?tab=members&error=not_found');
        exit;
    }

    // Ambil seluruh jadwal aktif
    $schedules = $scheduleModel->getAll();

    $schedules = array_filter($schedules, function ($schedule) {
        return $schedule['status'] === 'active';
    });

    $pageTitle = 'Edit Penempatan Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/member_schedules/edit.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}


// =====================================
// 11. UPDATE PENEMPATAN ANGGOTA
// =====================================
if (
    $action === 'member_update' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $memberController->update($id, $_POST);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?tab=members&message=updated');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?tab=members&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}



// =====================================
// 11. HALAMAN TIDAK DITEMUKAN
// =====================================
http_response_code(404);

echo 'Halaman tidak ditemukan.';
