
<?php

$schedules = $schedules ?? [];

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
        <h4 class="fw-bold mb-1">Tambah Sesi Latihan</h4>
        <p class="text-muted mb-0">
            Buat sesi latihan berdasarkan jadwal rutin.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="<?= APP_URL ?>/training_sessions.php?action=store"
                  method="POST">

                <div class="row g-3">

                    <div class="col-md-12">
                        <label class="form-label fw-semibold">
                            Jadwal Rutin <span class="text-danger">*</span>
                        </label>

                        <select name="schedule_id"
                                class="form-select"
                                required>

                            <option value="">Pilih Jadwal</option>

                            <?php foreach ($schedules as $schedule): ?>

                                <option value="<?= (int) $schedule['id'] ?>">

                                    <?= htmlspecialchars($schedule['program_name'], ENT_QUOTES, 'UTF-8') ?>
                                    -
                                    <?= $days[(int) $schedule['day_of_week']] ?? '-' ?>
                                    (<?= htmlspecialchars(substr($schedule['start_time'], 0, 5)) ?>
                                    -
                                    <?= htmlspecialchars(substr($schedule['end_time'], 0, 5)) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <small class="text-muted">
                            Pilih jadwal rutin yang akan dilaksanakan.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Tanggal Latihan <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="session_date"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Status Sesi
                        </label>

                        <select name="status"
                                class="form-select"
                                required>

                            <option value="planned">Terjadwal</option>
                            <option value="completed">Selesai</option>
                            <option value="cancelled">Dibatalkan</option>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Jam Mulai <span class="text-danger">*</span>
                        </label>

                        <input type="time"
                               name="start_time"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Jam Selesai <span class="text-danger">*</span>
                        </label>

                        <input type="time"
                               name="end_time"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Catatan Sesi
                        </label>

                        <textarea name="notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Tambahkan catatan jika diperlukan"></textarea>
                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">

                    <a href="<?= APP_URL ?>/training_sessions.php"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Sesi
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>
