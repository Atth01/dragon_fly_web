<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/UserController.php';


// Wajib login
requireAuth();

$user = currentUser();

// Hanya Admin yang boleh mengakses
if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    require APP_ROOT . '/app/Views/errors/403.php';
    exit;
}

// Inisialisasi controller
$controller = new UserController($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================================
// 1. DAFTAR PENGGUNA
// =====================================
if ($action === 'index') {

    $users = $controller->index();

    $pageTitle = 'Manajemen Pengguna';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/users/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 2. FORM TAMBAH PENGGUNA
// =====================================
if ($action === 'create') {

    $data = $controller->getCreateData();

    $roles = $data['roles'];
    $coaches = $data['coaches'];

    $pageTitle = 'Tambah Pengguna';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/users/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 3. PROSES SIMPAN PENGGUNA
// =====================================
if (
    $action === 'store' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $controller->store($_POST);

    if ($result['success']) {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=created'
        );

    } else {

        header(
            'Location: ' . APP_URL .
            '/users.php?action=create&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 4. PROSES PERUBAHAN STATUS
// =====================================
if (
    $action === 'status' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $status = $_POST['status'] ?? '';

    $result = $controller->changeStatus($id, $status);

    if ($result['success']) {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=status_updated'
        );

    } else {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 5. PROSES RESET PASSWORD
// =====================================
if (
    $action === 'reset_password' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $controller->resetPassword($id, $_POST);

    if ($result['success']) {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=password_updated'
        );

    } else {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 6. FORM EDIT PENGGUNA
// =====================================
if ($action === 'edit' && $id > 0) {

    $editUser = $controller->show($id);

    if (!$editUser) {
        header('Location: ' . APP_URL . '/users.php?message=not_found');
        exit;
    }

    $data = $controller->getCreateData();

    $roles = $data['roles'];
    $coaches = $data['coaches'];

    $pageTitle = 'Edit Pengguna';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/users/edit.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 7. PROSES UPDATE PENGGUNA
// =====================================
if (
    $action === 'update' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $controller->update($id);

    if ($result['success']) {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=updated'
        );

    } else {

        header(
            'Location: ' . APP_URL .
            '/users.php?action=edit&id=' . $id .
            '&message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 8. PROSES HAPUS PENGGUNA
// =====================================
if (
    $action === 'delete' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $result = $controller->delete($id);

    if ($result['success']) {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=deleted'
        );

    } else {

        header(
            'Location: ' . APP_URL .
            '/users.php?message=error&detail=' .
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
