<?php

declare(strict_types=1);

// Data dari routing
$sessions = $sessions ?? [];
$role = $role ?? '';
$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

// Format tanggal Indonesia
$formatDate = static function (?string $date): string {
    if (!$date) {
        return '-';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return '-';
    }

    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    return date('d', $timestamp) . ' ' .
        $months[(int) date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
};

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Absensi Latihan</h4>
            <p class="text-muted mb-0">
                Kelola kehadiran anggota pada setiap sesi latihan.
            </p>
        </div>
    </div>

    <!-- Notifikasi -->
    <?php if ($message === 'saved'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Absensi berhasil disimpan.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($message === 'error'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?= htmlspecialchars(
                $detail ?: 'Terjadi kesalahan saat menyimpan absensi.',
                ENT_QUOTES,
                'UTF-8'
            ) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <!-- Daftar Sesi -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h5 class="mb-1">Daftar Sesi Latihan</h5>
                    <small class="text-muted">
                        Pilih sesi untuk melakukan pencatatan absensi.
                    </small>
                </div>

                <span class="badge bg-primary rounded-pill px-3 py-2">
                    <?= count($sessions) ?> Sesi
                </span>

            </div>

            <?php if (empty($sessions)): ?>

                <!-- Empty State -->
                <div class="text-center py-5">

                    <div class="mb-3">
                        <i class="bi bi-calendar-x text-secondary"
                           style="font-size: 3.5rem;"></i>
                    </div>

                    <h5 class="mb-2">Belum Ada Sesi Latihan</h5>

                    <p class="text-muted mb-0">
                        <?php if ($role === 'coach'): ?>
                            Belum ada sesi latihan yang ditugaskan kepada Anda.
                        <?php else: ?>
                            Belum ada sesi latihan yang memiliki penugasan pelatih.
                        <?php endif; ?>
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Tanggal</th>
                                <th>Program</th>

                                <?php if ($role !== 'coach'): ?>
                                    <th>Pelatih</th>
                                <?php endif; ?>

                                <th>Waktu</th>
                                <th>Lokasi</th>
                                <th>Absensi</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($sessions as $index => $item): ?>

                                <?php

                                $sessionId = (int) $item['session_id'];

                                $status = $item['session_status'] ?? '';

                                $total = (int) (
                                    $item['total_attendance'] ?? 0
                                );

                                $statusConfig = [
                                    'planned' => [
                                        'label' => 'Direncanakan',
                                        'class' => 'bg-primary'
                                    ],
                                    'completed' => [
                                        'label' => 'Selesai',
                                        'class' => 'bg-success'
                                    ],
                                    'cancelled' => [
                                        'label' => 'Dibatalkan',
                                        'class' => 'bg-danger'
                                    ]
                                ];

                                $statusInfo = $statusConfig[$status] ?? [
                                    'label' => ucfirst($status),
                                    'class' => 'bg-secondary'
                                ];

                                $startTime = !empty($item['start_time'])
                                    ? date('H:i', strtotime($item['start_time']))
                                    : '-';

                                $endTime = !empty($item['end_time'])
                                    ? date('H:i', strtotime($item['end_time']))
                                    : '-';

                                ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $formatDate($item['session_date'] ?? null),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $item['program_name'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <?php if ($role !== 'coach'): ?>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item['coach_name'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                    <?php endif; ?>

                                    <td>
                                        <?= $startTime ?> - <?= $endTime ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $item['location'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?= $total ?> anggota
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge <?= $statusInfo['class'] ?>">
                                            <?= htmlspecialchars(
                                                $statusInfo['label'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>

                                    <td class="text-center">

                                        <?php if ($status !== 'cancelled'): ?>

                                            <a
                                                href="<?= APP_URL ?>/attendance.php?action=show&id=<?= $sessionId ?>"
                                                class="btn btn-sm btn-primary"
                                            >
                                                <i class="bi bi-clipboard-check me-1"></i>
                                                Absensi
                                            </a>

                                        <?php else: ?>

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-secondary"
                                                disabled
                                            >
                                                Dibatalkan
                                            </button>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
