
<?php

$schedules = $schedules ?? [];
$availableMembers = $availableMembers ?? [];
$selectedScheduleId = $selectedScheduleId ?? 0;

$dayLabels = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

$selectedSchedule = null;

foreach ($schedules as $schedule) {
    if ((int) $schedule['id'] === $selectedScheduleId) {
        $selectedSchedule = $schedule;
        break;
    }
}
?>

<div class="container-fluid">

    <!-- Header -->
    <div class="mb-4">
        <a href="<?= APP_URL ?>/coach_assignments.php?tab=members"
           class="text-decoration-none text-muted small">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali ke Manajemen Penempatan
        </a>

        <h4 class="fw-bold mt-3 mb-1">
            Tambah Penempatan Anggota
        </h4>

        <p class="text-muted mb-0">
            Tempatkan anggota ke dalam jadwal latihan rutin.
        </p>
    </div>

    <div class="row">

        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <!-- Pilih Jadwal -->
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-calendar-week me-2"></i>
                        Pilih Jadwal Latihan
                    </h5>

                    <form method="GET"
                          action="<?= APP_URL ?>/coach_assignments.php">

                        <input type="hidden"
                               name="action"
                               value="member_create">

                        <div class="mb-4">

                            <label class="form-label fw-semibold">
                                Jadwal Latihan
                                <span class="text-danger">*</span>
                            </label>

                            <select name="schedule_id"
                                    class="form-select"
                                    required
                                    onchange="this.form.submit()">

                                <option value="">
                                    -- Pilih Jadwal Latihan --
                                </option>

                                <?php foreach ($schedules as $schedule): ?>

                                    <option
                                        value="<?= (int) $schedule['id'] ?>"
                                        <?= $selectedScheduleId === (int) $schedule['id'] ? 'selected' : '' ?>>

                                        <?= htmlspecialchars(
                                            $schedule['program_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        -
                                        <?= $dayLabels[(int) $schedule['day_of_week']] ?? '-' ?>

                                        (
                                        <?= htmlspecialchars(substr($schedule['start_time'], 0, 5)) ?>
                                        -
                                        <?= htmlspecialchars(substr($schedule['end_time'], 0, 5)) ?>
                                        )

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <small class="text-muted">
                                Pilih jadwal untuk melihat anggota yang tersedia.
                            </small>

                        </div>

                    </form>

                    <?php if ($selectedSchedule): ?>

                        <div class="alert alert-info border-0">

                            <div class="fw-semibold mb-2">
                                <i class="bi bi-info-circle me-1"></i>
                                Informasi Jadwal
                            </div>

                            <div>
                                Program:
                                <strong>
                                    <?= htmlspecialchars($selectedSchedule['program_name']) ?>
                                </strong>
                            </div>

                            <div>
                                Hari:
                                <strong>
                                    <?= $dayLabels[(int) $selectedSchedule['day_of_week']] ?? '-' ?>
                                </strong>
                            </div>

                            <div>
                                Jam:
                                <strong>
                                    <?= htmlspecialchars(substr($selectedSchedule['start_time'], 0, 5)) ?>
                                    -
                                    <?= htmlspecialchars(substr($selectedSchedule['end_time'], 0, 5)) ?>
                                </strong>
                            </div>

                            <div>
                                Lokasi:
                                <strong>
                                    <?= htmlspecialchars($selectedSchedule['location'] ?? '-') ?>
                                </strong>
                            </div>

                        </div>

                        <hr class="my-4">

                        <!-- Form Penempatan -->
                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-person-plus me-2"></i>
                            Data Penempatan
                        </h5>

                        <?php if (empty($availableMembers)): ?>

                            <div class="alert alert-warning border-0">

                                <i class="bi bi-exclamation-circle me-2"></i>

                                Tidak ada anggota yang tersedia untuk jadwal ini.

                                <div class="small mt-1">
                                    Pastikan anggota berstatus aktif, programnya sesuai,
                                    dan belum memiliki jadwal lain pada hari yang sama.
                                </div>

                            </div>

                        <?php else: ?>

                            <form method="POST"
                                  action="<?= APP_URL ?>/coach_assignments.php?action=member_store">

                                <input type="hidden"
                                       name="schedule_id"
                                       value="<?= (int) $selectedScheduleId ?>">

                                <div class="mb-3">

                                    <label class="form-label fw-semibold">
                                        Pilih Anggota
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select name="member_id"
                                            class="form-select"
                                            required>

                                        <option value="">
                                            -- Pilih Anggota --
                                        </option>

                                        <?php foreach ($availableMembers as $member): ?>

                                            <option value="<?= (int) $member['id'] ?>">

                                                <?= htmlspecialchars(
                                                    $member['member_code'] ?? '-'
                                                ) ?>

                                                -
                                                <?= htmlspecialchars(
                                                    $member['name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label class="form-label fw-semibold">
                                            Tanggal Mulai
                                            <span class="text-danger">*</span>
                                        </label>

                                        <input type="date"
                                               name="start_date"
                                               class="form-control"
                                               value="<?= date('Y-m-d') ?>"
                                               required>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label class="form-label fw-semibold">
                                            Tanggal Selesai
                                        </label>

                                        <input type="date"
                                               name="end_date"
                                               class="form-control">

                                        <small class="text-muted">
                                            Kosongkan jika tidak ada batas waktu.
                                        </small>

                                    </div>

                                </div>

                                <hr class="my-4">

                                <div class="d-flex justify-content-end gap-2">

                                    <a href="<?= APP_URL ?>/coach_assignments.php?tab=members"
                                       class="btn btn-light border">

                                        Batal

                                    </a>

                                    <button type="submit"
                                            class="btn btn-primary">

                                        <i class="bi bi-check-lg me-1"></i>
                                        Simpan Penempatan

                                    </button>

                                </div>

                            </form>

                        <?php endif; ?>

                    <?php else: ?>

                        <div class="text-center text-muted py-5">

                            <i class="bi bi-calendar2-plus fs-1 d-block mb-3"></i>

                            <h6 class="fw-semibold">
                                Belum Ada Jadwal Dipilih
                            </h6>

                            <p class="small mb-0">
                                Silakan pilih jadwal latihan terlebih dahulu
                                untuk melihat anggota yang tersedia.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- Informasi Samping -->
        <div class="col-lg-4 mt-3 mt-lg-0">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-lightbulb me-2"></i>
                        Informasi Penempatan
                    </h6>

                    <ul class="small text-muted ps-3 mb-0">

                        <li class="mb-2">
                            Anggota hanya dapat ditempatkan pada jadwal
                            dengan program yang sesuai.
                        </li>

                        <li class="mb-2">
                            Satu anggota hanya boleh memiliki satu jadwal
                            aktif pada hari yang sama.
                        </li>

                        <li class="mb-2">
                            Anggota dapat mengikuti beberapa jadwal
                            pada hari berbeda.
                        </li>

                        <li>
                            Penempatan aktif akan digunakan untuk
                            menentukan peserta sesi latihan.
                        </li>

                    </ul>

                </div>

            </div>

        </div>

    </div>

</div>
