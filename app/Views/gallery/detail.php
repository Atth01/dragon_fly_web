<?php

declare(strict_types=1);


// =====================================
// HELPER ESCAPE
// =====================================
if (!function_exists('galleryDetailEscape')) {
    function galleryDetailEscape($value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


// =====================================
// HELPER FORMAT TANGGAL INDONESIA
// =====================================
if (!function_exists('galleryDetailDate')) {
    function galleryDetailDate(?string $date): string
    {
        if (!$date) {
            return '-';
        }

        try {
            $dateObject = new DateTime($date);

            $months = [
                1  => 'Januari',
                2  => 'Februari',
                3  => 'Maret',
                4  => 'April',
                5  => 'Mei',
                6  => 'Juni',
                7  => 'Juli',
                8  => 'Agustus',
                9  => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];

            $day = $dateObject->format('d');
            $month = (int) $dateObject->format('n');
            $year = $dateObject->format('Y');

            return $day . ' ' . $months[$month] . ' ' . $year;

        } catch (Throwable $e) {

            return $date;
        }
    }
}


// =====================================
// DATA ALBUM
// =====================================
$album = is_array($album ?? null) ? $album : [];

$albumId = (int) ($album['id'] ?? 0);

$albumTitle = $album['title'] ?? 'Album Tanpa Judul';

$albumDescription = $album['description'] ?? '';

$albumDate = $album['event_date'] ?? null;

$albumCover = $album['cover_image'] ?? null;

$isPublished = (int) ($album['is_published'] ?? 0) === 1;

$albumMedia = is_array($album['media'] ?? null)
    ? $album['media']
    : [];

$totalPhotos = count($albumMedia);


// =====================================
// URL COVER
// =====================================
$coverUrl = null;

if (!empty($albumCover)) {

    $coverUrl = APP_URL
        . '/'
        . ltrim((string) $albumCover, '/');

}


// =====================================
// STATUS ALBUM
// =====================================
$statusLabel = $isPublished
    ? 'Published'
    : 'Draft';

$statusClass = $isPublished
    ? 'bg-success'
    : 'bg-secondary';

?>

<div class="container-fluid py-4">


    <!-- =====================================
         HEADER
    ====================================== -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">


        <!-- LEFT HEADER -->
        <div class="d-flex align-items-center gap-3">

            <a href="<?= APP_URL ?>/gallery.php"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-1"></i>
                Kembali

            </a>


            <div>

                <h3 class="fw-bold mb-1">
                    Detail Album
                </h3>

                <p class="text-muted mb-0">
                    Detail informasi dan dokumentasi album kegiatan.
                </p>

            </div>

        </div>


        <!-- ACTION BUTTON -->
        <div class="d-flex gap-2 flex-wrap">


            <!-- EDIT -->
            <a href="<?= APP_URL ?>/gallery.php?action=edit&id=<?= $albumId ?>"
               class="btn btn-outline-primary">

                <i class="bi bi-pencil-square me-1"></i>
                Edit Album

            </a>


            <!-- PUBLISH / DRAFT -->
            <form action="<?= APP_URL ?>/gallery.php?action=publish&id=<?= $albumId ?>"
                  method="POST">

                <input type="hidden"
                       name="status"
                       value="<?= $isPublished ? 0 : 1 ?>">


                <button type="submit"
                        class="btn <?= $isPublished ? 'btn-outline-warning' : 'btn-success' ?>">

                    <i class="bi <?= $isPublished ? 'bi-eye-slash' : 'bi-eye' ?> me-1"></i>

                    <?= $isPublished
                        ? 'Jadikan Draft'
                        : 'Publikasikan' ?>

                </button>

            </form>


        </div>

    </div>


    <!-- =====================================
         INFORMASI ALBUM
    ====================================== -->
    <div class="row g-4 mb-4">


        <!-- COVER -->
        <div class="col-lg-5">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-3">


                    <?php if ($coverUrl): ?>

                        <img src="<?= galleryDetailEscape($coverUrl) ?>"
                             alt="<?= galleryDetailEscape($albumTitle) ?>"
                             class="img-fluid w-100 rounded"
                             style="height:350px; object-fit:cover;">

                    <?php else: ?>


                        <div class="bg-light rounded d-flex flex-column align-items-center justify-content-center text-muted"
                             style="height:350px;">

                            <i class="bi bi-image display-1"></i>

                            <span class="mt-2">
                                Belum ada cover album
                            </span>

                        </div>


                    <?php endif; ?>


                </div>

            </div>

        </div>


        <!-- DATA ALBUM -->
        <div class="col-lg-7">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-4">


                    <!-- TITLE AND STATUS -->
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">

                        <div>

                            <h4 class="fw-bold mb-2">
                                <?= galleryDetailEscape($albumTitle) ?>
                            </h4>


                            <span class="badge <?= $statusClass ?>">

                                <?= $statusLabel ?>

                            </span>

                        </div>

                    </div>


                    <!-- DATE -->
                    <div class="d-flex align-items-center gap-2 mb-3">

                        <div class="bg-light rounded p-3">

                            <i class="bi bi-calendar-event fs-4 text-primary"></i>

                        </div>


                        <div>

                            <small class="text-muted d-block">
                                Tanggal Kegiatan
                            </small>


                            <strong>
                                <?= galleryDetailDate($albumDate) ?>
                            </strong>

                        </div>

                    </div>


                    <!-- PHOTO COUNT -->
                    <div class="d-flex align-items-center gap-2 mb-3">

                        <div class="bg-light rounded p-3">

                            <i class="bi bi-images fs-4 text-primary"></i>

                        </div>


                        <div>

                            <small class="text-muted d-block">
                                Dokumentasi
                            </small>


                            <strong>
                                <?= $totalPhotos ?> foto
                            </strong>

                        </div>

                    </div>


                    <hr>


                    <!-- DESCRIPTION -->
                    <div>


                        <h6 class="fw-bold mb-2">
                            Deskripsi Kegiatan
                        </h6>


                        <?php if (trim((string) $albumDescription) !== ''): ?>


                            <p class="text-muted mb-0"
                               style="white-space:pre-line;">

                                <?= galleryDetailEscape($albumDescription) ?>

                            </p>


                        <?php else: ?>


                            <p class="text-muted fst-italic mb-0">

                                Belum ada deskripsi kegiatan.

                            </p>


                        <?php endif; ?>


                    </div>


                </div>

            </div>

        </div>


    </div>


    <!-- =====================================
         GALERI FOTO
    ====================================== -->
    <div class="card border-0 shadow-sm">


        <!-- HEADER GALERI -->
        <div class="card-header bg-white border-0 p-4">


            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">


                <div>


                    <h5 class="fw-bold mb-1">

                        <i class="bi bi-images me-2 text-primary"></i>

                        Galeri Foto

                    </h5>


                    <p class="text-muted mb-0">

                        Dokumentasi foto dalam album ini.

                    </p>


                </div>


                <span class="badge bg-primary fs-6">

                    <?= $totalPhotos ?> Foto

                </span>


            </div>


        </div>


        <!-- BODY GALERI -->
        <div class="card-body p-4">


            <?php if (!empty($albumMedia)): ?>


                <div class="row g-3">


                    <?php foreach ($albumMedia as $index => $media): ?>


                        <?php

                        $photoNumber = $index + 1;

                        $rawMediaUrl = $media['media_url'] ?? '';

                        $mediaUrl = APP_URL
                            . '/'
                            . ltrim((string) $rawMediaUrl, '/');

                        ?>


                        <div class="col-6 col-md-4 col-lg-3 col-xl-2">


                            <div class="gallery-detail-photo position-relative">


                                <!-- PHOTO BUTTON -->
                                <button type="button"
                                        class="btn p-0 border-0 w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#photoModal"
                                        data-photo="<?= galleryDetailEscape($mediaUrl) ?>"
                                        data-photo-number="<?= $photoNumber ?>">


                                    <img src="<?= galleryDetailEscape($mediaUrl) ?>"
                                         alt="Foto <?= $photoNumber ?>"
                                         class="img-fluid rounded w-100"
                                         style="height:180px; object-fit:cover;">


                                </button>


                                <!-- PHOTO NUMBER -->
                                <div class="position-absolute top-0 start-0 m-2">


                                    <span class="badge bg-dark bg-opacity-75">

                                        <?= $photoNumber ?>

                                    </span>


                                </div>


                            </div>


                        </div>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>


                <!-- EMPTY STATE -->
                <div class="text-center py-5">


                    <i class="bi bi-images display-3 text-muted"></i>


                    <h5 class="fw-bold mt-3">

                        Belum Ada Foto

                    </h5>


                    <p class="text-muted mb-0">

                        Album ini belum memiliki dokumentasi foto.

                    </p>


                </div>


            <?php endif; ?>


        </div>


    </div>


</div>


<!-- =====================================
     MODAL PREVIEW FOTO
====================================== -->
<div class="modal fade"
     id="photoModal"
     tabindex="-1"
     aria-hidden="true">


    <div class="modal-dialog modal-dialog-centered modal-xl">


        <div class="modal-content bg-dark border-0">


            <!-- MODAL HEADER -->
            <div class="modal-header border-0">


                <h5 class="modal-title text-white"
                    id="photoModalTitle">

                    Preview Foto

                </h5>


                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">

                </button>


            </div>


            <!-- MODAL BODY -->
            <div class="modal-body text-center">


                <img id="modalPhoto"
                     src=""
                     alt="Preview Foto"
                     class="img-fluid rounded"
                     style="max-height:80vh;">


            </div>


        </div>


    </div>


</div>


<!-- =====================================
     STYLE
====================================== -->
<style>


.gallery-detail-photo {

    transition: transform .2s ease;

}


.gallery-detail-photo:hover {

    transform: translateY(-3px);

}


.gallery-detail-photo img {

    transition: opacity .2s ease;

}


.gallery-detail-photo:hover img {

    opacity: .9;

}


.gallery-detail-photo button {

    overflow: hidden;

}


</style>


<!-- =====================================
     JAVASCRIPT MODAL
====================================== -->
<script>


document.addEventListener('DOMContentLoaded', function () {


    const photoModal = document.getElementById('photoModal');

    const modalPhoto = document.getElementById('modalPhoto');

    const modalTitle = document.getElementById('photoModalTitle');


    if (!photoModal || !modalPhoto || !modalTitle) {

        return;

    }


    // =====================================
    // OPEN MODAL
    // =====================================
    photoModal.addEventListener('show.bs.modal', function (event) {


        const button = event.relatedTarget;


        if (!button) {

            return;

        }


        const photoUrl = button.getAttribute('data-photo');

        const photoNumber = button.getAttribute('data-photo-number');


        modalPhoto.src = photoUrl || '';

        modalTitle.textContent = photoNumber
            ? 'Preview Foto #' + photoNumber
            : 'Preview Foto';


    });


    // =====================================
    // CLOSE MODAL
    // =====================================
    photoModal.addEventListener('hidden.bs.modal', function () {


        modalPhoto.src = '';

        modalTitle.textContent = 'Preview Foto';


    });


});


</script>