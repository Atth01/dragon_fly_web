<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/vendor/autoload.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/Services/QrCodeService.php';

requireAuth();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    exit('ID anggota tidak valid.');
}

$stmt = $pdo->prepare("
    SELECT qr_token, status
    FROM members
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);

$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member || $member['status'] !== 'active' || empty($member['qr_token'])) {
    http_response_code(404);
    exit('QR Code tidak tersedia untuk anggota ini.');
}

try {
    $service = new QrCodeService();
    $svg = $service->generateSvg($member['qr_token']);

    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');

    echo $svg;
    exit;

 } catch (Throwable $e) {
    error_log('QR GENERATION ERROR: ' . $e->getMessage());

    http_response_code(500);

    echo '<h3>QR Code Error</h3>';
    echo '<pre>';
    echo htmlspecialchars(
        get_class($e) . ': ' . $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';

    exit;
}
