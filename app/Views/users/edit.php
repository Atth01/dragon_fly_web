<?php

// Pastikan data pengguna tersedia
$editUser = $editUser ?? [];

if (empty($editUser)) {
    echo '<div class="alert alert-danger">Data pengguna tidak ditemukan.</div>';
    return;
}

// Role pengguna
$currentRole = $editUser['role_name'] ?? $editUser['role'] ?? '';
$currentCoachId = $editUser['coach_id'] ?? null;

// Data pilihan
$roles = $roles ?? [];
$coaches = $coaches ?? [];

?>

<div class="container-fluid">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Edit Pengguna</h4>
            <p class="text-muted mb-0">
                Perbarui informasi akun pengguna DragonFly.
            </p>
        </div>

        <a href="<?= APP_URL ?>/users.php"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    <!-- Form -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form
                action="<?= APP_URL ?>/users.php?action=update&id=<?= (int) $editUser['id'] ?>"
                method="POST"
            >

                <div class="row g-3">

                    <!-- Role -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Role Pengguna
                        </label>

                        <select name="role"
                                id="role"
                                class="form-select"
                                required>

                            <?php foreach ($roles as $role): ?>
                                <option
                                    value="<?= htmlspecialchars($role['name']) ?>"
                                    <?= $currentRole === $role['name'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars(ucfirst($role['name'])) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- Nama -->
                    <div class="col-md-6" id="nameField">
                        <label class="form-label fw-semibold">
                            Nama Pengguna
                        </label>

                        <input
                            type="text"
                            name="name"
                            id="name"
                            class="form-control"
                            value="<?= htmlspecialchars($editUser['name'] ?? '') ?>"
                        >
                    </div>

                    <!-- Data Coach -->
                    <div class="col-md-6 d-none" id="coachField">
                        <label class="form-label fw-semibold">
                            Hubungkan Data Pelatih
                        </label>

                        <select name="coach_id"
                                id="coach_id"
                                class="form-select">

                            <option value="">Pilih Pelatih</option>

                            <?php
                            // Cek apakah coach saat ini tersedia dalam daftar.
                            $currentCoachAvailable = false;

                            foreach ($coaches as $coach) {
                                if ((int) $coach['id'] === (int) $currentCoachId) {
                                    $currentCoachAvailable = true;
                                    break;
                                }
                            }
                            ?>

                            <!-- Pertahankan relasi coach saat ini -->
                            <?php if ($currentCoachId && !$currentCoachAvailable): ?>
                                <option value="<?= (int) $currentCoachId ?>" selected>
                                    <?= htmlspecialchars($editUser['coach_name'] ?? 'Pelatih saat ini') ?>
                                </option>
                            <?php endif; ?>

                            <?php foreach ($coaches as $coach): ?>
                                <option
                                    value="<?= (int) $coach['id'] ?>"
                                    <?= (string) $currentCoachId === (string) $coach['id'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($coach['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>

                        <small class="text-muted">
                            Pilih data pelatih yang akan dihubungkan dengan akun ini.
                        </small>
                    </div>

                    <!-- Username -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Username
                        </label>

                        <input
                            type="text"
                            name="username"
                            class="form-control"
                            value="<?= htmlspecialchars($editUser['username'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- Email -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?= htmlspecialchars($editUser['email'] ?? '') ?>"
                        >
                    </div>

                    <!-- Password Info -->
                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle me-2"></i>
                            Password akun tidak berubah ketika data diedit.
                            Gunakan fitur Reset Password untuk mengganti password.
                        </div>
                    </div>

                </div>

                <!-- Actions -->
                <div class="d-flex justify-content-end gap-2 mt-4">

                    <a href="<?= APP_URL ?>/users.php"
                       class="btn btn-light">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const role = document.getElementById('role');
    const nameField = document.getElementById('nameField');
    const coachField = document.getElementById('coachField');

    const nameInput = document.getElementById('name');
    const coachSelect = document.getElementById('coach_id');

    function toggleFields() {

        const isCoach = role.value === 'coach';

        nameField.classList.toggle('d-none', isCoach);
        coachField.classList.toggle('d-none', !isCoach);

        nameInput.required = !isCoach;
        coachSelect.required = isCoach;
    }

    role.addEventListener('change', toggleFields);

    toggleFields();

});
</script>
