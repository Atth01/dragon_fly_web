<?php

declare(strict_types=1);

$memberList = $memberList ?? [];
$schedules = $schedules ?? [];
$members = $members ?? [];
$filters = $filters ?? [];

$memberId = (int) ($filters['member_id'] ?? 0);
$scheduleId = (int) ($filters['schedule_id'] ?? 0);
$dateFrom = $filters['date_from'] ?? '';
$dateTo = $filters['date_to'] ?? '';

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/

$h = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

$getValue = static function (array $row, array $keys, $default = '-') {
    foreach ($keys as $key) {
        if (isset($row[$key]) && $row[$key] !== '') {
            return $row[$key];
        }
    }

    return $default;
};

$formatPercentage = static function ($value): string {
    return number_format((float) $value, 1, ',', '.') . '%';
};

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
        12 => 'Desember',
    ];

    return date('d', $timestamp) . ' ' .
        $months[(int) date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
};

/*
|--------------------------------------------------------------------------
| Statistik
|--------------------------------------------------------------------------
*/

$totalMembers = count($members);

$totalPresent = 0;
$totalAbsent = 0;
$totalSick = 0;
$totalPermission = 0;
$totalSessions = 0;
$totalPercentage = 0;

foreach ($members as $member) {
    $totalPresent += (int) $getValue(
        $member,
        ['total_present', 'present_count', 'present', 'hadir'],
        0
    );

    $totalAbsent += (int) $getValue(
        $member,
        ['total_absent', 'absent_count', 'absent', 'alpa'],
        0
    );

    $totalSick += (int) $getValue(
        $member,
        ['total_sick', 'sick_count', 'sick', 'sakit'],
        0
    );

    $totalPermission += (int) $getValue(
        $member,
        ['total_permission', 'permission_count', 'permission', 'izin'],
        0
    );

    $totalSessions += (int) $getValue(
        $member,
        ['total_sessions', 'session_count'],
        0
    );

    $totalPercentage += (float) $getValue(
        $member,
        ['attendance_percentage', 'percentage', 'attendance_rate'],
        0
    );
}

$averageAttendance = $totalMembers > 0
    ? $totalPercentage / $totalMembers
    : 0;

/*
|--------------------------------------------------------------------------
| URL Filter
|--------------------------------------------------------------------------
*/

$currentQuery = $_GET;

$currentQuery['action'] = 'recap_members';

$resetUrl = APP_URL . '/attendance.php?action=recap_members';

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h4 class="mb-1">
                Rekap Kehadiran Anggota
            </h4>

            <p class="text-muted mb-0">
                Ringkasan kehadiran anggota DragonFly Swimming Club.
            </p>
        </div>

        <div>
            <a
                href="<?= APP_URL ?>/attendance.php"
                class="btn btn-outline-secondary"
            >
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Absensi
            </a>
        </div>

    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <div class="d-flex align-items-center mb-3">

                <div class="me-2">
                    <i class="bi bi-funnel text-primary"></i>
                </div>

                <div>
                    <h5 class="mb-0">
                        Filter Rekap
                    </h5>

                    <small class="text-muted">
                        Gunakan filter untuk menampilkan data tertentu.
                    </small>
                </div>

            </div>

            <form
                method="GET"
                action="<?= APP_URL ?>/attendance.php"
            >

                <input
                    type="hidden"
                    name="action"
                    value="recap_members"
                >

                <div class="row g-3">

                    <!-- Anggota -->
                    <div class="col-md-3">
                        <label class="form-label">Anggota</label>

                        <select name="member_id" class="form-select">
                            <option value="0">Semua Anggota</option>

                            <?php foreach ($memberList as $member): ?>
                                <option
                                    value="<?= (int) $member['id'] ?>"
                                    <?= ($memberId ?? 0) === (int) $member['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= $h($member['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sesi -->
                    <div class="col-md-3">

                        <label class="form-label">
                            Sesi / Program Latihan
                        </label>

                        <select
                            name="schedule_id"
                            class="form-select"
                        >

                            <option value="0">
                                Semua Sesi
                            </option>

                            <?php foreach ($schedules as $schedule): ?>

                                <?php
                                $currentScheduleId = (int) $getValue(
                                    $schedule,
                                    ['schedule_id', 'id'],
                                    0
                                );

                                $scheduleName = $getValue(
                                    $schedule,
                                    [
                                        'schedule_name',
                                        'program_name',
                                        'name',
                                        'schedule_label'
                                    ],
                                    'Sesi Latihan'
                                );
                                ?>

                                <option
                                    value="<?= $currentScheduleId ?>"
                                    <?= $scheduleId === $currentScheduleId ? 'selected' : '' ?>
                                >
                                    <?= $h($scheduleName) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Tanggal mulai -->
                    <div class="col-md-3">

                        <label class="form-label">
                            Dari Tanggal
                        </label>

                        <input
                            type="date"
                            name="date_from"
                            class="form-control"
                            value="<?= $h($dateFrom) ?>"
                        >

                    </div>

                    <!-- Tanggal akhir -->
                    <div class="col-md-3">

                        <label class="form-label">
                            Sampai Tanggal
                        </label>

                        <input
                            type="date"
                            name="date_to"
                            class="form-control"
                            value="<?= $h($dateTo) ?>"
                        >

                    </div>

                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">

                    <a
                        href="<?= $resetUrl ?>"
                        class="btn btn-outline-secondary"
                    >
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-search me-1"></i>
                        Terapkan Filter
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">

        <!-- Total Anggota -->
        <div class="col-xl-3 col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>
                            <p class="text-muted mb-2">
                                Total Anggota
                            </p>

                            <h3 class="fw-bold mb-0">
                                <?= number_format($totalMembers) ?>
                            </h3>

                            <small class="text-muted">
                                Anggota dalam hasil filter
                            </small>
                        </div>

                        <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                            <i class="bi bi-people text-primary fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Hadir -->
        <div class="col-xl-3 col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>
                            <p class="text-muted mb-2">
                                Total Kehadiran
                            </p>

                            <h3 class="fw-bold mb-0 text-success">
                                <?= number_format($totalPresent) ?>
                            </h3>

                            <small class="text-muted">
                                Total status hadir
                            </small>
                        </div>

                        <div class="rounded-circle bg-success bg-opacity-10 p-3">
                            <i class="bi bi-check-circle text-success fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Tidak Hadir -->
        <div class="col-xl-3 col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>
                            <p class="text-muted mb-2">
                                Total Alpa
                            </p>

                            <h3 class="fw-bold mb-0 text-danger">
                                <?= number_format($totalAbsent) ?>
                            </h3>

                            <small class="text-muted">
                                Ketidakhadiran tanpa keterangan
                            </small>
                        </div>

                        <div class="rounded-circle bg-danger bg-opacity-10 p-3">
                            <i class="bi bi-x-circle text-danger fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Rata-rata -->
        <div class="col-xl-3 col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>
                            <p class="text-muted mb-2">
                                Rata-rata Kehadiran
                            </p>

                            <h3 class="fw-bold mb-0 text-primary">
                                <?= $formatPercentage($averageAttendance) ?>
                            </h3>

                            <small class="text-muted">
                                Persentase kehadiran anggota
                            </small>
                        </div>

                        <div class="rounded-circle bg-info bg-opacity-10 p-3">
                            <i class="bi bi-graph-up text-info fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Rekap Table -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

                <div>

                    <h5 class="mb-1">
                        Data Rekap Anggota
                    </h5>

                    <?php
                        $exportExcelParams = [
                            'action' => 'export_members_excel',
                            'member_id' => $filters['member_id'] ?? 0,
                            'schedule_id' => $filters['schedule_id'] ?? 0,
                            'date_from' => $filters['date_from'] ?? '',
                            'date_to' => $filters['date_to'] ?? '',
                        ];

                        $exportPdfParams = [
                            'action' => 'export_members_pdf',
                            'member_id' => $filters['member_id'] ?? 0,
                            'schedule_id' => $filters['schedule_id'] ?? 0,
                            'date_from' => $filters['date_from'] ?? '',
                            'date_to' => $filters['date_to'] ?? '',
                        ];

                        $exportExcelUrl = APP_URL . '/attendance.php?' . http_build_query($exportExcelParams);
                        $exportPdfUrl = APP_URL . '/attendance.php?' . http_build_query($exportPdfParams);
                        ?>

                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">

                            <a href="<?= $h($exportExcelUrl) ?>"
                            class="btn btn-success">
                                <i class="bi bi-file-earmark-excel me-1"></i>
                                Download Excel
                            </a>

                            <a href="<?= $h($exportPdfUrl) ?>"
                            class="btn btn-danger">
                                <i class="bi bi-file-earmark-pdf me-1"></i>
                                Download PDF
                            </a>

                            <span class="text-muted">
                                Rekap berdasarkan sesi latihan yang telah selesai.
                            </span>

                        </div>

                </div>

                <span class="badge bg-primary rounded-pill px-3 py-2">
                    <?= number_format($totalMembers) ?> Anggota
                </span>

            </div>

            <?php if (empty($members)): ?>

                <!-- Empty State -->
                <div class="text-center py-5">

                    <div class="mb-3">
                        <i
                            class="bi bi-clipboard-data text-secondary"
                            style="font-size: 3.5rem;"
                        ></i>
                    </div>

                    <h5 class="mb-2">
                        Data Rekap Belum Tersedia
                    </h5>

                    <p class="text-muted mb-0">
                        Tidak ditemukan data kehadiran berdasarkan filter yang dipilih.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th style="width: 60px;">No</th>
                                <th>Nama Anggota</th>
                                <th class="text-center">Total Sesi</th>
                                <th class="text-center">Hadir</th>
                                <th class="text-center">Izin</th>
                                <th class="text-center">Sakit</th>
                                <th class="text-center">Alpa</th>
                                <th style="min-width: 180px;">Kehadiran</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($members as $index => $member): ?>

                                <?php

                                $memberName = $getValue(
                                    $member,
                                    ['member_name', 'full_name', 'name'],
                                    'Anggota'
                                );

                                $memberNumber = $getValue(
                                    $member,
                                    ['member_number', 'member_code', 'code'],
                                    ''
                                );

                                $sessionsCount = (int) $getValue(
                                    $member,
                                    ['total_sessions', 'session_count'],
                                    0
                                );

                                $present = (int) $getValue(
                                    $member,
                                    ['total_present', 'present_count', 'present', 'hadir'],
                                    0
                                );

                                $permission = (int) $getValue(
                                    $member,
                                    ['total_permission', 'permission_count', 'permission', 'izin'],
                                    0
                                );

                                $sick = (int) $getValue(
                                    $member,
                                    ['total_sick', 'sick_count', 'sick', 'sakit'],
                                    0
                                );

                                $absent = (int) $getValue(
                                    $member,
                                    ['total_absent', 'absent_count', 'absent', 'alpa'],
                                    0
                                );

                                $percentage = (float) $getValue(
                                    $member,
                                    ['attendance_percentage', 'percentage', 'attendance_rate'],
                                    0
                                );

                                if ($percentage >= 80) {
                                    $progressColor = 'bg-success';
                                    $percentageColor = 'text-success';
                                } elseif ($percentage >= 60) {
                                    $progressColor = 'bg-warning';
                                    $percentageColor = 'text-warning';
                                } else {
                                    $progressColor = 'bg-danger';
                                    $percentageColor = 'text-danger';
                                }

                                ?>

                                <tr>

                                    <!-- Nomor -->
                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <!-- Nama -->
                                    <td>

                                        <div class="fw-semibold">
                                            <?= $h($memberName) ?>
                                        </div>

                                        <?php if ($memberNumber !== ''): ?>

                                            <small class="text-muted">
                                                <?= $h($memberNumber) ?>
                                            </small>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Total Sesi -->
                                    <td class="text-center">

                                        <span class="badge bg-secondary">
                                            <?= $sessionsCount ?>
                                        </span>

                                    </td>

                                    <!-- Hadir -->
                                    <td class="text-center">

                                        <span class="badge bg-success">
                                            <?= $present ?>
                                        </span>

                                    </td>

                                    <!-- Izin -->
                                    <td class="text-center">

                                        <span class="badge bg-info text-dark">
                                            <?= $permission ?>
                                        </span>

                                    </td>

                                    <!-- Sakit -->
                                    <td class="text-center">

                                        <span class="badge bg-warning text-dark">
                                            <?= $sick ?>
                                        </span>

                                    </td>

                                    <!-- Alpa -->
                                    <td class="text-center">

                                        <span class="badge bg-danger">
                                            <?= $absent ?>
                                        </span>

                                    </td>

                                    <!-- Persentase -->
                                    <td>

                                        <div class="d-flex justify-content-between mb-1">

                                            <small class="fw-semibold <?= $percentageColor ?>">
                                                <?= $formatPercentage($percentage) ?>
                                            </small>

                                        </div>

                                        <div
                                            class="progress"
                                            style="height: 7px;"
                                        >

                                            <div
                                                class="progress-bar <?= $progressColor ?>"
                                                role="progressbar"
                                                style="width: <?= max(0, min(100, $percentage)) ?>%;"
                                                aria-valuenow="<?= $percentage ?>"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                            ></div>

                                        </div>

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