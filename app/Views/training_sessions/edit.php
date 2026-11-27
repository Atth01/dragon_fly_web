
<?php

$schedules = $schedules ?? [];
$session = $session ?? [];

$isLocked = in_array(
    $session['status'] ?? '',
    ['completed', 'cancelled'],
    true
);

$days = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu'
];

?>

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Edit Sesi Latihan</h4>
        <p class="text-muted mb-0">
            Perbarui informasi pelaksanaan sesi latihan.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?php if ($isLocked): ?>

                <div class="alert alert-warning mb-4">
                    <i class="bi bi-lock-fill me-2"></i>

                    <?php if ($session['status'] === 'completed'): ?>
                        Sesi ini sudah selesai. Seluruh informasi sesi tidak dapat diubah lagi.
                    <?php else: ?>
                        Sesi ini sudah dibatalkan. Seluruh informasi sesi tidak dapat diubah lagi.
                    <?php endif; ?>
                </div>

            <?php endif; ?>

            <form action="<?= APP_URL ?>/training_sessions.php?action=update&id=<?= (int) $session['id'] ?>"
                  method="POST">

                <div class="row g-3">

                    <div class="col-md-12">
                        <label class="form-label fw-semibold">
                            Jadwal Rutin <span class="text-danger">*</span>
                        </label>

                        <select name="schedule_id"
                                class="form-select"
                                required
                                <?= $isLocked ? 'disabled' : '' ?>>

                            <?php foreach ($schedules as $schedule): ?>

                                <option value="<?= (int) $schedule['id'] ?>"
                                    <?= (int) $session['schedule_id'] === (int) $schedule['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($schedule['program_name'], ENT_QUOTES, 'UTF-8') ?>
                                    -
                                    <?= $days[(int) $schedule['day_of_week']] ?? '-' ?>
                                    (<?= htmlspecialchars(substr($schedule['start_time'], 0, 5)) ?>
                                    -
                                    <?= htmlspecialchars(substr($schedule['end_time'], 0, 5)) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Tanggal Latihan <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="session_date"
                               class="form-control"
                               value="<?= htmlspecialchars($session['session_date'], ENT_QUOTES, 'UTF-8') ?>"
                               required
                                <?= $isLocked ? 'disabled' : '' ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Status Sesi
                        </label>

                        <select name="status" class="form-select" required
                            <?= $isLocked ? 'disabled' : '' ?>>

                        <option value="planned"
                            <?= $session['status'] === 'planned' ? 'selected' : '' ?>>
                            Terjadwal
                        </option>

                        <option value="cancelled"
                            <?= $session['status'] === 'cancelled' ? 'selected' : '' ?>>
                            Dibatalkan
                        </option>

                    </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Jam Mulai <span class="text-danger">*</span>
                        </label>

                        <input type="time"
                               name="start_time"
                               class="form-control"
                               value="<?= htmlspecialchars(substr($session['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                               required
                               <?= $isLocked ? 'disabled' : '' ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Jam Selesai <span class="text-danger">*</span>
                        </label>

                        <input type="time"
                               name="end_time"
                               class="form-control"
                               value="<?= htmlspecialchars(substr($session['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                               required
                               <?= $isLocked ? 'disabled' : '' ?>>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Catatan Sesi
                        </label>

                        <textarea name="notes"
                            class="form-control"
                            rows="3"
                            <?= $isLocked ? 'disabled' : '' ?>><?= htmlspecialchars($session['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                </div>

                <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">

                        <a href="<?= APP_URL ?>/training_sessions.php"
                        class="btn btn-outline-secondary">
                            Kembali
                        </a>

                        <?php if (!$isLocked): ?>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>
                                Simpan Perubahan
                            </button>

                        <?php endif; ?>

                    </div>

            </form>

        </div>
    </div>

</div>
