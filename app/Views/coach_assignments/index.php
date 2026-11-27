
<?php

$assignments = $assignments ?? [];
$memberAssignments = $memberAssignments ?? [];

$memberPagination = $memberPagination ?? [
    'data' => [],
    'total' => 0,
    'page' => 1,
    'per_page' => 10,
    'total_pages' => 0
];

$memberStatus = $_GET['member_status'] ?? 'active';
$memberSearch = trim($_GET['member_search'] ?? '');
$programId = (int) ($programId ?? 0);
$programs = $programs ?? [];

$memberPage = (int) ($memberPagination['page'] ?? 1);
$memberPerPage = (int) ($memberPagination['per_page'] ?? 10);
$memberTotal = (int) ($memberPagination['total'] ?? 0);
$memberTotalPages = (int) ($memberPagination['total_pages'] ?? 0);

$activeTab = $_GET['tab'] ?? 'members';

if (!in_array($activeTab, ['members', 'coaches'], true)) {
    $activeTab = 'members';
}

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

$notifications = [
    'created' => ['success', 'Data berhasil disimpan.'],
    'deleted' => ['success', 'Data berhasil dihapus.'],
    'updated' => ['success', 'Data berhasil diperbarui.'],
    'error' => ['danger', $detail ?: 'Terjadi kesalahan.'],
];

$statusLabels = [
    'planned' => ['Terjadwal', 'primary'],
    'completed' => ['Selesai', 'success'],
    'cancelled' => ['Dibatalkan', 'danger'],
];

$dayLabels = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

$totalCoaches = count($assignments);

$uniqueCoaches = count(array_unique(
    array_column($assignments, 'coach_id')
));


?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manajemen Penempatan</h4>
            <p class="text-muted mb-0">
                Kelola anggota dan pelatih pada jadwal latihan DragonFly.
            </p>
        </div>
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
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Penempatan Anggota</div>
                    <h3 class="fw-bold text-primary mb-0">
                        <?= number_format($memberTotal) ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Penugasan Pelatih</div>
                    <h3 class="fw-bold mb-0">
                        <?= $totalCoaches ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Pelatih Terlibat</div>
                    <h3 class="fw-bold text-success mb-0">
                        <?= $uniqueCoaches ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Tab Navigasi -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white border-bottom-0 pt-3">

            <ul class="nav nav-tabs card-header-tabs">

                <li class="nav-item">
                    <a class="nav-link <?= $activeTab === 'members' ? 'active fw-semibold' : '' ?>"
                       href="<?= APP_URL ?>/coach_assignments.php?tab=members">
                        <i class="bi bi-people me-1"></i>
                        Penempatan Anggota
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $activeTab === 'coaches' ? 'active fw-semibold' : '' ?>"
                       href="<?= APP_URL ?>/coach_assignments.php?tab=coaches">
                        <i class="bi bi-person-workspace me-1"></i>
                        Penugasan Pelatih
                    </a>
                </li>

            </ul>

        </div>

        <div class="card-body">

            <?php if ($activeTab === 'members'): ?>

                <!-- TAB ANGGOTA -->                              
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">Penempatan Anggota</h5>
                        <p class="text-muted small mb-0">
                            Atur anggota yang mengikuti jadwal latihan rutin.
                        </p>
                    </div>

                    <div class="d-flex gap-2">

                        <!-- Arsip Penempatan -->
                        <a href="<?= APP_URL ?>/coach_assignments.php?action=deleted_members"
                        class="btn btn-outline-secondary">
                            <i class="bi bi-archive me-1"></i>
                            Arsip
                        </a>

                        <!-- Tambah Anggota -->
                        <a href="<?= APP_URL ?>/coach_assignments.php?action=member_create"
                        class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>
                            Tambah Anggota
                        </a>

                    </div>
                </div>


                <!-- Tab Aktif dan Riwayat -->
                <ul class="nav nav-pills mb-3">

                    <li class="nav-item">
                        <a class="nav-link <?= $memberStatus === 'active' ? 'active' : '' ?>"
                        href="<?= APP_URL ?>/coach_assignments.php?tab=members&member_status=active&member_search=<?= urlencode($memberSearch) ?>&program_id=<?= $programId ?>">
                            Aktif
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= $memberStatus === 'history' ? 'active' : '' ?>"
                        href="<?= APP_URL ?>/coach_assignments.php?tab=members&member_status=history&member_search=<?= urlencode($memberSearch) ?>&program_id=<?= $programId ?>">
                            Riwayat
                        </a>
                    </li>

                </ul>

                <!-- Pencarian dan Filter -->
                <form method="GET"
                    action="<?= APP_URL ?>/coach_assignments.php"
                    class="row g-2 mb-3">

                    <input type="hidden" name="tab" value="members">

                    <input type="hidden"
                        name="member_status"
                        value="<?= htmlspecialchars($memberStatus, ENT_QUOTES, 'UTF-8') ?>">

                    <!-- Pencarian Anggota -->
                    <div class="col-md-4">
                        <input type="text"
                            name="member_search"
                            class="form-control"
                            placeholder="Cari nama atau kode anggota..."
                            value="<?= htmlspecialchars($memberSearch, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <!-- Filter Program -->
                    <div class="col-md-3">
                        <select name="program_id" class="form-select">

                            <option value="0">Semua Program</option>

                            <?php foreach ($programs as $program): ?>
                                <option value="<?= (int) $program['id'] ?>"
                                    <?= $programId === (int) $program['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(
                                        $program['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- Tombol -->
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-1"></i>
                            Cari
                        </button>

                        <a href="<?= APP_URL ?>/coach_assignments.php?tab=members&member_status=<?= urlencode($memberStatus) ?>"
                        class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>

                </form>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Anggota</th>
                                <th>Program</th>
                                <th>Hari</th>
                                <th>Jam</th>
                                <th>Lokasi</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($memberAssignments)): ?>

                                <tr>
                                    <td colspan="9"
                                        class="text-center py-5 text-muted">

                                        <i class="bi bi-people fs-2 d-block mb-2"></i>

                                        Belum ada anggota yang ditempatkan.

                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($memberAssignments as $index => $item): ?>

                                    <tr>

                                        <td>
                                            <?= (($memberPage - 1) * $memberPerPage) + $index + 1 ?>
                                        </td>

                                        <td>
                                            <div class="fw-semibold">
                                                <?= htmlspecialchars(
                                                    $item['member_name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </div>

                                            <small class="text-muted">
                                                <?= htmlspecialchars(
                                                    $item['member_code'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item['program_name'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $dayLabels[(int) $item['day_of_week']] ?? '-' ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(substr($item['start_time'], 0, 5)) ?>
                                            -
                                            <?= htmlspecialchars(substr($item['end_time'], 0, 5)) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item['location'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= date('d/m/Y', strtotime($item['start_date'])) ?>

                                            <br>

                                            <small class="text-muted">
                                                <?= !empty($item['end_date'])
                                                    ? 's/d ' . date('d/m/Y', strtotime($item['end_date']))
                                                    : 'Tanpa batas waktu' ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?php
                                            $today = date('Y-m-d');

                                            if ($item['status'] === 'inactive') {
                                                $placementLabel = 'Tidak Aktif';
                                                $placementColor = 'secondary';
                                            } elseif ($item['start_date'] > $today) {
                                                $placementLabel = 'Terjadwal';
                                                $placementColor = 'info';
                                            } elseif (
                                                !empty($item['end_date']) &&
                                                $item['end_date'] < $today
                                            ) {
                                                $placementLabel = 'Berakhir';
                                                $placementColor = 'secondary';
                                            } else {
                                                $placementLabel = 'Aktif';
                                                $placementColor = 'success';
                                            }
                                            ?>

                                            <span class="badge bg-<?= $placementColor ?>">
                                                <?= $placementLabel ?>
                                            </span>
                                        </td>

                                        <td class="text-center">

                                            
                                            <div class="d-flex justify-content-center gap-1">

                                                <!-- Edit Penempatan -->
                                                <a href="<?= APP_URL ?>/coach_assignments.php?action=member_edit&id=<?= (int) $item['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit Penempatan">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <!-- Ubah Status -->
                                                <form method="POST"
                                                    action="<?= APP_URL ?>/coach_assignments.php?action=member_status&id=<?= (int) $item['id'] ?>"
                                                    onsubmit="return confirm('Yakin ingin mengubah status penempatan ini?')">

                                                    <input type="hidden"
                                                        name="status"
                                                        value="<?= $item['status'] === 'active' ? 'inactive' : 'active' ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-warning"
                                                            title="Ubah Status">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                </form>

                                                <!-- Hapus -->
                                                <form method="POST"
                                                    action="<?= APP_URL ?>/coach_assignments.php?action=member_delete&id=<?= (int) $item['id'] ?>"
                                                    onsubmit="return confirm('Yakin ingin menghapus penempatan anggota ini?')">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>

                                            </div>


                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- Informasi dan Pagination -->
                    <div class="d-flex flex-column flex-md-row
                                justify-content-between align-items-center gap-3 mt-3">

                        <div class="text-muted small">
                            Menampilkan
                            <?= $memberTotal > 0
                                ? (($memberPage - 1) * $memberPerPage) + 1
                                : 0 ?>
                            -
                            <?= min($memberPage * $memberPerPage, $memberTotal) ?>
                            dari <?= number_format($memberTotal) ?> data
                        </div>

                        <div class="d-flex align-items-center gap-2">

                            <form method="GET"
                                action="<?= APP_URL ?>/coach_assignments.php">

                                <input type="hidden" name="tab" value="members">
                                <input type="hidden"
                                    name="member_status"
                                    value="<?= htmlspecialchars($memberStatus) ?>">
                                <input type="hidden"
                                    name="member_search"
                                    value="<?= htmlspecialchars($memberSearch, ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden"
                                    name="program_id"
                                    value="<?= $programId ?>">    
                                <select name="member_per_page"
                                        class="form-select form-select-sm"
                                        onchange="this.form.submit()">

                                    <?php foreach ([10, 25, 50] as $limit): ?>
                                        <option value="<?= $limit ?>"
                                            <?= $memberPerPage === $limit ? 'selected' : '' ?>>
                                            <?= $limit ?> data
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </form>

                            <?php if ($memberTotalPages > 1): ?>

                                <nav>
                                    <ul class="pagination pagination-sm mb-0">

                                        <li class="page-item <?= $memberPage <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link"
                                            href="<?= APP_URL ?>/coach_assignments.php?tab=members&member_status=<?= urlencode($memberStatus) ?>&member_search=<?= urlencode($memberSearch) ?>&member_per_page=<?= $memberPerPage ?>&program_id=<?= $programId ?>&member_page=<?= max(1, $memberPage - 1) ?>"
                                                &laquo;
                                            </a>
                                        </li>

                                        <?php for (
                                            $pageNumber = max(1, $memberPage - 2);
                                            $pageNumber <= min($memberTotalPages, $memberPage + 2);
                                            $pageNumber++
                                        ): ?>

                                            <li class="page-item <?= $pageNumber === $memberPage ? 'active' : '' ?>">
                                                <a class="page-link"
                                                href="<?= APP_URL ?>/coach_assignments.php?tab=members&member_status=<?= urlencode($memberStatus) ?>&member_search=<?= urlencode($memberSearch) ?>&member_per_page=<?= $memberPerPage ?>&program_id=<?= $programId ?>&member_page=<?= $pageNumber ?>">
                                                    <?= $pageNumber ?>
                                                </a>
                                            </li>

                                        <?php endfor; ?>

                                        <li class="page-item <?= $memberPage >= $memberTotalPages ? 'disabled' : '' ?>">
                                            <a class="page-link"
                                            href="<?= APP_URL ?>/coach_assignments.php?tab=members&member_status=<?= urlencode($memberStatus) ?>&member_search=<?= urlencode($memberSearch) ?>&member_per_page=<?= $memberPerPage ?>&program_id=<?= $programId ?>&member_page=<?= min($memberTotalPages, $memberPage + 1) ?>">
                                                &raquo;
                                            </a>
                                        </li>

                                    </ul>
                                </nav>

                            <?php endif; ?>

                        </div>

                    </div>

            <?php else: ?>

                <!-- TAB PELATIH -->

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>
                        <h5 class="fw-bold mb-1">Penugasan Pelatih</h5>
                        <p class="text-muted small mb-0">
                            Kelola pelatih yang bertugas pada setiap sesi latihan.
                        </p>
                    </div>

                    <a href="<?= APP_URL ?>/coach_assignments.php?action=create"
                       class="btn btn-primary">

                        <i class="bi bi-plus-lg me-1"></i>
                        Tambah Pelatih

                    </a>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Pelatih</th>
                                <th>Program</th>
                                <th>Tanggal Sesi</th>
                                <th>Jam</th>
                                <th>Lokasi</th>
                                <th>Status Sesi</th>
                                <th>Catatan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($assignments)): ?>

                                <tr>
                                    <td colspan="9"
                                        class="text-center py-5 text-muted">

                                        <i class="bi bi-person-workspace fs-2 d-block mb-2"></i>

                                        Belum ada penugasan pelatih.

                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($assignments as $index => $assignment): ?>

                                    <?php
                                    $status = $assignment['session_status'];

                                    $statusInfo = $statusLabels[$status]
                                        ?? ['Tidak diketahui', 'secondary'];
                                    ?>

                                    <tr>

                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <div class="fw-semibold">
                                                <?= htmlspecialchars(
                                                    $assignment['coach_name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </div>

                                            <small class="text-muted">
                                                <?= htmlspecialchars(
                                                    $assignment['coach_phone'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $assignment['program_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                'd/m/Y',
                                                strtotime($assignment['session_date'])
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(substr($assignment['start_time'], 0, 5)) ?>
                                            -
                                            <?= htmlspecialchars(substr($assignment['end_time'], 0, 5)) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $assignment['location'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-<?= $statusInfo[1] ?>">
                                                <?= $statusInfo[0] ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $assignment['assignment_notes'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td class="text-center">

                                            <form method="POST"
                                                

                                                  action="<?= APP_URL ?>/coach_assignments.php?action=delete&id=<?= (int) $assignment['id'] ?>"
                                                  onsubmit="return confirm('Yakin ingin menghapus penugasan pelatih ini?')">

                                                  
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="Hapus Penugasan">

                                                    <i class="bi bi-trash"></i>

                                                </button>

                                                

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
