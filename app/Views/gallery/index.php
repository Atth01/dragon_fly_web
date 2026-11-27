<?php

declare(strict_types=1);

$albums = $albums ?? [];

function galleryEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function galleryDate(?string $date): string
{
    if (empty($date)) {
        return 'Tanggal belum ditentukan';
    }

    try {
        return date('d M Y', strtotime($date));
    } catch (Throwable $e) {
        return $date;
    }
}

$message = $_GET['message'] ?? '';
$detail = $_GET['detail'] ?? '';

?>

<div class="container-fluid py-4">

    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h3 class="fw-bold mb-1">Manajemen Galeri</h3>

            <p class="text-muted mb-0">
                Kelola album foto kegiatan DragonFly Swimming Club.
            </p>
        </div>

        <a href="<?= APP_URL ?>/gallery.php?action=create"
           class="btn btn-primary">

            <i class="bi bi-plus-lg me-1"></i>
            Tambah Album

        </a>

    </div>


    <!-- ALERT -->
    <?php if ($message !== ''): ?>

        <?php
        $alertConfig = [
            'created' => ['success', 'Album berhasil dibuat.'],
            'updated' => ['success', 'Album berhasil diperbarui.'],
            'deleted' => ['success', 'Album berhasil dihapus.'],
            'status_updated' => ['success', 'Status publikasi berhasil diperbarui.'],
            'error' => ['danger', $detail ?: 'Terjadi kesalahan.'],
            'delete_error' => ['danger', $detail ?: 'Album gagal dihapus.'],
        ];

        $alert = $alertConfig[$message] ?? null;
        ?>

        <?php if ($alert): ?>

            <div class="alert alert-<?= galleryEscape($alert[0]) ?> alert-dismissible fade show"
                 role="alert">

                <?= galleryEscape($alert[1]) ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- SUMMARY -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <div class="text-muted small mb-1">
                                Total Album
                            </div>

                            <h3 class="fw-bold mb-0">
                                <?= count($albums) ?>
                            </h3>
                        </div>

                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                            <i class="bi bi-collection fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <div class="text-muted small mb-1">
                                Album Dipublikasikan
                            </div>

                            <h3 class="fw-bold mb-0">

                                <?php
                                $publishedCount = 0;

                                foreach ($albums as $album) {
                                    if ((int) ($album['is_published'] ?? 0) === 1) {
                                        $publishedCount++;
                                    }
                                }

                                echo $publishedCount;
                                ?>

                            </h3>
                        </div>

                        <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                            <i class="bi bi-globe fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <div class="text-muted small mb-1">
                                Album Draft
                            </div>

                            <h3 class="fw-bold mb-0">

                                <?php
                                $draftCount = 0;

                                foreach ($albums as $album) {
                                    if ((int) ($album['is_published'] ?? 0) === 0) {
                                        $draftCount++;
                                    }
                                }

                                echo $draftCount;
                                ?>

                            </h3>
                        </div>

                        <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-3">
                            <i class="bi bi-file-earmark fs-4"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- SEARCH -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <div class="row g-3 align-items-center">

                <div class="col-md-8">

                    <div class="input-group">

                        <span class="input-group-text bg-white">
                            <i class="bi bi-search"></i>
                        </span>

                        <input type="text"
                               id="searchAlbum"
                               class="form-control"
                               placeholder="Cari album berdasarkan judul...">

                    </div>

                </div>

                <div class="col-md-4">

                    <select id="filterStatus"
                            class="form-select">

                        <option value="">Semua Status</option>
                        <option value="published">Dipublikasikan</option>
                        <option value="draft">Draft</option>

                    </select>

                </div>

            </div>

        </div>

    </div>


    <!-- ALBUM LIST -->
    <div class="row g-4" id="albumContainer">

        <?php if (empty($albums)): ?>

            <div class="col-12">

                <div class="card border-0 shadow-sm">

                    <div class="card-body text-center py-5">

                        <i class="bi bi-images display-4 text-muted"></i>

                        <h5 class="fw-bold mt-3">
                            Belum Ada Album
                        </h5>

                        <p class="text-muted mb-3">
                            Album kegiatan belum tersedia.
                        </p>

                        <a href="<?= APP_URL ?>/gallery.php?action=create"
                           class="btn btn-primary">

                            Tambah Album Pertama

                        </a>

                    </div>

                </div>

            </div>

        <?php else: ?>

            <?php foreach ($albums as $album): ?>

                <?php
                $albumId = (int) ($album['id'] ?? 0);
                $title = $album['title'] ?? '';
                $description = $album['description'] ?? '';
                $cover = $album['cover_image'] ?? '';
                $mediaCount = (int) ($album['media_count'] ?? 0);
                $isPublished = (int) ($album['is_published'] ?? 0);

                $statusText = $isPublished === 1
                    ? 'Dipublikasikan'
                    : 'Draft';

                $statusClass = $isPublished === 1
                    ? 'success'
                    : 'secondary';
                ?>

                <div class="col-xl-4 col-lg-6 album-card"
                     data-title="<?= galleryEscape(strtolower($title)) ?>"
                     data-status="<?= $isPublished === 1 ? 'published' : 'draft' ?>">

                    <div class="card border-0 shadow-sm h-100 overflow-hidden">

                        <!-- COVER -->
                        <div class="position-relative">

                            <?php if (!empty($cover)): ?>

                                <img src="<?= galleryEscape($cover) ?>"
                                     class="w-100"
                                     style="height:220px;object-fit:cover;"
                                     alt="<?= galleryEscape($title) ?>">

                            <?php else: ?>

                                <div class="bg-light d-flex align-items-center justify-content-center"
                                     style="height:220px;">

                                    <div class="text-center text-muted">

                                        <i class="bi bi-images display-4"></i>

                                        <div class="mt-2">
                                            Belum ada cover
                                        </div>

                                    </div>

                                </div>

                            <?php endif; ?>


                            <!-- STATUS -->
                            <span class="badge bg-<?= $statusClass ?> position-absolute top-0 end-0 m-3">

                                <?= galleryEscape($statusText) ?>

                            </span>

                        </div>


                        <!-- CONTENT -->
                        <div class="card-body">

                            <div class="d-flex justify-content-between align-items-start gap-2">

                                <h5 class="fw-bold mb-2 album-title">

                                    <?= galleryEscape($title) ?>

                                </h5>

                            </div>


                            <div class="text-muted small mb-2">

                                <i class="bi bi-calendar3 me-1"></i>

                                <?= galleryEscape(galleryDate($album['event_date'] ?? null)) ?>

                            </div>


                            <div class="text-muted small mb-3">

                                <i class="bi bi-images me-1"></i>

                                <?= $mediaCount ?> foto

                            </div>


                            <p class="text-muted small mb-0"
                               style="min-height:40px;">

                                <?= galleryEscape(
                                    mb_strimwidth(
                                        strip_tags((string) $description),
                                        0,
                                        100,
                                        '...'
                                    )
                                ) ?>

                            </p>

                        </div>


                        <!-- ACTIONS -->
                        <div class="card-footer bg-white border-0 pt-0 pb-3">

                            <div class="d-flex flex-wrap gap-2">

                                <a href="<?= APP_URL ?>/gallery.php?action=detail&id=<?= $albumId ?>"
                                   class="btn btn-sm btn-outline-primary flex-grow-1">

                                    <i class="bi bi-eye me-1"></i>
                                    Detail

                                </a>


                                <a href="<?= APP_URL ?>/gallery.php?action=edit&id=<?= $albumId ?>"
                                   class="btn btn-sm btn-outline-secondary">

                                    <i class="bi bi-pencil"></i>

                                </a>


                                <!-- PUBLISH / DRAFT -->
                                <form action="<?= APP_URL ?>/gallery.php?action=publish&id=<?= $albumId ?>"
                                      method="POST"
                                      class="d-inline">

                                    <input type="hidden"
                                           name="status"
                                           value="<?= $isPublished === 1 ? 0 : 1 ?>">

                                    <button type="submit"
                                            class="btn btn-sm btn-outline-<?= $isPublished === 1 ? 'warning' : 'success' ?>"
                                            title="<?= $isPublished === 1 ? 'Jadikan Draft' : 'Publikasikan' ?>">

                                        <i class="bi bi-<?= $isPublished === 1 ? 'eye-slash' : 'globe' ?>"></i>

                                    </button>

                                </form>


                                <!-- DELETE -->
                                <form action="<?= APP_URL ?>/gallery.php?action=delete&id=<?= $albumId ?>"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus album ini?')">

                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Hapus Album">

                                        <i class="bi bi-trash"></i>

                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>


    <!-- EMPTY SEARCH -->
    <div id="emptySearch"
         class="text-center py-5 d-none">

        <i class="bi bi-search display-5 text-muted"></i>

        <h5 class="mt-3 fw-bold">
            Album Tidak Ditemukan
        </h5>

        <p class="text-muted">
            Coba gunakan kata pencarian lain.
        </p>

    </div>

</div>


<!-- SEARCH SCRIPT -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('searchAlbum');
    const filterStatus = document.getElementById('filterStatus');
    const albumCards = document.querySelectorAll('.album-card');
    const emptySearch = document.getElementById('emptySearch');

    function filterAlbums() {

        const keyword = searchInput.value.toLowerCase().trim();
        const status = filterStatus.value;

        let visibleCount = 0;

        albumCards.forEach(function (card) {

            const title = card.dataset.title || '';
            const cardStatus = card.dataset.status || '';

            const matchesSearch = title.includes(keyword);

            const matchesStatus =
                status === '' || cardStatus === status;

            if (matchesSearch && matchesStatus) {

                card.classList.remove('d-none');
                visibleCount++;

            } else {

                card.classList.add('d-none');

            }

        });

        if (visibleCount === 0 && albumCards.length > 0) {
            emptySearch.classList.remove('d-none');
        } else {
            emptySearch.classList.add('d-none');
        }

    }

    searchInput.addEventListener('input', filterAlbums);
    filterStatus.addEventListener('change', filterAlbums);

});

</script>