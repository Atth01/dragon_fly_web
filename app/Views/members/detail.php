
<?php
$member = $member ?? [];

function displayValue($value): string
{
    return htmlspecialchars((string) ($value ?: '-'), ENT_QUOTES, 'UTF-8');
}
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Detail Anggota</h4>
            <p class="text-muted mb-0">Informasi lengkap anggota DragonFly Swimming Club.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="<?= APP_URL ?>/members.php"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>

            <a href="<?= APP_URL ?>/members.php?action=edit&id=<?= (int) $member['id'] ?>"
               class="btn btn-primary">
                <i class="bi bi-pencil"></i> Edit Anggota
            </a>
        </div>
    </div>


    <!-- QR Code Anggota -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-qr-code me-2"></i>
                        QR Code Anggota
                    </h5>
                    <small class="text-muted">
                        QR Code digunakan untuk pencatatan absensi latihan.
                    </small>
                </div>

                <?php if (($member['status'] ?? '') === 'active'): ?>
                    <span class="badge bg-success">QR Aktif</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Tidak Aktif</span>
                <?php endif; ?>
            </div>

            <?php if (
                ($member['status'] ?? '') === 'active'
                && !empty($member['qr_token'])
            ): ?>

                <div class="row align-items-center">
                    <div class="col-md-4 text-center mb-3 mb-md-0">
                        <img
                            src="<?= APP_URL ?>/member_qr.php?id=<?= (int) $member['id'] ?>"
                            alt="QR Code <?= displayValue($member['name']) ?>"
                            class="img-fluid"
                            style="width: 220px; max-width: 100%;"
                        >
                    </div>

                    <div class="col-md-8">
                        <div class="fw-semibold mb-2">
                            <?= displayValue($member['name']) ?>
                        </div>

                        <div class="text-muted small mb-3">
                            <?= displayValue($member['member_code']) ?>
                        </div>

                        <a
                            href="<?= APP_URL ?>/member_qr.php?id=<?= (int) $member['id'] ?>&download=1"
                            class="btn btn-primary btn-sm"
                        >
                            <i class="bi bi-download me-1"></i>
                            Download QR
                        </a>

                        <a
                            href="<?= APP_URL ?>/member_card.php?id=<?= (int) $member['id'] ?>"
                            target="_blank"
                            class="btn btn-success btn-sm"
                        >
                            <i class="bi bi-person-vcard me-1"></i>
                            Cetak Kartu Anggota
                        </a>

                        <?php if (($role ?? '') === 'admin'): ?>
                            <form
                                action="<?= APP_URL ?>/members.php?action=regenerate_qr&id=<?= (int) $member['id'] ?>"
                                method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Buat ulang QR Code? QR lama tidak akan berlaku lagi.');"
                            >
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-arrow-repeat me-1"></i>
                                    Generate Ulang
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>

                <div class="alert alert-warning mb-0">
                    QR Code belum tersedia. Pastikan anggota berstatus aktif
                    dan sudah memiliki token QR.
                </div>

            <?php endif; ?>

        </div>
    </div>


    <div class="row g-4">

        <!-- Informasi Anggota -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-person-circle me-2"></i>
                        Informasi Anggota
                    </h5>

                    <div class="mb-3">
                        <small class="text-muted">Kode Anggota</small>
                        <div class="fw-semibold"><?= displayValue($member['member_code'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Nama Lengkap</small>
                        <div class="fw-semibold"><?= displayValue($member['name'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Tanggal Lahir</small>
                        <div><?= displayValue($member['birth_date'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Jenis Kelamin</small>
                        <div><?= ($member['gender'] ?? '') === 'male' ? 'Laki-laki' : (($member['gender'] ?? '') === 'female' ? 'Perempuan' : '-') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Program Latihan</small>
                        <div><?= displayValue($member['program_name'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Tanggal Bergabung</small>
                        <div><?= displayValue($member['join_date'] ?? '') ?></div>
                    </div>

                    <div>
                        <small class="text-muted">Status Keanggotaan</small>
                        <div>
                            <?php if (($member['status'] ?? '') === 'active'): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Tidak Aktif</span>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Informasi Orang Tua -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-people me-2"></i>
                        Informasi Orang Tua / Wali
                    </h5>

                    <div class="mb-3">
                        <small class="text-muted">Nama Orang Tua / Wali</small>
                        <div class="fw-semibold"><?= displayValue($member['parent_name'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Nomor Telepon</small>
                        <div><?= displayValue($member['parent_phone'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Email</small>
                        <div><?= displayValue($member['parent_email'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Alamat</small>
                        <div><?= nl2br(displayValue($member['parent_address'] ?? '')) ?></div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>
