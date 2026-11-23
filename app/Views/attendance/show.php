<?php

declare(strict_types=1);

$members = $members ?? [];
$attendance = $attendance ?? [];
$session = $session ?? [];

$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
};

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

$statuses = [
    'present' => 'Hadir',
    'absent' => 'Tidak Hadir',
    'sick' => 'Sakit',
    'permission' => 'Izin'
];

$totalMembers = count($members);
$totalRecorded = 0;

foreach ($members as $member) {
    $memberId = (int) $member['member_id'];

    if (!empty($attendance[$memberId]['status'])) {
        $totalRecorded++;
    }
}

$percentage = $totalMembers > 0
    ? round(($totalRecorded / $totalMembers) * 100)
    : 0;

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Absensi Anggota</h4>

            <p class="text-muted mb-0">
                Catat kehadiran anggota pada sesi latihan.
            </p>
        </div>

        <a href="<?= APP_URL ?>/attendance.php"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>

    </div>

    <!-- Informasi Sesi -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                <div>
                    <span class="badge bg-primary mb-2">
                        Informasi Sesi
                    </span>

                    <h5 class="mb-2">
                        <?= $e($session['program_name'] ?? '-') ?>
                    </h5>

                    <div class="text-muted small">

                        <div class="mb-2">
                            <i class="bi bi-calendar-event me-2"></i>
                            <?= $e($formatDate($session['session_date'] ?? null)) ?>
                        </div>

                        <div class="mb-2">
                            <i class="bi bi-clock me-2"></i>
                            <?= !empty($session['start_time'])
                                ? date('H:i', strtotime($session['start_time']))
                                : '-' ?>
                            -
                            <?= !empty($session['end_time'])
                                ? date('H:i', strtotime($session['end_time']))
                                : '-' ?>
                        </div>

                        <div class="mb-2">
                            <i class="bi bi-geo-alt me-2"></i>
                            <?= $e($session['location'] ?? '-') ?>
                        </div>

                        <div>
                            <i class="bi bi-person-badge me-2"></i>
                            Pelatih:
                            <?= $e($session['coach_name'] ?? '-') ?>
                        </div>

                    </div>
                </div>

                <div class="text-end">
                    <span class="badge bg-info text-dark">
                        <?= $totalMembers ?> Anggota
                    </span>
                </div>

            </div>

        </div>

    </div>

    <!-- Progress Absensi -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-2">

                <div>
                    <h6 class="mb-1">Progres Absensi</h6>

                    <small class="text-muted">
                        Anggota yang sudah memiliki catatan absensi.
                    </small>
                </div>

                <strong>
                    <?= $totalRecorded ?>/<?= $totalMembers ?>
                </strong>

            </div>

            <div class="progress" style="height: 10px;">

                <div
                    class="progress-bar bg-success"
                    role="progressbar"
                    style="width: <?= $percentage ?>%;"
                    aria-valuenow="<?= $percentage ?>"
                    aria-valuemin="0"
                    aria-valuemax="100">
                </div>

            </div>

            <small class="text-muted mt-2 d-block">
                <?= $percentage ?>% anggota sudah diabsen.
            </small>

        </div>

    </div>

    <!-- Notifikasi -->
    <?php if (($_GET['message'] ?? '') === 'saved'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Absensi berhasil disimpan.

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php elseif (($_GET['message'] ?? '') === 'error'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $e($_GET['detail'] ?? 'Terjadi kesalahan saat menyimpan absensi.') ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php endif; ?>

    <!-- Daftar Anggota -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

                <div>
                    <h5 class="mb-1">Daftar Anggota</h5>

                    <small class="text-muted">
                        Pilih status kehadiran setiap anggota.
                    </small>
                </div>

                <span class="badge bg-primary rounded-pill px-3 py-2">
                    <?= $totalMembers ?> Anggota
                </span>

            </div>

            <?php if (empty($members)): ?>

                <div class="text-center py-5">

                    <i class="bi bi-people text-secondary"
                       style="font-size: 3rem;"></i>

                    <h5 class="mt-3">Belum Ada Anggota</h5>

                    <p class="text-muted mb-0">
                        Tidak ada anggota aktif yang terdaftar pada sesi ini.
                    </p>

                </div>

            <?php else: ?>

                <form
                    action="<?= APP_URL ?>/attendance.php?action=store&id=<?= (int) $session['session_id'] ?>"
                    method="POST">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">

                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Kode Anggota</th>
                                    <th>Nama Anggota</th>
                                    <th>Jenis Kelamin</th>
                                    <th style="min-width: 170px;">Status Kehadiran</th>
                                    <th style="min-width: 200px;">Catatan</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($members as $index => $member): ?>

                                    <?php
                                    $memberId = (int) $member['member_id'];

                                    $existing = $attendance[$memberId] ?? [];

                                    $currentStatus = $existing['status'] ?? '';

                                    $currentNotes = $existing['notes'] ?? '';
                                    ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td>
                                            <span class="text-muted">
                                                <?= $e($member['member_code'] ?? '-') ?>
                                            </span>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= $e($member['member_name'] ?? '-') ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= ($member['gender'] ?? '') === 'male'
                                                ? 'Laki-laki'
                                                : (($member['gender'] ?? '') === 'female'
                                                    ? 'Perempuan'
                                                    : '-') ?>
                                        </td>

                                        <td>

                                            <select
                                                name="attendance[<?= $memberId ?>][status]"
                                                class="form-select form-select-sm attendance-status"
                                                required>

                                                <option value="">
                                                    Pilih Status
                                                </option>

                                                <?php foreach ($statuses as $value => $label): ?>

                                                    <option
                                                        value="<?= $e($value) ?>"
                                                        <?= $currentStatus === $value ? 'selected' : '' ?>>

                                                        <?= $e($label) ?>

                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </td>

                                        <td>

                                            <input
                                                type="text"
                                                name="attendance[<?= $memberId ?>][notes]"
                                                class="form-control form-control-sm"
                                                placeholder="Catatan (opsional)"
                                                maxlength="1000"
                                                value="<?= $e($currentNotes) ?>">

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">

                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Pastikan seluruh status anggota sudah dipilih.
                        </small>

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-save me-1"></i>
                            Simpan Absensi

                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>
