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

$isCompleted = ($session['session_status'] ?? '') === 'completed';
$isPlanned = ($session['session_status'] ?? '') === 'planned';

$canComplete = (
    ($user['role'] ?? '') === 'coach' &&
    $isPlanned &&
    $totalMembers > 0 &&
    $totalRecorded === $totalMembers
);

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

                    <div class="mt-2">
                        <?php if ($isCompleted): ?>

                            <span class="badge bg-success">
                                <i class="bi bi-check-circle me-1"></i>
                                Sesi Selesai
                            </span>

                        <?php elseif (($session['session_status'] ?? '') === 'cancelled'): ?>

                            <span class="badge bg-danger">Dibatalkan</span>

                        <?php else: ?>

                            <span class="badge bg-warning text-dark">
                                Belum Selesai
                            </span>

                        <?php endif; ?>
                    </div>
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

                <strong id="attendance-progress-count">
                    <?= $totalRecorded ?>/<?= $totalMembers ?>
                </strong>

            </div>

            <div class="progress" style="height: 10px;">

                <div
                    id="attendance-progress-bar"
                    class="progress-bar bg-success"
                    role="progressbar"
                    style="width: <?= $percentage ?>%;"
                    aria-valuenow="<?= $percentage ?>"
                    aria-valuemin="0"
                    aria-valuemax="100">
                </div>

            </div>

            <small class="text-muted mt-2 d-block"  id="attendance-progress-text">
                <?= $percentage ?>% anggota sudah diabsen.
            </small>

        </div>

    </div>

    <?php if (($user['role'] ?? '') === 'coach'): ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">

                <div>
                    <h6 class="mb-1">Penyelesaian Sesi Latihan</h6>

                    <?php if ($isCompleted): ?>

                        <small class="text-success">
                            Sesi sudah diselesaikan. Absensi tidak dapat diubah lagi.
                        </small>

                    <?php elseif ($totalMembers === 0): ?>

                        <small class="text-muted">
                            Tidak ada anggota aktif yang terdaftar pada sesi ini.
                        </small>

                    <?php else: ?>

                        <small class="text-muted" id="completion-hint">
                            <?= $totalRecorded ?>/<?= $totalMembers ?> anggota sudah memiliki status absensi.
                        </small>

                    <?php endif; ?>
                </div>

                <?php if ($isCompleted): ?>

                    <button type="button" class="btn btn-success" disabled>
                        <i class="bi bi-check-circle me-1"></i>
                        Sesi Telah Selesai
                    </button>

                <?php else: ?>

                    <form
                        id="complete-session-form"
                        action="<?= APP_URL ?>/attendance.php?action=complete&id=<?= (int) $session['session_id'] ?>"
                        method="POST"
                        onsubmit="return confirm('Apakah Anda yakin ingin menyelesaikan sesi latihan ini? Setelah selesai, absensi tidak dapat diubah lagi.');">

                       <button
                            type="submit"
                            id="btn-complete-session"
                            class="btn btn-success"
                            data-saved="<?= $totalRecorded === $totalMembers && $totalMembers > 0 ? 'true' : 'false' ?>"
                            <?= !$canComplete ? 'disabled' : '' ?>
                        >
                            <i class="bi bi-check-circle me-1"></i>
                            Selesaikan Sesi
                        </button>

                    </form>

                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>

    <!-- Notifikasi -->
    <?php if (($_GET['message'] ?? '') === 'saved'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Absensi berhasil disimpan.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif (($_GET['message'] ?? '') === 'completed'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Sesi latihan berhasil diselesaikan. Absensi sekarang terkunci.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif (($_GET['message'] ?? '') === 'error'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?= $e($_GET['detail'] ?? 'Terjadi kesalahan saat menyimpan absensi.') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <?php if (($user['role'] ?? '') === 'coach' && !$isCompleted && $isPlanned): ?>

    <!-- QR Scanner -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="mb-1">
                        <i class="bi bi-qr-code-scan me-2"></i>
                        Scan Absensi QR
                    </h5>
                    <small class="text-muted">
                        Arahkan kamera HP ke QR Code kartu anggota.
                    </small>
                </div>

                <span class="badge bg-success">
                    Scan Otomatis
                </span>
            </div>

            <div class="row g-3">

                <div class="col-lg-6">
                    <div id="qr-reader"
                         style="width: 100%; max-width: 500px; margin: auto;">
                    </div>

                    <div class="d-flex gap-2 justify-content-center mt-3">
                        <button type="button"
                                class="btn btn-primary"
                                id="btn-start-scan">
                            <i class="bi bi-camera-video me-1"></i>
                            Mulai Scan
                        </button>

                        <button type="button"
                                class="btn btn-outline-danger"
                                id="btn-stop-scan"
                                disabled>
                            <i class="bi bi-stop-circle me-1"></i>
                            Hentikan
                        </button>
                    </div>
                </div>

                <div class="col-lg-6">

                    <div class="border rounded p-3 h-100">

                        <h6 class="mb-3">Hasil Pemindaian</h6>

                        <div id="qr-scan-result"
                             class="alert alert-secondary mb-3"
                             role="status"
                             aria-live="polite">
                            <i class="bi bi-info-circle me-2"></i>
                            Tekan Mulai Scan untuk mengaktifkan kamera.
                        </div>

                        <div class="small text-muted">
                            <div class="mb-2">
                                <i class="bi bi-check-circle text-success me-2"></i>
                                QR valid akan otomatis dicatat sebagai Hadir.
                            </div>

                            <div class="mb-2">
                                <i class="bi bi-shield-check text-primary me-2"></i>
                                QR yang sudah tercatat tidak akan menimpa status sebelumnya.
                            </div>

                            <div>
                                <i class="bi bi-person-check me-2"></i>
                                Hanya anggota terdaftar pada sesi ini yang dapat diabsen.
                            </div>
                        </div>

                    </div>

                </div>

            </div>

        </div>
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
                                                data-member-id="<?= $memberId ?>"
                                                required
                                                <?= !$isPlanned ? 'disabled' : '' ?>
                                            >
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
                                                value="<?= $e($currentNotes) ?>"
                                                <?= !$isPlanned ? 'disabled' : '' ?>
                                            >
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

                        <button
                            type="submit"
                            class="btn btn-primary"
                            <?= !$isPlanned ? 'disabled' : '' ?>
                        >
                            <i class="bi bi-save me-1"></i>
                            Simpan Absensi
                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php if (
    ($user['role'] ?? '') === 'coach' &&
    !$isCompleted &&
    $isPlanned
): ?>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const sessionId = <?= (int) $session['session_id'] ?>;

    const startButton = document.getElementById('btn-start-scan');
    const stopButton = document.getElementById('btn-stop-scan');
    const resultBox = document.getElementById('qr-scan-result');

    let scanner = null;

    let scanning = false;
    let scanLocked = false;

    function showResult(type, message) {
        resultBox.className = 'alert alert-' + type + ' mb-3';
        resultBox.textContent = message;
    }

    function updateProgress() {
        const selects = document.querySelectorAll('.attendance-status');

        const total = selects.length;

        let recorded = 0;

        selects.forEach(function (select) {
            if (select.value !== '') {
                recorded++;
            }
        });

        const percentage = total > 0
            ? Math.round((recorded / total) * 100)
            : 0;

        document.getElementById('attendance-progress-count').textContent =
            recorded + '/' + total;

        document.getElementById('attendance-progress-bar').style.width =
            percentage + '%';

        document.getElementById('attendance-progress-bar')
            .setAttribute('aria-valuenow', percentage);

        document.getElementById('attendance-progress-text').textContent =
            percentage + '% anggota sudah diabsen.';

       const completeButton = document.getElementById('btn-complete-session');

        if (completeButton) {
            completeButton.disabled =
                total === 0 ||
                recorded !== total ||
                completeButton.dataset.saved !== 'true';
        }

        const completionHint = document.getElementById('completion-hint');

        if (completionHint) {
            completionHint.textContent =
                recorded + '/' + total + ' anggota sudah memiliki status absensi.';
        }
    }

    // Perbarui progres ketika status absensi diubah manual.
    document.querySelectorAll('.attendance-status').forEach(function (select) {
        select.addEventListener('change', updateProgress);
    });

    // Hitung progres awal.
    updateProgress();

    async function processScan(decodedText) {

        if (scanLocked) {
            return;
        }

        scanLocked = true;

        try {

            const formData = new URLSearchParams();

            formData.append('qr_token', decodedText);

            const response = await fetch(
                '<?= APP_URL ?>/attendance.php?action=scan&id=' + sessionId,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: formData.toString()
                }
            );

            const data = await response.json();

            if (data.success) {

                showResult(
                    'success',
                    '✓ ' + data.member_name +
                    ' — ' + data.message
                );

                // Ubah status berdasarkan ID anggota.
                const select = document.querySelector(
                    '.attendance-status[data-member-id="' + data.member_id + '"]'
                );

                if (select) {
                    select.value = 'present';
                }

                updateProgress();

            } else if (data.already_recorded) {

                showResult(
                    'warning',
                    '⚠ ' + data.member_name +
                    ' — ' + data.message
                );

            } else {

                showResult(
                    'danger',
                    data.message || 'QR Code tidak dapat diproses.'
                );
            }

        } catch (error) {

            console.error('QR scan error:', error);

            showResult(
                'danger',
                'Terjadi kesalahan koneksi saat memproses QR.'
            );

        } finally {

            // Beri jeda agar QR yang sama tidak diproses berkali-kali.
            setTimeout(function () {
                scanLocked = false;
            }, 1500);

        }
    }

    async function startScanner() {

    if (scanning) {
        return;
    }

    if (typeof Html5Qrcode === 'undefined') {
        showResult('danger', 'Library scanner gagal dimuat.');
        return;
    }

    if (!scanner) {
        scanner = new Html5Qrcode('qr-reader');
    }

    try {

        await scanner.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: {
                    width: 250,
                    height: 250
                }
            },
            processScan,
            function () {}
        );

        // Lanjutkan kode Anda yang sudah ada.

            scanning = true;

            startButton.disabled = true;
            stopButton.disabled = false;

            showResult(
                'success',
                'Kamera aktif. Silakan arahkan ke QR Code anggota.'
            );

        } catch (error) {

            console.error('Camera error:', error);

            showResult(
                'danger',
                'Kamera tidak dapat diakses. Pastikan izin kamera diberikan dan halaman menggunakan HTTPS atau localhost.'
            );
        }
    }

    async function stopScanner() {

        if (!scanning) {
            return;
        }

        try {

            await scanner.stop();
            scanner.clear();

            scanning = false;
            scanLocked = false;

            startButton.disabled = false;
            stopButton.disabled = true;

            showResult(
                'secondary',
                'Scanner telah dihentikan.'
            );

        } catch (error) {

            console.error('Stop scanner error:', error);

            showResult(
                'danger',
                'Scanner gagal dihentikan.'
            );
        }
    }

    startButton.addEventListener('click', startScanner);

    stopButton.addEventListener('click', stopScanner);

    // Bersihkan kamera ketika pengguna meninggalkan halaman.
    window.addEventListener('beforeunload', function () {
        if (scanning) {
            scanner.stop().catch(function () {});
        }
    });

});
</script>

<?php endif; ?>
