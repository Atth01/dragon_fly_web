<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/MemberController.php';

// Wajib login.
requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

// Hak akses pengelolaan anggota.
$canManage = in_array($role, ['admin', 'management'], true);

// Inisialisasi Controller.
$controller = new MemberController($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================================
// 1. DAFTAR ANGGOTA
// =====================================
if ($action === 'index') {

    $filters = [
        'search' => trim($_GET['search'] ?? ''),
        'program_id' => $_GET['program_id'] ?? '',
        'status' => $_GET['status'] ?? '',
        'gender' => $_GET['gender'] ?? '',
    ];

    $members = $controller->filter($filters);
    $programs = $controller->getActivePrograms();

    $pageTitle = 'Manajemen Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/members/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}


// =====================================
// 2. HALAMAN DETAIL ANGGOTA
// =====================================
if ($action === 'detail' && $id > 0) {

    $member = $controller->show($id);

    if (!$member) {
        header('Location: ' . APP_URL . '/members.php?message=error');
        exit;
    }

    $pageTitle = 'Detail Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/members/detail.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}


// =====================================
// 3. PEMBATASAN HAK AKSES
// =====================================
if (!$canManage) {

    http_response_code(403);

    require APP_ROOT . '/app/Views/errors/403.php';

    exit;
}

// =====================================
// GENERATE ULANG QR CODE
// KHUSUS ADMIN
// =====================================
if (
    $action === 'regenerate_qr'
    && $id > 0
    && $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    if ($role !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    $result = $controller->regenerateQr($id);

    header(
        'Location: ' . APP_URL .
        '/members.php?action=detail&id=' . $id .
        '&message=' . ($result['success'] ? 'qr_regenerated' : 'error')
    );

    exit;
}

// =====================================
// 4. FORM TAMBAH ANGGOTA
// =====================================
if ($action === 'create') {

    $programs = $controller->getActivePrograms();

    $pageTitle = 'Tambah Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/members/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 5. PROSES SIMPAN ANGGOTA
// =====================================
if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->store($_POST);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/members.php?message=created');

    } else {

        header(
            'Location: ' . APP_URL .
            '/members.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 6. FORM EDIT ANGGOTA
// =====================================
if ($action === 'edit' && $id > 0) {

    $member = $controller->show($id);

    if (!$member) {

        header('Location: ' . APP_URL . '/members.php?message=error');
        exit;
    }

    $programs = $controller->getActivePrograms();

    $pageTitle = 'Edit Anggota';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/members/edit.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 7. PROSES UPDATE ANGGOTA
// =====================================
if ($action === 'update' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->update($id, $_POST);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/members.php?message=updated');

    } else {

        header(
            'Location: ' . APP_URL .
            '/members.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 8. PROSES UBAH STATUS
// =====================================
if ($action === 'status' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->changeStatus(
        $id,
        $_POST['status'] ?? ''
    );

    header(
        'Location: ' . APP_URL . '/members.php?message=' .
        ($result['success'] ? 'status_updated' : 'error')
    );

    exit;
}

// =====================================
// 9. PROSES HAPUS ANGGOTA
// =====================================
if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->delete($id);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/members.php?message=deleted');

    } else {

        header(
            'Location: ' . APP_URL .
            '/members.php?message=delete_error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 10. HALAMAN TIDAK DITEMUKAN
// =====================================
http_response_code(404);

echo 'Halaman tidak ditemukan.';
