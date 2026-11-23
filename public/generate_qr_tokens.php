<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/Member.php';

$memberModel = new Member($pdo);

$total = $memberModel->generateMissingQrTokens();

echo "Berhasil membuat QR token untuk {$total} member.";