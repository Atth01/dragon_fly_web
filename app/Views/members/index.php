<?php

declare(strict_types=1);

/** @var array $members */
$members = $members ?? [];

$canManage = in_array(
    currentUser()['role'] ?? '',
    ['admin', 'management'],
    true
);

$message = $_GET['message'] ?? '';

$notifications = [
    'created' => 'Data anggota berhasil ditambahkan.',
    'updated' => 'Data anggota berhasil diperbarui.',
    'status_updated' => 'Status anggota berhasil diperbarui.',
    'deleted' => 'Data anggota berhasil dihapus.',
];

?>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

    <div>
        <h4 class="mb-1">Manajemen Anggota</h4>
        <p class="text-muted mb-0">
            Kelola data anggota DragonFly Swimming Club.
        </p>
    </div>

    <?php if ($canManage): ?>
        <a href="<?= APP_URL ?>/members.php?action=create"
           class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Anggota
        </a>
    <?php endif; ?>

</div>

<!-- Notifikasi -->
<?php if (isset($notifications[$message])): ?>

    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($notifications[$message], ENT_QUOTES, 'UTF-8') ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"></button>
    </div>

<?php elseif ($message === 'error'): ?>

    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars(
            $_GET['detail'] ?? 'Operasi data anggota gagal dilakukan.',
            ENT_QUOTES,
            'UTF-8'
        ) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"></button>
    </div>

<?php elseif ($message === 'delete_error'): ?>

    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars(
            $_GET['detail'] ?? 'Data anggota gagal dihapus.',
            ENT_QUOTES,
            'UTF-8'
        ) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"></button>
    </div>

<?php endif; ?>


<!-- Pencarian dan Filter Anggota -->
<div class="card border-0 shadow-sm mb-4">

    <div class="card-body">

        <form method="GET"
              action="<?= APP_URL ?>/members.php">

            <div class="row g-3">

                <!-- Pencarian -->
                <div class="col-md-3">
                    <label class="form-label">Cari Anggota</label>

                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Nama atau kode anggota..."
                           value="<?= htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- Program -->
                <div class="col-md-3">
                    <label class="form-label">Program Latihan</label>

                    <select name="program_id" class="form-select">

                        <option value="">Semua Program</option>

                        <?php foreach ($programs as $program): ?>

                            <option value="<?= (int) $program['id'] ?>"
                                <?= (string) ($filters['program_id'] ?? '') === (string) $program['id'] ? 'selected' : '' ?>>

                                <?= htmlspecialchars($program['name'], ENT_QUOTES, 'UTF-8') ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- Status -->
                <div class="col-md-3">
                    <label class="form-label">Status</label>

                    <select name="status" class="form-select">

                        <option value="">Semua Status</option>

                        <option value="active"
                            <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>
                            Aktif
                        </option>

                        <option value="inactive"
                            <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                            Tidak Aktif
                        </option>

                    </select>
                </div>

                <!-- Jenis Kelamin -->
                <div class="col-md-3">
                    <label class="form-label">Jenis Kelamin</label>

                    <select name="gender" class="form-select">

                        <option value="">Semua Jenis Kelamin</option>

                        <option value="male"
                            <?= ($filters['gender'] ?? '') === 'male' ? 'selected' : '' ?>>
                            Laki-laki
                        </option>

                        <option value="female"
                            <?= ($filters['gender'] ?? '') === 'female' ? 'selected' : '' ?>>
                            Perempuan
                        </option>

                    </select>
                </div>

            </div>

            <div class="d-flex gap-2 mt-3">

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-1"></i>
                    Terapkan Filter
                </button>

                <a href="<?= APP_URL ?>/members.php"
                   class="btn btn-light border">
                    Reset
                </a>

            </div>

        </form>

    </div>

</div>


<!-- Ringkasan -->
<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small mb-1">Total Anggota</div>
                <h3 class="mb-0"><?= count($members) ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small mb-1">Anggota Aktif</div>
                <h3 class="mb-0">
                    <?= count(array_filter(
                        $members,
                        fn($member) => $member['status'] === 'active'
                    )) ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small mb-1">Anggota Tidak Aktif</div>
                <h3 class="mb-0">
                    <?= count(array_filter(
                        $members,
                        fn($member) => $member['status'] === 'inactive'
                    )) ?>
                </h3>
            </div>
        </div>
    </div>

</div>

<!-- Tabel Anggota -->
<div class="card border-0 shadow-sm">

    <div class="card-body">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Daftar Anggota</h5>

            <span class="badge bg-primary">
                <?= count($members) ?> Anggota
            </span>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th width="55">No.</th>
                        <th>Identitas Anggota</th>
                        <th>Tanggal Lahir</th>
                        <th>Jenis Kelamin</th>
                        <th>Program</th>
                        <th>Tanggal Bergabung</th>
                        <th>Status</th>

                        <?php if ($canManage): ?>
                            <th width="150">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($members)): ?>

                        <tr>
                            <td colspan="<?= $canManage ? 8 : 7 ?>"
                                class="text-center text-muted py-5">

                                <i class="bi bi-people fs-2 d-block mb-2"></i>

                                Belum ada data anggota.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($members as $index => $member): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <!-- Identitas -->
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>

                                    <div class="small text-muted">
                                        <?= htmlspecialchars($member['member_code'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </td>

                                <!-- Tanggal lahir -->
                                <td>
                                    <?= !empty($member['birth_date'])
                                        ? date('d-m-Y', strtotime($member['birth_date']))
                                        : '-' ?>
                                </td>

                                <!-- Jenis kelamin -->
                                <td>
                                    <?php
                                    $genderLabels = [
                                        'male' => 'Laki-laki',
                                        'female' => 'Perempuan',
                                        'L' => 'Laki-laki',
                                        'P' => 'Perempuan',
                                    ];

                                    $gender = $member['gender'] ?? '';
                                    ?>

                                    <?= htmlspecialchars(
                                        $genderLabels[$gender] ?? $gender ?: '-',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Program -->
                                <td>
                                    <?= htmlspecialchars(
                                        $member['program_name'] ?? '-',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- Tanggal bergabung -->
                                <td>
                                    <?= !empty($member['join_date'])
                                        ? date('d-m-Y', strtotime($member['join_date']))
                                        : '-' ?>
                                </td>

                                <!-- Status -->
                                <td>
                                    <?php if ($member['status'] === 'active'): ?>

                                        <span class="badge bg-success">
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            Tidak Aktif
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <!-- Aksi -->
                                <?php if ($canManage): ?>

                                    <td>
                                        <div class="d-flex gap-2">

                                            <a href="<?= APP_URL ?>/members.php?action=edit&id=<?= (int) $member['id'] ?>"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Edit anggota">

                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <form method="POST"
                                                  action="<?= APP_URL ?>/members.php?action=status&id=<?= (int) $member['id'] ?>"
                                                  onsubmit="return confirm('Yakin ingin mengubah status anggota ini?')">

                                                <input type="hidden"
                                                       name="status"
                                                       value="<?= $member['status'] === 'active' ? 'inactive' : 'active' ?>">

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        title="Ubah status">

                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>

                                            </form>

                                            <form method="POST"
                                                  action="<?= APP_URL ?>/members.php?action=delete&id=<?= (int) $member['id'] ?>"
                                                  onsubmit="return confirm('Yakin ingin menghapus anggota ini secara permanen?')">

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="Hapus anggota">

                                                    <i class="bi bi-trash"></i>
                                                </button>

                                            </form>


                                            <a href="<?= APP_URL ?>/members.php?action=detail&id=<?= (int) $member['id'] ?>"
                                            class="btn btn-sm btn-outline-info"
                                            title="Detail Anggota">
                                                <i class="bi bi-eye"></i>
                                            </a>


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
