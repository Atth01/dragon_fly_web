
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
        <h4 class="fw-bold mb-1">Buat Sesi Latihan</h4>
        <p class="text-muted mb-0">
            Buat beberapa sesi latihan otomatis berdasarkan jadwal rutin.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="<?= APP_URL ?>/training_sessions.php?action=store"
                  method="POST"
                  id="session-form">

                <div class="row g-3">

                    <!-- JADWAL RUTIN -->
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Jadwal Rutin <span class="text-danger">*</span>
                        </label>

                        <select name="schedule_id"
                                id="schedule_id"
                                class="form-select"
                                required>

                            <option value="">Pilih Jadwal Rutin</option>

                            <?php foreach ($schedules as $schedule): ?>

                                <option
                                    value="<?= (int) $schedule['id'] ?>"
                                    data-day="<?= (int) $schedule['day_of_week'] ?>"
                                    data-start="<?= htmlspecialchars(substr($schedule['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                                    data-end="<?= htmlspecialchars(substr($schedule['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>"
                                    data-location="<?= htmlspecialchars($schedule['location'] ?? '-', ENT_QUOTES, 'UTF-8') ?>">

                                    <?= htmlspecialchars($schedule['program_name'], ENT_QUOTES, 'UTF-8') ?>
                                    -
                                    <?= $days[(int) $schedule['day_of_week']] ?? '-' ?>
                                    (<?= htmlspecialchars(substr($schedule['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                    -
                                    <?= htmlspecialchars(substr($schedule['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <small class="text-muted">
                            Hari dan jam sesi akan mengikuti jadwal rutin yang dipilih.
                        </small>
                    </div>

                    <!-- INFORMASI JADWAL -->
                    <div class="col-12" id="schedule-info" style="display:none;">
                        <div class="alert alert-primary mb-0">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <small class="text-muted">Hari Latihan</small>
                                    <div class="fw-semibold" id="info-day">-</div>
                                </div>

                                <div class="col-md-4">
                                    <small class="text-muted">Jam Latihan</small>
                                    <div class="fw-semibold" id="info-time">-</div>
                                </div>

                                <div class="col-md-4">
                                    <small class="text-muted">Lokasi</small>
                                    <div class="fw-semibold" id="info-location">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RENTANG TANGGAL -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Tanggal Mulai <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="start_date"
                               id="start_date"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Tanggal Akhir <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="end_date"
                               id="end_date"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-12">
                        <small class="text-muted">
                            Sistem hanya akan menghasilkan tanggal yang sesuai
                            dengan hari jadwal rutin. Rentang maksimal 366 hari.
                        </small>
                    </div>

                    <!-- CATATAN -->
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Catatan Sesi
                        </label>

                        <textarea name="notes"
                                  class="form-control"
                                  rows="3"
                                  maxlength="10000"
                                  placeholder="Tambahkan catatan jika diperlukan"></textarea>
                    </div>

                </div>

                <hr class="my-4">

                <!-- PREVIEW -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0">Pratinjau Sesi</h5>

                        <span class="badge bg-primary" id="total-sessions">
                            0 Sesi
                        </span>
                    </div>

                    <div class="border rounded p-3">

                        <div id="preview-empty" class="text-muted text-center py-3">
                            Pilih jadwal dan rentang tanggal untuk melihat
                            tanggal sesi yang akan dibuat.
                        </div>

                        <div id="preview-error"
                             class="alert alert-danger d-none mb-3">
                        </div>

                        <div id="preview-list" class="list-group list-group-flush">
                        </div>

                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">

                    <a href="<?= APP_URL ?>/training_sessions.php"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit"
                            class="btn btn-primary"
                            id="btn-submit"
                            disabled>
                        <i class="bi bi-calendar-plus me-1"></i>
                        Buat Sesi Latihan
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const scheduleSelect = document.getElementById('schedule_id');
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');

    const scheduleInfo = document.getElementById('schedule-info');
    const infoDay = document.getElementById('info-day');
    const infoTime = document.getElementById('info-time');
    const infoLocation = document.getElementById('info-location');

    const previewList = document.getElementById('preview-list');
    const previewEmpty = document.getElementById('preview-empty');
    const previewError = document.getElementById('preview-error');
    const totalSessions = document.getElementById('total-sessions');
    const submitButton = document.getElementById('btn-submit');

    const days = {
        1: 'Senin',
        2: 'Selasa',
        3: 'Rabu',
        4: 'Kamis',
        5: 'Jumat',
        6: 'Sabtu',
        7: 'Minggu'
    };

    function parseLocalDate(value) {
        if (!value) return null;

        const parts = value.split('-').map(Number);

        if (parts.length !== 3) return null;

        const date = new Date(parts[0], parts[1] - 1, parts[2]);

        if (
            date.getFullYear() !== parts[0] ||
            date.getMonth() !== parts[1] - 1 ||
            date.getDate() !== parts[2]
        ) {
            return null;
        }

        return date;
    }

    function formatDate(date) {
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        }).format(date);
    }

    function isoDay(date) {
        return date.getDay() === 0 ? 7 : date.getDay();
    }

    function showError(message) {
        previewError.textContent = message;
        previewError.classList.remove('d-none');
    }

    function updatePreview() {

        previewList.innerHTML = '';
        previewError.classList.add('d-none');
        previewEmpty.classList.remove('d-none');

        totalSessions.textContent = '0 Sesi';
        submitButton.disabled = true;

        const option = scheduleSelect.options[scheduleSelect.selectedIndex];

        if (!scheduleSelect.value || !option.dataset.day) {
            scheduleInfo.style.display = 'none';
            return;
        }

        const day = Number(option.dataset.day);

        scheduleInfo.style.display = 'block';
        infoDay.textContent = days[day] || '-';
        infoTime.textContent =
            option.dataset.start + ' - ' + option.dataset.end;
        infoLocation.textContent = option.dataset.location || '-';

        const start = parseLocalDate(startInput.value);
        const end = parseLocalDate(endInput.value);

        if (!start || !end) {
            return;
        }

        if (start > end) {
            showError('Tanggal mulai tidak boleh melebihi tanggal akhir.');
            return;
        }

        const diffDays = Math.round(
            (end.getTime() - start.getTime()) / 86400000
        );

        if (diffDays > 366) {
            showError('Rentang tanggal maksimal 366 hari.');
            return;
        }

        const dates = [];

        const current = new Date(start);

        while (current <= end) {

            if (isoDay(current) === day) {
                dates.push(new Date(current));
            }

            current.setDate(current.getDate() + 1);
        }

        if (dates.length === 0) {
            showError(
                'Tidak ditemukan tanggal ' + days[day] +
                ' dalam rentang tanggal yang dipilih.'
            );
            return;
        }

        previewEmpty.classList.add('d-none');

        dates.forEach(function (date) {

            const item = document.createElement('div');
            item.className =
                'list-group-item d-flex justify-content-between align-items-center px-0';

            const dateText = document.createElement('span');
            dateText.textContent = formatDate(date);

            const badge = document.createElement('span');
            badge.className = 'badge bg-success';
            badge.textContent = days[day];

            item.appendChild(dateText);
            item.appendChild(badge);

            previewList.appendChild(item);
        });

        totalSessions.textContent = dates.length + ' Sesi';
        submitButton.disabled = false;
    }

    scheduleSelect.addEventListener('change', updatePreview);
    startInput.addEventListener('change', updatePreview);
    endInput.addEventListener('change', updatePreview);

    document.getElementById('session-form').addEventListener('submit', function (event) {

        if (submitButton.disabled) {
            event.preventDefault();
            return;
        }

        const confirmed = confirm(
            'Buat ' + totalSessions.textContent +
            ' berdasarkan jadwal rutin yang dipilih?'
        );

        if (!confirmed) {
            event.preventDefault();
        }
    });

});
</script>
