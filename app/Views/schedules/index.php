
<?php

$schedules = $schedules ?? [];

$canManage = in_array(
    currentUser()['role'] ?? '',
    ['admin', 'management'],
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

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

$notifications = [
    'created' => ['success', 'Jadwal berhasil ditambahkan.'],
    'updated' => ['success', 'Jadwal berhasil diperbarui.'],
    'deleted' => ['success', 'Jadwal berhasil dihapus.'],
    'status_updated' => ['success', 'Status jadwal berhasil diperbarui.'],
    'error' => ['danger', $detail ?: 'Terjadi kesalahan.'],
    'delete_error' => ['danger', $detail ?: 'Jadwal tidak dapat dihapus.']
];

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manajemen Jadwal</h4>
            <p class="text-muted mb-0">
                Kelola jadwal latihan DragonFly Swimming Club.
            </p>
        </div>

        <?php if ($canManage): ?>
            <a href="<?= APP_URL ?>/schedules.php?action=create"
               class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>
                Tambah Jadwal
            </a>
        <?php endif; ?>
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
    $totalSchedules = count($schedules);
    $activeSchedules = count(array_filter(
        $schedules,
        fn($item) => $item['status'] === 'active'
    ));
    $inactiveSchedules = $totalSchedules - $activeSchedules;
    ?>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Jadwal</div>
                    <h3 class="fw-bold mb-0"><?= $totalSchedules ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Jadwal Aktif</div>
                    <h3 class="fw-bold text-success mb-0"><?= $activeSchedules ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Jadwal Tidak Aktif</div>
                    <h3 class="fw-bold text-secondary mb-0"><?= $inactiveSchedules ?></h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Tabel Jadwal -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Daftar Jadwal Latihan</h5>
                <span class="text-muted small">
                    <?= $totalSchedules ?> jadwal
                </span>
            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Program</th>
                            <th>Hari</th>
                            <th>Jam Latihan</th>
                            <th>Lokasi</th>
                            <th>Status</th>

                            <?php if ($canManage): ?>
                                <th class="text-center">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($schedules)): ?>

                            <tr>
                                <td colspan="<?= $canManage ? 7 : 6 ?>"
                                    class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    Belum ada jadwal latihan.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($schedules as $index => $schedule): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars(
                                            $schedule['program_name'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= $days[(int) $schedule['day_of_week']] ?? '-' ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(substr($schedule['start_time'], 0, 5)) ?>
                                        -
                                        <?= htmlspecialchars(substr($schedule['end_time'], 0, 5)) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $schedule['location'] ?: '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?php if ($schedule['status'] === 'active'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>

                                    <?php if ($canManage): ?>
                                        <td class="text-center">

                                            <div class="d-flex justify-content-center gap-1">

                                                <a href="<?= APP_URL ?>/schedules.php?action=edit&id=<?= (int) $schedule['id'] ?>"
                                                   class="btn btn-sm btn-outline-primary"
                                                   title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <form method="POST"
                                                      action="<?= APP_URL ?>/schedules.php?action=status&id=<?= (int) $schedule['id'] ?>"
                                                      onsubmit="return confirm('Yakin ingin mengubah status jadwal ini?')">

                                                    <input type="hidden"
                                                           name="status"
                                                           value="<?= $schedule['status'] === 'active' ? 'inactive' : 'active' ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-warning"
                                                            title="Ubah Status">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                </form>

                                                <form method="POST"
                                                      action="<?= APP_URL ?>/schedules.php?action=delete&id=<?= (int) $schedule['id'] ?>"
                                                      onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>

                                            </div>

                                        </td>
                                    <?php endif; ?>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>
