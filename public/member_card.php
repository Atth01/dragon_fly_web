<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Middleware/AuthMiddleware.php';

requireAuth();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    exit('ID anggota tidak valid.');
}

$stmt = $pdo->prepare("
    SELECT
        m.*,
        p.name AS program_name
    FROM members m
    LEFT JOIN programs p ON p.id = m.program_id
    WHERE m.id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$member ||
    $member['status'] !== 'active' ||
    empty($member['qr_token'])
) {
    http_response_code(404);
    exit('Kartu anggota tidak tersedia.');
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Anggota - <?= e($member['name']) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #edf2f7;
            font-family: Arial, sans-serif;
        }

        .toolbar {
            text-align: center;
            margin-bottom: 25px;
        }

        .toolbar button {
            padding: 11px 20px;
            border: 0;
            border-radius: 7px;
            background: #1265df;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .card {
            width: 85.6mm;
            height: 54mm;
            margin: auto;
            padding: 4mm;
            border-radius: 3mm;
            background: #123b59;
            color: white;
            overflow: hidden;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 5px 20px rgba(0,0,0,.15);
        }

        .header {
            display: flex;
            align-items: center;
            gap: 2mm;
        }

        .logo {
            width: 9mm;
            height: 9mm;
            border-radius: 2mm;
            background: #45c5e8;
            color: #123b59;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15pt;
            font-weight: bold;
        }

        .brand {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: .5px;
        }

        .subtitle {
            font-size: 6pt;
            color: #c6eaf5;
        }

        .status {
            margin-left: auto;
            padding: 1mm 2mm;
            border-radius: 10px;
            background: #159765;
            font-size: 6pt;
            font-weight: bold;
        }

        .content {
            display: flex;
            align-items: center;
            gap: 3mm;
        }

        .details {
            flex: 1;
            min-width: 0;
        }

        .label {
            color: #a9d9ea;
            font-size: 5.5pt;
            margin-bottom: 1mm;
        }

        .name {
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.2;
            overflow-wrap: anywhere;
            margin-bottom: 2.5mm;
        }

        .value {
            font-size: 7pt;
            font-weight: 600;
            margin-bottom: 2mm;
            overflow-wrap: anywhere;
        }

        .qr {
            width: 25mm;
            height: 25mm;
            background: white;
            border-radius: 1.5mm;
            padding: 1mm;
            object-fit: contain;
        }

        .footer {
            border-top: 1px solid #47718c;
            padding-top: 2mm;
            color: #c6eaf5;
            font-size: 5.5pt;
            letter-spacing: .5px;
        }

        @page {
            size: 85.6mm 54mm;
            margin: 0;
        }

        @media print {
            body {
                padding: 0;
                margin: 0;
                background: white;
            }

            .toolbar {
                display: none;
            }

            .card {
                margin: 0;
                box-shadow: none;
                border-radius: 0;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

<div class="toolbar">
    <button onclick="window.print()">
        Cetak / Simpan PDF
    </button>
</div>

<div class="card">

    <div class="header">
        <div class="logo">≋</div>

        <div>
            <div class="brand">DRAGONFLY</div>
            <div class="subtitle">SWIMMING CLUB</div>
        </div>

        <div class="status">ACTIVE</div>
    </div>

    <div class="content">

        <div class="details">

            <div class="label">MEMBER NAME</div>
            <div class="name"><?= e($member['name']) ?></div>

            <div class="label">MEMBER ID</div>
            <div class="value"><?= e($member['member_code']) ?></div>

            <div class="label">TRAINING PROGRAM</div>
            <div class="value"><?= e($member['program_name']) ?></div>

        </div>

        <img
            class="qr"
            src="<?= APP_URL ?>/member_qr.php?id=<?= (int) $member['id'] ?>"
            alt="Member QR Code"
        >

    </div>

    <div class="footer">
        OFFICIAL MEMBER IDENTITY CARD
    </div>

</div>

</body>
</html>
