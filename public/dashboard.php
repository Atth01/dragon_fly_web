<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Controllers/DashboardController.php';

requireAuth();

$user = currentUser();
$role = $user['role'] ?? '';

$dashboardViews = [
    'admin' => 'admin.php',
    'management' => 'management.php',
    'coach' => 'coach.php',
];

if (!isset($dashboardViews[$role])) {
    http_response_code(403);
    require APP_ROOT . '/app/Views/errors/403.php';
    exit;
}

try {
    $controller = new DashboardController($pdo);
    $dashboardData = $controller->index($user);

    $stats = $dashboardData['stats'];
    $sessions = $dashboardData['sessions'];
    $coachNotLinked = $dashboardData['coach_not_linked'] ?? false;

} catch (Throwable $e) {
    error_log('DASHBOARD ERROR: ' . $e->getMessage());

    http_response_code(500);
    exit('Terjadi kesalahan saat memuat dashboard.');
}

$pageTitle = 'Dashboard';

require APP_ROOT . '/app/Views/layouts/header.php';

require APP_ROOT . '/app/Views/dashboard/' . $dashboardViews[$role];

require APP_ROOT . '/app/Views/layouts/footer.php';
