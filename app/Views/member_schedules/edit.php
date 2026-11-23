
<?php

// Pastikan variabel tersedia
$placement = $placement ?? [];
$schedules = $schedules ?? [];

// Data penempatan
$placementId = (int) ($placement['id'] ?? 0);
$memberId = (int) ($placement['member_id'] ?? 0);
$scheduleId = (int) ($placement['schedule_id'] ?? 0);

$memberName = $placement['member_name'] ?? '-';
$memberCode = $placement['member_code'] ?? '-';

$startDate = $placement['start_date'] ?? '';
$endDate = $placement['end_date'] ?? '';

// Label hari
$dayLabels = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

// Helper untuk mengamankan output HTML
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Edit Penempatan Anggota</h4>
            <p class="text-muted mb-0">
                Perbarui jadwal dan periode latihan anggota DragonFly.
            </p>
        </div>

        <a href="<?= APP_URL ?>/coach_assignments.php?tab=members"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    <!-- Form -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <?php if ($placementId <= 0 || $memberId <= 0): ?>

                <div class="alert alert-danger mb-0">
                    Data penempatan tidak valid atau tidak ditemukan.
                </div>

            <?php else: ?>

                <form method="POST"
                      action="<?= APP_URL ?>/coach_assignments.php?action=member_update&id=<?= $placementId ?>">

                    <!-- Anggota -->
                    <div class="mb-4">

                        <label class="form-label fw-semibold">
                            Anggota
                        </label>

                        <input type="text"
                               class="form-control"
                               value="<?= $escape($memberName . ' (' . $memberCode . ')') ?>"
                               disabled>

                        <!-- ID anggota tetap dikirim ke controller -->
                        <input type="hidden"
                               name="member_id"
                               value="<?= $memberId ?>">

                        <div class="form-text">
                            Anggota tidak dapat diganti melalui halaman ini.
                            Untuk mengganti anggota, buat penempatan baru.
                        </div>

                    </div>

                    <!-- Jadwal Latihan -->
                    <div class="mb-4">

                        <label for="schedule_id" class="form-label fw-semibold">
                            Jadwal Latihan
                            <span class="text-danger">*</span>
                        </label>

                        <select name="schedule_id"
                                id="schedule_id"
                                class="form-select"
                                required>

                            <option value="">Pilih jadwal latihan</option>

                            <?php foreach ($schedules as $schedule): ?>

                                <?php
                                $currentScheduleId = (int) ($schedule['id'] ?? 0);
                                $programName = $schedule['program_name'] ?? 'Program tidak diketahui';
                                $dayNumber = (int) ($schedule['day_of_week'] ?? 0);
                                $dayName = $dayLabels[$dayNumber] ?? 'Hari tidak diketahui';

                                $startTime = substr((string) ($schedule['start_time'] ?? ''), 0, 5);
                                $endTime = substr((string) ($schedule['end_time'] ?? ''), 0, 5);

                                $isSelected = ($scheduleId === $currentScheduleId);
                                ?>

                                <option value="<?= $currentScheduleId ?>"
                                    <?= $isSelected ? 'selected' : '' ?>>

                                    <?= $escape($programName) ?>
                                    -
                                    <?= $escape($dayName) ?>
                                    (<?= $escape($startTime) ?> - <?= $escape($endTime) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <div class="form-text">
                            Pilih jadwal rutin yang akan diikuti anggota.
                        </div>

                    </div>

                    <!-- Periode Penempatan -->
                    <div class="row">

                        <div class="col-md-6 mb-4">

                            <label for="start_date" class="form-label fw-semibold">
                                Tanggal Mulai
                                <span class="text-danger">*</span>
                            </label>

                            <input type="date"
                                   name="start_date"
                                   id="start_date"
                                   class="form-control"
                                   value="<?= $escape($startDate) ?>"
                                   required>

                        </div>

                        <div class="col-md-6 mb-4">

                            <label for="end_date" class="form-label fw-semibold">
                                Tanggal Selesai
                            </label>

                            <input type="date"
                                   name="end_date"
                                   id="end_date"
                                   class="form-control"
                                   value="<?= $escape($endDate) ?>">

                            <div class="form-text">
                                Kosongkan jika penempatan masih berlangsung.
                            </div>

                        </div>

                    </div>

                    <!-- Informasi -->
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-1"></i>
                        Pastikan periode penempatan tidak berbenturan
                        dengan jadwal aktif anggota lainnya.
                    </div>

                    <!-- Tombol -->
                    <div class="d-flex justify-content-end gap-2">

                        <a href="<?= APP_URL ?>/coach_assignments.php?tab=members"
                           class="btn btn-light">
                            Batal
                        </a>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>
