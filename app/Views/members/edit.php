<?php

declare(strict_types=1);

/** @var array $member */
/** @var array $programs */

$member = $member ?? [];
$programs = $programs ?? [];

?>

<div class="mb-4">
    <h4 class="mb-1">Edit Anggota</h4>
    <p class="text-muted mb-0">
        Perbarui informasi anggota dan orang tua/wali.
    </p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <form action="<?= APP_URL ?>/members.php?action=update&id=<?= (int) $member['id'] ?>"
              method="POST">

            <!-- INFORMASI ANGGOTA -->
            <h5 class="mb-3">
                <i class="bi bi-person me-2"></i>
                Informasi Anggota
            </h5>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Kode Anggota</label>
                    <input type="text"
                           class="form-control"
                           value="<?= htmlspecialchars($member['member_code'], ENT_QUOTES, 'UTF-8') ?>"
                           readonly>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text"
                           name="name"
                           class="form-control"
                           maxlength="150"
                           value="<?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Lahir *</label>
                    <input type="date"
                           name="birth_date"
                           class="form-control"
                           max="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($member['birth_date'], ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Jenis Kelamin *</label>
                    <select name="gender" class="form-select" required>

                        <option value="male"
                            <?= $member['gender'] === 'male' ? 'selected' : '' ?>>
                            Laki-laki
                        </option>

                        <option value="female"
                            <?= $member['gender'] === 'female' ? 'selected' : '' ?>>
                            Perempuan
                        </option>

                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Program Latihan *</label>

                    <select name="program_id" class="form-select" required>

                        <?php foreach ($programs as $program): ?>

                            <option value="<?= (int) $program['id'] ?>"
                                <?= (int) $member['program_id'] === (int) $program['id'] ? 'selected' : '' ?>>

                                <?= htmlspecialchars($program['name'], ENT_QUOTES, 'UTF-8') ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Bergabung *</label>
                    <input type="date"
                           name="join_date"
                           class="form-control"
                           value="<?= htmlspecialchars($member['join_date'], ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status Keanggotaan</label>

                    <select name="status" class="form-select">

                        <option value="active"
                            <?= $member['status'] === 'active' ? 'selected' : '' ?>>
                            Aktif
                        </option>

                        <option value="inactive"
                            <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>
                            Tidak Aktif
                        </option>

                    </select>
                </div>

            </div>

            <hr class="my-4">

            <!-- INFORMASI ORANG TUA -->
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
                           value="<?= htmlspecialchars($member['parent_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nomor HP *</label>

                    <input type="text"
                           name="parent_phone"
                           class="form-control"
                           maxlength="25"
                           value="<?= htmlspecialchars($member['parent_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email</label>

                    <input type="email"
                           name="parent_email"
                           class="form-control"
                           maxlength="150"
                           value="<?= htmlspecialchars($member['parent_email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Email orang tua/wali (opsional)">
                </div>

                <div class="col-12">
                    <label class="form-label">Alamat</label>

                    <textarea name="parent_address"
                              class="form-control"
                              rows="3"
                              placeholder="Alamat orang tua/wali"><?= htmlspecialchars($member['parent_address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex gap-2">

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan
                </button>

                <a href="<?= APP_URL ?>/members.php"
                   class="btn btn-light border">
                    Batal
                </a>

            </div>

        </form>

    </div>
</div>
