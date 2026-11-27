<?php
$filters = $filters ?? [];


$coaches = $coaches ?? [];
$schedules = $schedules ?? [];
$sessions = $sessions ?? [];

$coachId = (int) ($filters['coach_id'] ?? 0);
$scheduleId = (int) ($filters['schedule_id'] ?? 0);
$dateFrom = $filters['date_from'] ?? '';
$dateTo = $filters['date_to'] ?? '';

$totalSessions = count($sessions ?? []);

$totalMembers = 0;
$totalPresent = 0;
$totalPermission = 0;
$totalSick = 0;
$totalAbsent = 0;

foreach ($sessions ?? [] as $session) {
    $totalMembers += (int) ($session['total_members'] ?? 0);
    $totalPresent += (int) ($session['total_present'] ?? 0);
    $totalPermission += (int) ($session['total_permission'] ?? 0);
    $totalSick += (int) ($session['total_sick'] ?? 0);
    $totalAbsent += (int) ($session['total_absent'] ?? 0);
}

$attendancePercentage = $totalMembers > 0
    ? round(($totalPresent / $totalMembers) * 100, 2)
    : 0;
?>

<div class="container-fluid">

    <div class="mb-4">
        <h2 class="mb-1">Rekap Kehadiran Pertemuan</h2>
        <p class="text-muted mb-0">
            Rekap kehadiran anggota berdasarkan sesi latihan yang telah selesai.
        </p>
    </div>

    <!-- FILTER -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" action="attendance.php">

                <input type="hidden" name="action" value="recap_sessions">

                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Pelatih</label>

                        <select name="coach_id" class="form-select">
                            <option value="0">Semua Pelatih</option>

                            <?php foreach ($coaches as $coach): ?>
                                <option
                                    value="<?= (int) $coach['id'] ?>"
                                    <?= $coachId === (int) $coach['id'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($coach['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Program / Jadwal</label>

                        <select name="schedule_id" class="form-select">
                            <option value="0">Semua Program</option>

                            <?php foreach ($schedules as $schedule): ?>
                                <option
                                    value="<?= (int) $schedule['schedule_id'] ?>"
                                    <?= $scheduleId === (int) $schedule['schedule_id'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($schedule['program_name']) ?>
                                    - <?= htmlspecialchars($schedule['location']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Tanggal Mulai</label>

                        <input
                            type="date"
                            name="date_from"
                            class="form-control"
                            value="<?= htmlspecialchars($dateFrom ?? '') ?>"
                        >
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Tanggal Akhir</label>

                        <input
                            type="date"
                            name="date_to"
                            class="form-control"
                            value="<?= htmlspecialchars($dateTo ?? '') ?>"
                        >
                    </div>

                    <div class="col-md-2 d-flex align-items-end gap-2">

                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="bi bi-filter"></i> Filter
                        </button>

                        <a
                            href="attendance.php?action=recap_sessions"
                            class="btn btn-outline-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>
    </div>

    <!-- SUMMARY -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Total Pertemuan</div>
                    <h3 class="mb-0"><?= $totalSessions ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Total Hadir</div>
                    <h3 class="mb-0 text-success">
                        <?= $totalPresent ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Total Alpa</div>
                    <h3 class="mb-0 text-danger">
                        <?= $totalAbsent ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Persentase Kehadiran</div>
                    <h3 class="mb-0 text-primary">
                        <?= number_format($attendancePercentage, 2) ?>%
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- TABLE -->
<div class="card border-0 shadow-sm">

    <div class="card-body">

        <div class="d-flex flex-column flex-lg-row
                    justify-content-between align-items-lg-center
                    gap-3 mb-3">

            <div>
                <h5 class="mb-1">Daftar Rekap Pertemuan</h5>
                <p class="text-muted mb-0">
                    Data pertemuan latihan yang sudah diselesaikan.
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">

                <span class="badge bg-primary fs-6">
                    <?= $totalSessions ?> Pertemuan
                </span>

                <?php
                $exportExcelParams = [
                    'action' => 'export_sessions_excel',
                    'coach_id' => $coachId,
                    'schedule_id' => $scheduleId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ];

                $exportPdfParams = [
                    'action' => 'export_sessions_pdf',
                    'coach_id' => $coachId,
                    'schedule_id' => $scheduleId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ];

                $exportExcelUrl = 'attendance.php?' .
                    http_build_query($exportExcelParams);

                $exportPdfUrl = 'attendance.php?' .
                    http_build_query($exportPdfParams);
                ?>

                <a
                    href="<?= htmlspecialchars($exportExcelUrl) ?>"
                    class="btn btn-success"
                >
                    <i class="bi bi-file-earmark-excel me-1"></i>
                    Excel
                </a>

                <a
                    href="<?= htmlspecialchars($exportPdfUrl) ?>"
                    class="btn btn-danger"
                >
                    <i class="bi bi-file-earmark-pdf me-1"></i>
                    PDF
                </a>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Program</th>
                        <th>Pelatih</th>
                        <th>Waktu</th>
                        <th>Lokasi</th>
                        <th>Total Anggota</th>
                        <th>Hadir</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpa</th>
                        <th>Kehadiran</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($sessions)): ?>

                        <tr>
                            <td colspan="12" class="text-center py-5">

                                <i class="bi bi-calendar-x fs-1 text-muted"></i>

                                <p class="text-muted mt-2 mb-0">
                                    Tidak ada data pertemuan yang ditemukan.
                                </p>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($sessions as $index => $session): ?>

                            <?php
                            $percentage = (float) (
                                $session['attendance_percentage'] ?? 0
                            );
                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= date(
                                        'd F Y',
                                        strtotime($session['session_date'])
                                    ) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $session['program_name'] ?? '-'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $session['coach_names'] ?? '-'
                                    ) ?>
                                </td>

                                <td>
                                    <?= date(
                                        'H:i',
                                        strtotime($session['start_time'])
                                    ) ?>
                                    -
                                    <?= date(
                                        'H:i',
                                        strtotime($session['end_time'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $session['location'] ?? '-'
                                    ) ?>
                                </td>

                                <td>
                                    <?= (int) (
                                        $session['total_members'] ?? 0
                                    ) ?>
                                </td>

                                <td>
                                    <span class="badge bg-success">
                                        <?= (int) (
                                            $session['total_present'] ?? 0
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= (int) (
                                            $session['total_permission'] ?? 0
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <?= (int) (
                                            $session['total_sick'] ?? 0
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge bg-danger">
                                        <?= (int) (
                                            $session['total_absent'] ?? 0
                                        ) ?>
                                    </span>
                                </td>

                                <td style="min-width: 120px">

                                    <div class="fw-semibold mb-1">
                                        <?= number_format(
                                            $percentage,
                                            2
                                        ) ?>%
                                    </div>

                                    <div
                                        class="progress"
                                        style="height: 6px"
                                    >
                                        <div
                                            class="progress-bar bg-success"
                                            style="width: <?= min(
                                                100,
                                                max(0, $percentage)
                                            ) ?>%"
                                        ></div>
                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</div>