<?php

declare(strict_types=1);

$roles = $roles ?? [];
$coaches = $coaches ?? [];

$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Tambah Pengguna</h4>

            <p class="text-muted mb-0">
                Buat akun baru untuk pengelola dan pelatih DragonFly.
            </p>
        </div>

        <a href="<?= APP_URL ?>/users.php"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>
            Kembali

        </a>

    </div>

    <!-- Notifikasi -->
    <?php if ($message === 'error'): ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $e($detail ?: 'Terjadi kesalahan saat membuat pengguna.') ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>

    <div class="row justify-content-center">

        <div class="col-lg-9 col-xl-8">

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <form action="<?= APP_URL ?>/users.php?action=store"
                          method="POST"
                          id="createUserForm">

                        <!-- Informasi Akun -->
                        <div class="mb-4">

                            <h5 class="mb-1">
                                <i class="bi bi-person-circle me-2 text-primary"></i>
                                Informasi Akun
                            </h5>

                            <p class="text-muted small mb-0">
                                Tentukan identitas dan hak akses pengguna.
                            </p>

                        </div>

                        <!-- Role -->
                        <div class="mb-3">

                            <label for="role_name" class="form-label">
                                Role Pengguna
                                <span class="text-danger">*</span>
                            </label>

                            <select
                                name="role_name"
                                id="role_name"
                                class="form-select"
                                required>

                                <option value="">
                                    Pilih Role Pengguna
                                </option>

                                <?php foreach ($roles as $role): ?>

                                    <option value="<?= $e($role['name']) ?>">
                                        <?= $e(ucfirst($role['name'])) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Nama pengguna biasa -->
                        <div class="mb-3" id="nameGroup">

                            <label for="name" class="form-label">
                                Nama Lengkap
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                name="name"
                                id="name"
                                class="form-control"
                                maxlength="150"
                                placeholder="Masukkan nama lengkap">

                            <div class="form-text">
                                Digunakan sebagai nama tampilan akun.
                            </div>

                        </div>

                        <!-- Pilihan data pelatih -->
                        <div class="mb-3 d-none" id="coachGroup">

                            <label for="coach_id" class="form-label">
                                Data Pelatih
                                <span class="text-danger">*</span>
                            </label>

                            <select
                                name="coach_id"
                                id="coach_id"
                                class="form-select">

                                <option value="">
                                    Pilih Pelatih
                                </option>

                                <?php foreach ($coaches as $coach): ?>

                                    <option
                                        value="<?= (int) $coach['id'] ?>"
                                        data-name="<?= $e($coach['name']) ?>">

                                        <?= $e($coach['name']) ?>

                                        <?php if (!empty($coach['specialization'])): ?>
                                            - <?= $e($coach['specialization']) ?>
                                        <?php endif; ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <div class="form-text">
                                Hanya pelatih aktif yang belum memiliki akun.
                                Nama akun akan mengikuti data pelatih.
                            </div>

                            <?php if (empty($coaches)): ?>

                                <div class="alert alert-warning mt-2 mb-0">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Belum ada pelatih aktif yang tersedia untuk dibuatkan akun.
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="row">

                            <!-- Username -->
                            <div class="col-md-6 mb-3">

                                <label for="username" class="form-label">
                                    Username
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="username"
                                    id="username"
                                    class="form-control"
                                    minlength="4"
                                    maxlength="50"
                                    pattern="[a-zA-Z0-9_.-]{4,50}"
                                    placeholder="Contoh: coach_dragonfly"
                                    autocomplete="off"
                                    required>

                                <div class="form-text">
                                    Minimal 4 karakter. Gunakan huruf, angka, titik,
                                    garis bawah, atau tanda hubung.
                                </div>

                            </div>

                            <!-- Email -->
                            <div class="col-md-6 mb-3">

                                <label for="email" class="form-label">
                                    Email
                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    class="form-control"
                                    maxlength="150"
                                    placeholder="nama@email.com"
                                    autocomplete="off">

                                <div class="form-text">
                                    Email bersifat opsional.
                                </div>

                            </div>

                        </div>

                        <hr class="my-4">

                        <!-- Password -->
                        <div class="mb-4">

                            <h5 class="mb-1">
                                <i class="bi bi-shield-lock me-2 text-primary"></i>
                                Keamanan Akun
                            </h5>

                            <p class="text-muted small mb-0">
                                Tentukan password awal untuk pengguna.
                            </p>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label for="password" class="form-label">
                                    Password
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    class="form-control"
                                    minlength="8"
                                    placeholder="Minimal 8 karakter"
                                    autocomplete="new-password"
                                    required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label for="confirm_password" class="form-label">
                                    Konfirmasi Password
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="password"
                                    name="confirm_password"
                                    id="confirm_password"
                                    class="form-control"
                                    minlength="8"
                                    placeholder="Ulangi password"
                                    autocomplete="new-password"
                                    required>

                            </div>

                        </div>

                        <div class="alert alert-info">

                            <i class="bi bi-info-circle me-2"></i>

                            Akun baru akan dibuat dengan status
                            <strong>Aktif</strong> dan dapat digunakan untuk login.

                        </div>

                        <!-- Tombol -->
                        <div class="d-flex justify-content-end gap-2 mt-4">

                            <a href="<?= APP_URL ?>/users.php"
                               class="btn btn-light border">

                                Batal

                            </a>

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-person-plus me-1"></i>
                                Simpan Pengguna

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const roleSelect = document.getElementById('role_name');

    const nameGroup = document.getElementById('nameGroup');
    const nameInput = document.getElementById('name');

    const coachGroup = document.getElementById('coachGroup');
    const coachSelect = document.getElementById('coach_id');

    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');

    const form = document.getElementById('createUserForm');

    function toggleRoleFields() {

        const role = roleSelect.value;

        if (role === 'coach') {

            nameGroup.classList.add('d-none');
            nameInput.required = false;
            nameInput.disabled = true;

            coachGroup.classList.remove('d-none');
            coachSelect.required = true;
            coachSelect.disabled = false;

        } else {

            nameGroup.classList.remove('d-none');
            nameInput.required = true;
            nameInput.disabled = false;

            coachGroup.classList.add('d-none');
            coachSelect.required = false;
            coachSelect.disabled = true;
            coachSelect.value = '';

        }
    }

    roleSelect.addEventListener('change', toggleRoleFields);

    toggleRoleFields();

    form.addEventListener('submit', function (event) {

        if (password.value !== confirmPassword.value) {

            event.preventDefault();

            alert('Konfirmasi password tidak cocok.');

            confirmPassword.focus();
        }

    });

});
</script>
