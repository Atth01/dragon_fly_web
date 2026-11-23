
<?php

$sessions = $sessions ?? [];
$coaches = $coaches ?? [];

?>

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Tambah Penugasan Pelatih</h4>
        <p class="text-muted mb-0">
            Tentukan pelatih yang bertanggung jawab pada sesi latihan.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <?php if (empty($sessions)): ?>

                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Belum ada sesi latihan berstatus terjadwal yang dapat ditugaskan.
                    Silakan buat sesi latihan terlebih dahulu.
                </div>

            <?php elseif (empty($coaches)): ?>

                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Belum ada pelatih aktif. Tambahkan atau aktifkan data pelatih terlebih dahulu.
                </div>

            <?php else: ?>

                <form action="<?= APP_URL ?>/coach_assignments.php?action=store"
                      method="POST">

                    <div class="row g-3">

                        <!-- Pilih Sesi -->
                        <div class="col-12">

                            <label class="form-label fw-semibold">
                                Sesi Latihan <span class="text-danger">*</span>
                            </label>

                            <select name="training_session_id"
                                    class="form-select"
                                    required>

                                <option value="">Pilih Sesi Latihan</option>

                                <?php foreach ($sessions as $session): ?>

                                    <option value="<?= (int) $session['id'] ?>">

                                        <?= htmlspecialchars(
                                            $session['program_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        |
                                        <?= date(
                                            'd/m/Y',
                                            strtotime($session['session_date'])
                                        ) ?>

                                        |
                                        <?= htmlspecialchars(
                                            substr($session['start_time'], 0, 5)
                                        ) ?>

                                        -
                                        <?= htmlspecialchars(
                                            substr($session['end_time'], 0, 5)
                                        ) ?>

                                        |
                                        <?= htmlspecialchars(
                                            $session['location'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <small class="text-muted">
                                Hanya sesi dengan status terjadwal yang ditampilkan.
                            </small>

                        </div>

                        <!-- Pilih Pelatih -->
                        <div class="col-12">

                            <label class="form-label fw-semibold">
                                Pelatih <span class="text-danger">*</span>
                            </label>

                            <select name="coach_id"
                                    class="form-select"
                                    required>

                                <option value="">Pilih Pelatih</option>

                                <?php foreach ($coaches as $coach): ?>

                                    <option value="<?= (int) $coach['id'] ?>">

                                        <?= htmlspecialchars(
                                            $coach['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                        <?php if (!empty($coach['specialization'])): ?>
                                            -
                                            <?= htmlspecialchars(
                                                $coach['specialization'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        <?php endif; ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <small class="text-muted">
                                Hanya pelatih dengan status aktif yang ditampilkan.
                            </small>

                        </div>

                        <!-- Catatan -->
                        <div class="col-12">

                            <label class="form-label fw-semibold">
                                Catatan Penugasan
                            </label>

                            <textarea name="assignment_notes"
                                      class="form-control"
                                      rows="4"
                                      maxlength="5000"
                                      placeholder="Contoh: Bertanggung jawab mendampingi latihan teknik gaya bebas."></textarea>

                        </div>

                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">

                        <a href="<?= APP_URL ?>/coach_assignments.php"
                           class="btn btn-outline-secondary">
                            Batal
                        </a>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-person-check me-1"></i>
                            Simpan Penugasan
                        </button>

                    </div>

                </form>

            <?php endif; ?>

            <?php if (empty($sessions) || empty($coaches)): ?>
                <div class="d-flex justify-content-end mt-3">
                    <a href="<?= APP_URL ?>/coach_assignments.php"
                       class="btn btn-outline-secondary">
                        Kembali
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>
