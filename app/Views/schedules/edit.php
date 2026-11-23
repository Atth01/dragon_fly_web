
<?php
$programs = $programs ?? [];
$memberSchedule = $schedule ?? [];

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
        <h4 class="fw-bold mb-1">Edit Jadwal Latihan</h4>
        <p class="text-muted mb-0">Perbarui informasi jadwal latihan.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="<?= APP_URL ?>/schedules.php?action=update&id=<?= (int) $memberSchedule['id'] ?>"
                  method="POST">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Program Latihan <span class="text-danger">*</span>
                        </label>

                        <select name="program_id" class="form-select" required>

                            <?php foreach ($programs as $program): ?>
                                <option value="<?= (int) $program['id'] ?>"
                                    <?= (int) $memberSchedule['program_id'] === (int) $program['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($program['name'], ENT_QUOTES, 'UTF-8') ?>

                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Hari Latihan <span class="text-danger">*</span>
                        </label>

                        <select name="day_of_week" class="form-select" required>

                            <?php foreach ($days as $number => $day): ?>
                                <option value="<?= $number ?>"
                                    <?= (int) $memberSchedule['day_of_week'] === $number ? 'selected' : '' ?>>

                                    <?= $day ?>

                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Jam Mulai <span class="text-danger">*</span>
                        </label>

                        <input type="time"
                               name="start_time"
                               class="form-control"
                               value="<?= htmlspecialchars(substr($memberSchedule['start_time'], 0, 5)) ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Jam Selesai <span class="text-danger">*</span>
                        </label>

                        <input type="time"
                               name="end_time"
                               class="form-control"
                               value="<?= htmlspecialchars(substr($memberSchedule['end_time'], 0, 5)) ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Lokasi Latihan
                        </label>

                        <input type="text"
                               name="location"
                               class="form-control"
                               maxlength="150"
                               value="<?= htmlspecialchars($memberSchedule['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Status Jadwal
                        </label>

                        <select name="status" class="form-select" required>
                            <option value="active"
                                <?= $memberSchedule['status'] === 'active' ? 'selected' : '' ?>>
                                Aktif
                            </option>

                            <option value="inactive"
                                <?= $memberSchedule['status'] === 'inactive' ? 'selected' : '' ?>>
                                Tidak Aktif
                            </option>
                        </select>
                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">

                    <a href="<?= APP_URL ?>/schedules.php"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>
