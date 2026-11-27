<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/GalleryController.php';

// Wajib login
requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

// Hak akses pengelolaan galeri
$canManage = in_array($role, ['admin', 'management'], true);

// Inisialisasi controller
$controller = new GalleryController($pdo);

$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================================
// 1. DAFTAR ALBUM GALERI
// =====================================
if ($action === 'index') {

    $albums = $controller->index();

    $pageTitle = 'Manajemen Galeri';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/gallery/index.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 2. DETAIL ALBUM
// =====================================
if ($action === 'detail' && $id > 0) {

    $album = $controller->show($id);

    if (!$album) {
        header('Location: ' . APP_URL . '/gallery.php?message=error');
        exit;
    }

    $pageTitle = 'Detail Album';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/gallery/detail.php';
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
// 4. FORM TAMBAH ALBUM
// =====================================
if ($action === 'create') {

    $pageTitle = 'Tambah Album Galeri';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/gallery/create.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 5. PROSES SIMPAN ALBUM
// =====================================
if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $_POST['created_by'] = (int) ($user['id'] ?? 0);

   $result = $controller->store($_POST, $_FILES);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/gallery.php?message=created');

    } else {

        header(
            'Location: ' . APP_URL .
            '/gallery.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 6. FORM EDIT ALBUM
// =====================================
if ($action === 'edit' && $id > 0) {

    $album = $controller->show($id);

    if (!$album) {
        header('Location: ' . APP_URL . '/gallery.php?message=error');
        exit;
    }

    $pageTitle = 'Edit Album Galeri';

    require APP_ROOT . '/app/Views/layouts/header.php';
    require APP_ROOT . '/app/Views/gallery/edit.php';
    require APP_ROOT . '/app/Views/layouts/footer.php';

    exit;
}

// =====================================
// 7. PROSES UPDATE ALBUM
// =====================================
if ($action === 'update' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->update($id, $_POST, $_FILES);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/gallery.php?message=updated');

    } else {

        header(
            'Location: ' . APP_URL .
            '/gallery.php?message=error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 8. PROSES UBAH STATUS PUBLIKASI
// =====================================
if ($action === 'publish' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $status = isset($_POST['status']) ? (int) $_POST['status'] : -1;

    $result = $controller->changePublishStatus($id, $status);

    header(
        'Location: ' . APP_URL . '/gallery.php?message=' .
        ($result['success'] ? 'status_updated' : 'error')
    );

    exit;
}

// =====================================
// 9. PROSES HAPUS ALBUM
// =====================================
if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $controller->delete($id);

    if ($result['success']) {

        header('Location: ' . APP_URL . '/gallery.php?message=deleted');

    } else {

        header(
            'Location: ' . APP_URL .
            '/gallery.php?message=delete_error&detail=' .
            urlencode($result['message'])
        );
    }

    exit;
}

// =====================================
// 10. PROSES HAPUS FOTO DARI ALBUM
// =====================================
if (
    $action === 'delete-photo' &&
    $id > 0 &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $photoId = (int) ($_POST['photo_id'] ?? 0);

    if ($photoId <= 0) {
        header(
            'Location: ' . APP_URL .
            '/gallery.php?action=edit&id=' . $id .
            '&message=error'
        );
        exit;
    }

    $result = $controller->deletePhoto(
        $id,
        $photoId
    );

    if ($result['success']) {

        header(
            'Location: ' . APP_URL .
            '/gallery.php?action=edit&id=' . $id .
            '&message=photo_deleted'
        );

    } else {

        header(
            'Location: ' . APP_URL .
            '/gallery.php?action=edit&id=' . $id .
            '&message=error&detail=' .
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