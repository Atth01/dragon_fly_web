
<?php

$sessions = $sessions ?? [];

$days = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu'
];

$statusLabels = [
    'planned' => ['Terjadwal', 'primary'],
    'completed' => ['Selesai', 'success'],
    'cancelled' => ['Dibatalkan', 'danger']
];

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

$notifications = [
    'created' => ['success', 'Sesi latihan berhasil ditambahkan.'],
    'updated' => ['success', 'Sesi latihan berhasil diperbarui.'],
    'error' => ['danger', $detail ?: 'Terjadi kesalahan.']
];

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Sesi Latihan</h4>
            <p class="text-muted mb-0">
                Kelola pelaksanaan sesi latihan DragonFly Swimming Club.
            </p>
        </div>

        <a href="<?= APP_URL ?>/training_sessions.php?action=create"
           class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Sesi
        </a>
    </div>

    <!-- Notifikasi -->
    <?php if (isset($notifications[$message])): ?>
        <div class="alert alert-<?= $notifications[$message][0] ?> alert-dismissible fade show">
            <?= htmlspecialchars($notifications[$message][1], ENT_QUOTES, 'UTF-8') ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Ringkasan -->
    <?php
    $totalSessions = count($sessions);

    $plannedSessions = count(array_filter(
        $sessions,
        fn($item) => $item['status'] === 'planned'
    ));

    $completedSessions = count(array_filter(
        $sessions,
        fn($item) => $item['status'] === 'completed'
    ));

    $cancelledSessions = count(array_filter(
        $sessions,
        fn($item) => $item['status'] === 'cancelled'
    ));
    ?>

    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Sesi</div>
                    <h3 class="fw-bold mb-0"><?= $totalSessions ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Terjadwal</div>
                    <h3 class="fw-bold text-primary mb-0"><?= $plannedSessions ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Selesai</div>
                    <h3 class="fw-bold text-success mb-0"><?= $completedSessions ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Dibatalkan</div>
                    <h3 class="fw-bold text-danger mb-0"><?= $cancelledSessions ?></h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Tabel Sesi -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Daftar Sesi Latihan</h5>

                <span class="text-muted small">
                    <?= $totalSessions ?> sesi
                </span>
            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Program</th>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($sessions)): ?>

                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    Belum ada sesi latihan.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($sessions as $index => $session): ?>

                                <?php
                                $status = $session['status'];
                                $statusInfo = $statusLabels[$status] ?? ['Tidak diketahui', 'secondary'];

                                $date = new DateTime($session['session_date']);
                                $dayNumber = (int) $date->format('N');
                                ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars(
                                            $session['program_name'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= $date->format('d/m/Y') ?>
                                    </td>

                                    <td>
                                        <?= $days[$dayNumber] ?? '-' ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(substr($session['start_time'], 0, 5)) ?>
                                        -
                                        <?= htmlspecialchars(substr($session['end_time'], 0, 5)) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $session['location'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $statusInfo[1] ?>">
                                            <?= $statusInfo[0] ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <a href="<?= APP_URL ?>/training_sessions.php?action=edit&id=<?= (int) $session['id'] ?>"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Edit Sesi">
                                            <i class="bi bi-pencil"></i>
                                        </a>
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
