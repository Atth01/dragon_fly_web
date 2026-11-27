<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';

require_once APP_ROOT . '/app/Controllers/CoachAssignmentController.php';
require_once APP_ROOT . '/app/Controllers/MemberScheduleController.php';
require_once APP_ROOT . '/app/Models/Schedule.php';
require_once APP_ROOT . '/app/Models/Program.php';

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
$programModel = new Program($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$baseUrl = APP_URL . '/coach_assignments.php';

// =====================================
// 1. HALAMAN MANAJEMEN PENEMPATAN
// =====================================
if ($action === 'index') {

    // Data penugasan pelatih
    $assignments = $coachController->index();
    // Ambil daftar program untuk filter
    $programs = $programModel->getAll();    

    // Parameter pagination penempatan anggota
    $memberTab = $_GET['member_status'] ?? 'active';

    if (!in_array($memberTab, ['active', 'history'], true)) {
        $memberTab = 'active';
    }

    $memberSearch = trim($_GET['member_search'] ?? '');

    $programId = filter_var(
        $_GET['program_id'] ?? 0,
        FILTER_VALIDATE_INT
    );

    $programId = ($programId !== false && $programId > 0)
        ? $programId
        : 0;

    $memberPage = filter_var(
        $_GET['member_page'] ?? 1,
        FILTER_VALIDATE_INT
    );

    $memberPage = ($memberPage !== false && $memberPage > 0)
        ? $memberPage
        : 1;

    $memberPerPage = filter_var(
        $_GET['member_per_page'] ?? 10,
        FILTER_VALIDATE_INT
    );

    if (!in_array($memberPerPage, [10, 25, 50], true)) {
        $memberPerPage = 10;
    }

    // Ambil data penempatan sesuai filter dan halaman
    $memberPagination = $memberController->index(
        $memberTab,
        $memberSearch,
        $programId,
        $memberPage,
        $memberPerPage
    );

    // Data yang ditampilkan pada tabel
    $memberAssignments = $memberPagination['data'] ?? [];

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
// 8. SOFT DELETE PENEMPATAN ANGGOTA
// =====================================
if (
    $action === 'member_delete' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $memberController->delete(
        $id,
        (int) ($user['id'] ?? 0)
    );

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
// 9. HALAMAN ARSIP PENEMPATAN ANGGOTA
// =====================================
if ($action === 'deleted_members') {

    $deletedMembers = $memberController->getDeleted();

    $pageTitle = 'Arsip Penempatan Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/member_schedules/deleted.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 10. RESTORE PENEMPATAN ANGGOTA
// =====================================
if (
    $action === 'member_restore' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $memberController->restore($id);

    if ($result['success']) {
        header('Location: ' . $baseUrl . '?action=deleted_members&message=restored');
    } else {
        header(
            'Location: ' . $baseUrl .
            '?action=deleted_members&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 11. EDIT DATA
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
// 12. UPDATE PENEMPATAN ANGGOTA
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
