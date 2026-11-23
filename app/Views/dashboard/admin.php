<?php

declare(strict_types=1);

// =====================================
// 1. DATA DASHBOARD
// =====================================

$stats = $stats ?? [];
$sessions = $sessions ?? [];

function dashboardNumber($value): string
{
    return number_format((int) $value, 0, ',', '.');
}

function dashboardEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

// =====================================
// 2. KARTU STATISTIK
// =====================================

$cards = [
    [
        'Total Member',
        $stats['total_members'] ?? 0,
        'bi-people',
        'primary'
    ],
    [
        'Member Aktif',
        $stats['active_members'] ?? 0,
        'bi-person-check',
        'success'
    ],
    [
        'Total Coach',
        $stats['total_coaches'] ?? 0,
        'bi-person-workspace',
        'info'
    ],
    [
        'Program Aktif',
        $stats['active_programs'] ?? 0,
        'bi-water',
        'warning'
    ],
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
        'success'
    ],
    [
        'Pendaftaran Pending',
        $stats['pending_registrations'] ?? 0,
        'bi-person-plus',
        'warning'
    ],
];

?>

<div class="container-fluid py-3">

    <!-- =====================================
         HEADER DASHBOARD
    ====================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Admin Dashboard</h4>
            <p class="text-muted mb-0">
                Ringkasan operasional DragonFly Swimming Club.
            </p>
        </div>

        <div class="text-muted small">
            <i class="bi bi-calendar3 me-1"></i>
            <?= date('d F Y') ?>
        </div>
    </div>


    <!-- =====================================
         STATISTIK DASHBOARD
    ====================================== -->

    <div class="row g-3 mb-4">

        <?php foreach ($cards as $card): ?>

            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body d-flex align-items-center gap-3">

                        <div class="rounded-3 bg-<?= dashboardEscape($card[3]) ?> bg-opacity-10
                                    text-<?= dashboardEscape($card[3]) ?> p-3">

                            <i class="bi <?= dashboardEscape($card[2]) ?> fs-4"></i>

                        </div>

                        <div>
                            <div class="text-muted small">
                                <?= dashboardEscape($card[0]) ?>
                            </div>

                            <h4 class="fw-bold mb-0">
                                <?= dashboardNumber($card[1]) ?>
                            </h4>
                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>


    <!-- =====================================
         JADWAL LATIHAN HARI INI
    ====================================== -->

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div>
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-calendar-check me-2"></i>
                        Jadwal Latihan Hari Ini
                    </h5>

                    <p class="text-muted small mb-0">
                        Daftar sesi latihan yang dijadwalkan hari ini.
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
                        Belum ada sesi latihan hari ini.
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
                                <th>Coach</th>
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
                                        <?= dashboardEscape($session['program_name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= dashboardEscape(
                                            isset($session['start_time'])
                                                ? substr($session['start_time'], 0, 5)
                                                : '-'
                                        ) ?>

                                        -

                                        <?= dashboardEscape(
                                            isset($session['end_time'])
                                                ? substr($session['end_time'], 0, 5)
                                                : '-'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= dashboardEscape($session['location'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= dashboardEscape(
                                            $session['coach_name'] ?? 'Belum ditugaskan'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="fw-semibold">
                                            <?= dashboardNumber(
                                                $session['attendance_count'] ?? 0
                                            ) ?>
                                        </span>
                                        <small class="text-muted">tercatat</small>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $statusClass ?>">
                                            <?= dashboardEscape(ucfirst($status)) ?>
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
