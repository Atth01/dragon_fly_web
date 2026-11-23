<?php

declare(strict_types=1);

$users = $users ?? [];

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

$totalUsers = count($users);
$activeUsers = 0;
$inactiveUsers = 0;

foreach ($users as $item) {
    if ($item['status'] === 'active') {
        $activeUsers++;
    } else {
        $inactiveUsers++;
    }
}

$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
};

$roleLabels = [
    'admin' => 'Admin',
    'management' => 'Management',
    'coach' => 'Coach'
];

$roleClasses = [
    'admin' => 'bg-danger',
    'management' => 'bg-primary',
    'coach' => 'bg-info text-dark'
];

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h4 class="mb-1">Manajemen Pengguna</h4>

            <p class="text-muted mb-0">
                Kelola akun pengguna DragonFly Swimming Club.
            </p>
        </div>

        <a href="<?= APP_URL ?>/users.php?action=create"
           class="btn btn-primary">

            <i class="bi bi-plus-lg me-1"></i>
            Tambah Pengguna

        </a>

    </div>

    <!-- Notifikasi -->
    <?php if ($message === 'created'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Pengguna berhasil ditambahkan.

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php elseif ($message === 'status_updated'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Status pengguna berhasil diperbarui.

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php elseif ($message === 'password_updated'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Password pengguna berhasil diperbarui.

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php elseif ($message === 'error'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $e($detail ?: 'Terjadi kesalahan.') ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

        <?php elseif ($message === 'deleted'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Pengguna berhasil dihapus.

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php endif; ?>

    <!-- Statistik -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-2">Total Pengguna</p>

                    <h3 class="mb-0">
                        <?= $totalUsers ?>
                    </h3>

                </div>
            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-2">Pengguna Aktif</p>

                    <h3 class="mb-0 text-success">
                        <?= $activeUsers ?>
                    </h3>

                </div>
            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">

                    <p class="text-muted mb-2">Pengguna Tidak Aktif</p>

                    <h3 class="mb-0 text-danger">
                        <?= $inactiveUsers ?>
                    </h3>

                </div>
            </div>

        </div>

    </div>

    <!-- Tabel Pengguna -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="mb-0">
                    Daftar Pengguna
                </h5>

                <span class="badge bg-primary">
                    <?= $totalUsers ?> Pengguna
                </span>

            </div>

            <?php if (empty($users)): ?>

                <div class="text-center py-5">

                    <i class="bi bi-people text-secondary"
                       style="font-size: 3rem;"></i>

                    <h5 class="mt-3">
                        Belum Ada Pengguna
                    </h5>

                    <p class="text-muted mb-3">
                        Belum ada akun pengguna yang terdaftar.
                    </p>

                    <a href="<?= APP_URL ?>/users.php?action=create"
                       class="btn btn-primary">

                        <i class="bi bi-plus-lg me-1"></i>
                        Tambah Pengguna

                    </a>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th style="width: 50px;">No.</th>
                                <th>Nama Pengguna</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Relasi</th>
                                <th>Status</th>
                                <th>Terakhir Login</th>
                                <th class="text-center">Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($users as $index => $item): ?>

                                <?php
                                $role = $item['role_name'] ?? '';
                                $status = $item['status'] ?? 'inactive';

                                $roleLabel = $roleLabels[$role] ?? ucfirst($role);

                                $roleClass = $roleClasses[$role] ?? 'bg-secondary';
                                ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= $e($item['name']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= $e($item['username']) ?>
                                    </td>

                                    <td>
                                        <?= $e($item['email'] ?: '-') ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= $roleClass ?>">
                                            <?= $e($roleLabel) ?>
                                        </span>
                                    </td>

                                    <td>

                                        <?php if ($role === 'coach'): ?>

                                            <?php if (!empty($item['coach_name'])): ?>

                                                <span class="text-success">
                                                    <i class="bi bi-link-45deg me-1"></i>
                                                    <?= $e($item['coach_name']) ?>
                                                </span>

                                            <?php else: ?>

                                                <span class="text-warning">
                                                    Belum terhubung
                                                </span>

                                            <?php endif; ?>

                                        <?php else: ?>

                                            <span class="text-muted">-</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($status === 'active'): ?>

                                            <span class="badge bg-success">
                                                Aktif
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Tidak Aktif
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?php if (!empty($item['last_login_at'])): ?>

                                            <?= $e(
                                                date(
                                                    'd-m-Y H:i',
                                                    strtotime($item['last_login_at'])
                                                )
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Belum pernah login
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            
                                            <a href="<?= APP_URL ?>/users.php?action=edit&id=<?= (int) $item['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Edit Pengguna">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <!-- Tombol status -->
                                            <?php if ($status === 'active'): ?>

                                                <form
                                                    action="<?= APP_URL ?>/users.php?action=status&id=<?= (int) $item['id'] ?>"
                                                    method="POST"
                                                    onsubmit="return confirm('Nonaktifkan akun ini?')">

                                                    <input type="hidden"
                                                           name="status"
                                                           value="inactive">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-warning"
                                                            title="Nonaktifkan">

                                                        <i class="bi bi-person-dash"></i>

                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <form
                                                    action="<?= APP_URL ?>/users.php?action=status&id=<?= (int) $item['id'] ?>"
                                                    method="POST"
                                                    onsubmit="return confirm('Aktifkan akun ini?')">

                                                    <input type="hidden"
                                                           name="status"
                                                           value="active">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-success"
                                                            title="Aktifkan">

                                                        <i class="bi bi-person-check"></i>

                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                            <!-- Tombol reset password -->
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Reset Password"
                                                data-bs-toggle="modal"
                                                data-bs-target="#resetPasswordModal"
                                                data-user-id="<?= (int) $item['id'] ?>"
                                                data-user-name="<?= $e($item['name']) ?>">

                                                <i class="bi bi-key"></i>

                                            </button>

                                            <!-- Tombol Hapus -->
                                            <form
                                                action="<?= APP_URL ?>/users.php?action=delete&id=<?= (int) $item['id'] ?>"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus akun <?= $e($item['name']) ?>? Penghapusan ini bersifat permanen.')"
                                            >
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Hapus Pengguna"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>



                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<!-- Modal Reset Password -->
<div class="modal fade"
     id="resetPasswordModal"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form id="resetPasswordForm" method="POST">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Reset Password
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <p class="text-muted">
                        Reset password untuk:
                        <strong id="resetUserName"></strong>
                    </p>

                    <div class="mb-3">

                        <label class="form-label">
                            Password Baru
                        </label>

                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="8"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Konfirmasi Password
                        </label>

                        <input type="password"
                               name="confirm_password"
                               class="form-control"
                               minlength="8"
                               required>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-key me-1"></i>
                        Reset Password

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('resetPasswordModal');

    if (!modal) {
        return;
    }

    modal.addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        const userId = button.getAttribute('data-user-id');
        const userName = button.getAttribute('data-user-name');

        document.getElementById('resetUserName').textContent = userName;

        document.getElementById('resetPasswordForm').action =
            '<?= APP_URL ?>/users.php?action=reset_password&id=' + userId;

    });

});
</script>
