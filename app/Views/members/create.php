<?php

declare(strict_types=1);

/** @var array $programs */
$programs = $programs ?? [];

?>

<div class="mb-4">
    <h4 class="mb-1">Tambah Anggota</h4>
    <p class="text-muted mb-0">
        Daftarkan anggota baru DragonFly Swimming Club.
    </p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <?php if (empty($programs)): ?>
            <div class="alert alert-warning">
                Belum ada program latihan aktif.
                Silakan tambahkan atau aktifkan program terlebih dahulu.
            </div>
        <?php endif; ?>

        <form action="<?= APP_URL ?>/members.php?action=store"
              method="POST">

            <!-- DATA ANGGOTA -->
            <h5 class="mb-3">
                <i class="bi bi-person me-2"></i>
                Informasi Anggota
            </h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text"
                           name="name"
                           class="form-control"
                           maxlength="150"
                           placeholder="Nama lengkap anggota"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Lahir *</label>
                    <input type="date"
                           name="birth_date"
                           class="form-control"
                           max="<?= date('Y-m-d') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Jenis Kelamin *</label>
                    <select name="gender" class="form-select" required>
                        <option value="">Pilih Jenis Kelamin</option>
                        <option value="male">Laki-laki</option>
                        <option value="female">Perempuan</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Program Latihan *</label>
                    <select name="program_id"
                            class="form-select"
                            required>

                        <option value="">Pilih Program Latihan</option>

                        <?php foreach ($programs as $program): ?>
                            <option value="<?= (int) $program['id'] ?>">
                                <?= htmlspecialchars(
                                    $program['name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Bergabung *</label>
                    <input type="date"
                           name="join_date"
                           class="form-control"
                           value="<?= date('Y-m-d') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status Keanggotaan</label>
                    <select name="status" class="form-select">
                        <option value="active">Aktif</option>
                        <option value="inactive">Tidak Aktif</option>
                    </select>
                </div>

            </div>

            <hr class="my-4">

            <!-- DATA ORANG TUA -->
            <h5 class="mb-3">
                <i class="bi bi-people me-2"></i>
                Informasi Orang Tua / Wali
            </h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Nama Orang Tua / Wali *</label>
                    <input type="text"
                           name="parent_name"
                           class="form-control"
                           maxlength="150"
                           placeholder="Nama orang tua atau wali"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nomor HP *</label>
                    <input type="text"
                           name="parent_phone"
                           class="form-control"
                           maxlength="25"
                           placeholder="Contoh: 081234567890"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email"
                           name="parent_email"
                           class="form-control"
                           maxlength="150"
                           placeholder="Email orang tua/wali">
                </div>

                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="parent_address"
                              class="form-control"
                              rows="3"
                              placeholder="Alamat orang tua/wali"></textarea>
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex gap-2">

                <button type="submit"
                        class="btn btn-primary"
                        <?= empty($programs) ? 'disabled' : '' ?>>
                    <i class="bi bi-save me-1"></i>
                    Simpan Anggota
                </button>

                <a href="<?= APP_URL ?>/members.php"
                   class="btn btn-light border">
                    Batal
                </a>

            </div>

        </form>

    </div>
</div>
