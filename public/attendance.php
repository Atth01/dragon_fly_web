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
    $user = $data['user'];
    $role = $user['role'] ?? '';

    $pageTitle = 'Absensi Latihan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/attendance/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// 2. REKAP KEHADIRAN ANGGOTA
if ($action === 'recap_members') {
    $data = $controller->recapMembers();

    $user = $data['user'];
    $memberList = $data['memberList'] ?? [];
    $schedules = $data['schedules'];
    $members = $data['members'];
    $filters = $data['filters'];

    // Filter anggota aktif
    $memberId = (int) ($filters['member_id'] ?? 0);

    $pageTitle = 'Rekap Kehadiran Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/attendance/recap_members.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';
    exit;
}

// 3. REKAP KEHADIRAN PER PERTEMUAN
if ($action === 'recap_sessions') {
    $data = $controller->recapSessions();

    $user = $data['user'];
    $coaches = $data['coaches'];
    $schedules = $data['schedules'];
    $sessions = $data['sessions'];
    $filters = $data['filters'];

    $pageTitle = 'Rekap Kehadiran Pertemuan';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/attendance/recap_sessions.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';
    exit;
}

// =====================================
// EXPORT REKAP ANGGOTA - EXCEL
// =====================================
if ($action === 'export_members_excel') {
    $controller->exportMembersExcel();
    exit;
}

// =====================================
// 4. EXPORT REKAP KEHADIRAN ANGGOTA
// =====================================
if ($action === 'export_members_excel') {
    $controller->exportMembersExcel();
    exit;
}

if ($action === 'export_members_pdf') {
    $controller->exportMembersPdf();
    exit;
}


// =====================================
// 5. EXPORT REKAP KEHADIRAN PERTEMUAN
// =====================================
if ($action === 'export_sessions_excel') {
    $controller->exportSessionsExcel();
    exit;
}

if ($action === 'export_sessions_pdf') {
    $controller->exportSessionsPdf();
    exit;
}

// =====================================
// 4. PROSES SCAN QR CODE
// =====================================
if ($action === 'scan' && $id > 0) {

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');

    try {

        $result = $controller->scan($id);

        echo json_encode(
            $result,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

    } catch (Throwable $e) {

        error_log('Attendance QR scan error: ' . $e->getMessage());

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat memproses absensi.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

// =====================================
// 6. DETAIL SESI DAN FORM ABSENSI
// =====================================
if ($action === 'show' && $id > 0) {

    $data = $controller->show($id);

    $user = $data['user'];
    $role = $user['role'] ?? '';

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
 // 7. PROSES SIMPAN ABSENSI MANUAL
 // =====================================
if ($action === 'store' && $id > 0) {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method tidak diperbolehkan.');
    }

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
 // 8. PROSES SELESAIKAN SESI
 // =====================================
if ($action === 'complete' && $id > 0) {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method tidak diperbolehkan.');
    }

    try {

        $controller->complete($id);

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=completed'
        );

    } catch (PDOException $e) {

        error_log('Attendance completion database error: ' . $e->getMessage());

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=error'
        );

    } catch (RuntimeException $e) {

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=error&detail=' . urlencode($e->getMessage())
        );

    } catch (Throwable $e) {

        error_log('Attendance completion error: ' . $e->getMessage());

        header(
            'Location: ' . APP_URL .
            '/attendance.php?action=show&id=' . $id .
            '&message=error'
        );
    }

    exit;
}


// =====================================
// 9. HALAMAN TIDAK DITEMUKAN
// =====================================
http_response_code(404);

echo 'Halaman tidak ditemukan.';
