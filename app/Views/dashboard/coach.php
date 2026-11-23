<?php

declare(strict_types=1);

// =====================================
// 1. DATA DASHBOARD
// =====================================

$stats = $stats ?? [];
$sessions = $sessions ?? [];
$coachNotLinked = $coachNotLinked ?? false;

function coachDashboardEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

function coachDashboardNumber($value): string
{
    return number_format((int) $value, 0, ',', '.');
}

// =====================================
// 2. KARTU STATISTIK
// =====================================

$cards = [
    [
        'Sesi Hari Ini',
        $stats['today_sessions'] ?? 0,
        'bi-calendar-check',
        'primary'
    ],
    [
        'Sesi Mendatang',
        $stats['upcoming_sessions'] ?? 0,
        'bi-calendar-event',
        'info'
    ],
    [
        'Total Kehadiran',
        $stats['total_attendance'] ?? 0,
        'bi-person-check',
        'success'
    ],
];

?>

<div class="container-fluid py-3">

    <!-- =====================================
         HEADER DASHBOARD
    ====================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="fw-bold mb-1">Coach Dashboard</h4>

            <p class="text-muted mb-0">
                Selamat datang. Berikut ringkasan kegiatan latihan Anda.
            </p>
        </div>

        <div class="text-muted small">
            <i class="bi bi-calendar3 me-1"></i>
            <?= date('d F Y') ?>
        </div>

    </div>


    <!-- =====================================
         STATUS AKUN COACH
    ====================================== -->

    <?php if ($coachNotLinked): ?>

        <div class="alert alert-warning border-0 shadow-sm">

            <i class="bi bi-exclamation-triangle me-2"></i>

            <strong>Akun belum terhubung.</strong>

            Akun Anda belum terhubung dengan data pelatih.
            Silakan hubungi Admin untuk menghubungkan akun Coach.

        </div>

    <?php endif; ?>


    <!-- =====================================
         STATISTIK COACH
    ====================================== -->

    <div class="row g-3 mb-4">

        <?php foreach ($cards as $card): ?>

            <div class="col-12 col-sm-6 col-xl-4">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body d-flex align-items-center gap-3">

                        <div class="rounded-3 bg-<?= coachDashboardEscape($card[3]) ?> bg-opacity-10
                                    text-<?= coachDashboardEscape($card[3]) ?> p-3">

                            <i class="bi <?= coachDashboardEscape($card[2]) ?> fs-4"></i>

                        </div>

                        <div>

                            <div class="text-muted small">
                                <?= coachDashboardEscape($card[0]) ?>
                            </div>

                            <h4 class="fw-bold mb-0">
                                <?= coachDashboardNumber($card[1]) ?>
                            </h4>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>


    <!-- =====================================
         JADWAL LATIHAN COACH
    ====================================== -->

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div>
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-calendar-check me-2"></i>
                        Jadwal Latihan Saya Hari Ini
                    </h5>

                    <p class="text-muted small mb-0">
                        Sesi latihan yang ditugaskan kepada Anda.
                    </p>
                </div>

                <span class="badge bg-primary">
                    <?= count($sessions) ?> Sesi
                </span>

            </div>


            <?php if (empty($sessions)): ?>

                <div class="text-center py-5 text-muted">

                    <i class="bi bi-calendar-x fs-1"></i>

                    <p class="mt-3 mb-0">
                        Tidak ada jadwal latihan yang ditugaskan hari ini.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>Program</th>
                                <th>Waktu</th>
                                <th>Lokasi</th>
                                <th>Absensi Tercatat</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($sessions as $session): ?>

                                <?php

                                $status = $session['status'] ?? 'planned';

                                $statusClass = match ($status) {
                                    'completed' => 'success',
                                    'cancelled' => 'danger',
                                    default => 'primary',
                                };

                                ?>

                                <tr>

                                    <td class="fw-semibold">
                                        <?= coachDashboardEscape($session['program_name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= coachDashboardEscape(
                                            isset($session['start_time'])
                                                ? substr($session['start_time'], 0, 5)
                                                : '-'
                                        ) ?>

                                        -

                                        <?= coachDashboardEscape(
                                            isset($session['end_time'])
                                                ? substr($session['end_time'], 0, 5)
                                                : '-'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= coachDashboardEscape($session['location'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= coachDashboardNumber(
                                            $session['attendance_count'] ?? 0
                                        ) ?>

                                        <small class="text-muted">tercatat</small>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $statusClass ?>">
                                            <?= coachDashboardEscape(ucfirst($status)) ?>
                                        </span>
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
