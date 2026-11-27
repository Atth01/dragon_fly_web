
<?php
$deletedMembers = $deletedMembers ?? [];

$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
};

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';
?>

<div class="container-fluid py-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-archive me-2"></i>
                Arsip Penempatan Anggota
            </h4>
            <p class="text-muted mb-0">
                Data penempatan anggota yang telah dihapus dan masih dapat dipulihkan.
            </p>
        </div>

        <a href="<?= APP_URL ?>/coach_assignments.php?tab=members"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    <!-- Notifikasi -->
    <?php if ($message === 'restored'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            Penempatan anggota berhasil dipulihkan.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($message === 'error'): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?= $escape($detail ?: 'Terjadi kesalahan saat memproses data.') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Ringkasan -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Data Arsip</div>
                    <h3 class="fw-bold mb-0">
                        <?= count($deletedMembers) ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Arsip -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-clock-history me-2"></i>
                Riwayat Penghapusan
            </h6>
        </div>

        <div class="card-body">

            <?php if (empty($deletedMembers)): ?>

                <div class="text-center py-5">
                    <i class="bi bi-archive text-muted"
                       style="font-size: 3rem;"></i>

                    <h6 class="fw-semibold mt-3">
                        Belum Ada Data Arsip
                    </h6>

                    <p class="text-muted small mb-0">
                        Penempatan anggota yang dihapus akan muncul di halaman ini.
                    </p>
                </div>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th width="50">No.</th>
                                <th>Anggota</th>
                                <th>Program</th>
                                <th>Jadwal Latihan</th>
                                <th>Periode</th>
                                <th>Tanggal Dihapus</th>
                                <th>Dihapus Oleh</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($deletedMembers as $index => $item): ?>

                                <tr>
                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            <?= $escape($item['member_name']) ?>
                                        </div>
                                        <small class="text-muted">
                                            <?= $escape($item['member_code']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= $escape($item['program_name']) ?>
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            <?= $escape($item['day_of_week']) ?>
                                        </div>
                                        <small class="text-muted">
                                            <?= $escape(substr((string) $item['start_time'], 0, 5)) ?>
                                            -
                                            <?= $escape(substr((string) $item['end_time'], 0, 5)) ?>
                                        </small>
                                        <?php if (!empty($item['location'])): ?>
                                            <div class="small text-muted">
                                                <?= $escape($item['location']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div>
                                            <?= !empty($item['start_date'])
                                                ? date('d/m/Y', strtotime($item['start_date']))
                                                : '-' ?>
                                        </div>
                                        <small class="text-muted">
                                            s.d.
                                            <?= !empty($item['end_date'])
                                                ? date('d/m/Y', strtotime($item['end_date']))
                                                : 'Tidak ditentukan' ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= !empty($item['deleted_at'])
                                            ? date('d/m/Y H:i', strtotime($item['deleted_at']))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <?= $escape($item['deleted_by_name'] ?? 'Pengguna tidak tersedia') ?>
                                    </td>

                                    <td class="text-center">
                                        <form
                                            action="<?= APP_URL ?>/coach_assignments.php?action=member_restore&id=<?= (int) $item['id'] ?>"
                                            method="POST"
                                            onsubmit="return confirm('Pulihkan penempatan anggota ini?');"
                                        >
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>
                                                Restore
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

                <div class="text-muted small mt-2">
                    Menampilkan <?= count($deletedMembers) ?> data arsip.
                </div>

            <?php endif; ?>

        </div>
    </div>

</div>
