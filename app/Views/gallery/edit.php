<?php

declare(strict_types=1);

if (!function_exists('galleryEditEscape')) {
    function galleryEditEscape($value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$album = is_array($album ?? null) ? $album : [];

$albumId = (int) ($album['id'] ?? 0);
$albumTitle = $album['title'] ?? '';
$albumDescription = $album['description'] ?? '';
$albumDate = $album['event_date'] ?? '';
$albumCover = $album['cover_image'] ?? null;
$isPublished = (int) ($album['is_published'] ?? 0) === 1;

$media = is_array($album['media'] ?? null)
    ? $album['media']
    : [];

$photoCount = count($media);

$coverUrl = $albumCover
    ? APP_URL . '/' . ltrim($albumCover, '/')
    : null;

?>

<div class="container-fluid py-4">

    <!-- HEADER -->
    <div class="d-flex align-items-center gap-3 mb-4">

        <a href="<?= APP_URL ?>/gallery.php?action=detail&id=<?= $albumId ?>"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left"></i>

        </a>

        <div>

            <h3 class="fw-bold mb-1">
                Edit Album Galeri
            </h3>

            <p class="text-muted mb-0">
                Perbarui informasi dan dokumentasi album.
            </p>

        </div>

    </div>


    <!-- FORM UTAMA -->
    <form id="albumEditForm"
          action="<?= APP_URL ?>/gallery.php?action=update&id=<?= $albumId ?>"
          method="POST"
          enctype="multipart/form-data">

        <div class="row g-4">


            <!-- KOLOM UTAMA -->
            <div class="col-lg-8">


                <!-- INFORMASI ALBUM -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            Informasi Album
                        </h5>


                        <!-- JUDUL -->
                        <div class="mb-3">

                            <label for="title"
                                   class="form-label fw-semibold">

                                Judul Album
                                <span class="text-danger">*</span>

                            </label>

                            <input type="text"
                                   name="title"
                                   id="title"
                                   class="form-control"
                                   value="<?= galleryEditEscape($albumTitle) ?>"
                                   maxlength="150"
                                   required>

                        </div>


                        <!-- TANGGAL -->
                        <div class="mb-3">

                            <label for="event_date"
                                   class="form-label fw-semibold">

                                Tanggal Kegiatan

                            </label>

                            <input type="date"
                                   name="event_date"
                                   id="event_date"
                                   class="form-control"
                                   value="<?= galleryEditEscape($albumDate) ?>">

                        </div>


                        <!-- DESKRIPSI -->
                        <div class="mb-0">

                            <label for="description"
                                   class="form-label fw-semibold">

                                Deskripsi Album

                            </label>

                            <textarea name="description"
                                      id="description"
                                      class="form-control"
                                      rows="5"
                                      maxlength="10000"
                                      placeholder="Ceritakan mengenai kegiatan ini..."><?= galleryEditEscape($albumDescription) ?></textarea>

                        </div>


                    </div>

                </div>


                <!-- COVER -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            Cover Album
                        </h5>


                        <?php if ($coverUrl): ?>

                            <div class="mb-3">

                                <img src="<?= galleryEditEscape($coverUrl) ?>"
                                     class="img-fluid rounded shadow-sm"
                                     style="max-height:250px; object-fit:cover;"
                                     alt="Cover album saat ini">

                            </div>

                        <?php else: ?>

                            <div class="alert alert-light border">
                                Album belum memiliki cover.
                            </div>

                        <?php endif; ?>


                        <label for="cover_image"
                               class="form-label fw-semibold">

                            Ganti Cover Album

                        </label>


                        <input type="file"
                               name="cover_image"
                               id="cover_image"
                               class="form-control"
                               accept="image/jpeg,image/png,image/webp">


                        <small class="text-muted">
                            Kosongkan jika tidak ingin mengganti cover.
                            JPG, PNG, atau WEBP. Maksimal 5 MB.
                        </small>


                        <!-- PREVIEW COVER -->
                        <div id="coverPreviewContainer"
                             class="mt-3 d-none">


                            <div class="fw-semibold mb-2">
                                Preview Cover Baru
                            </div>


                            <img id="coverPreview"
                                 src=""
                                 class="img-fluid rounded shadow-sm"
                                 style="max-height:250px;"
                                 alt="Preview cover baru">


                            <button type="button"
                                    id="removeCoverPreview"
                                    class="btn btn-sm btn-outline-danger mt-2">

                                <i class="bi bi-x-circle me-1"></i>
                                Batalkan Cover Baru

                            </button>


                        </div>


                    </div>

                </div>


                <!-- FOTO LAMA -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">


                        <div class="d-flex justify-content-between align-items-center mb-3">


                            <div>

                                <h5 class="fw-bold mb-1">
                                    Foto Kegiatan
                                </h5>

                                <p class="text-muted mb-0">
                                    Foto yang sudah tersimpan dalam album.
                                </p>

                            </div>


                            <span class="badge bg-primary fs-6">

                                <?= $photoCount ?> Foto

                            </span>


                        </div>


                        <?php if (!empty($media)): ?>


                            <div class="row g-3">


                                <?php foreach ($media as $photo): ?>


                                    <?php

                                    $photoId = (int) ($photo['id'] ?? 0);

                                    $photoUrl = APP_URL
                                        . '/'
                                        . ltrim(
                                            (string) ($photo['media_url'] ?? ''),
                                            '/'
                                        );

                                    ?>


                                    <div class="col-6 col-md-4 col-xl-3">


                                        <div class="photo-management-card">


                                            <img src="<?= galleryEditEscape($photoUrl) ?>"
                                                 alt="Foto kegiatan"
                                                 class="img-fluid rounded w-100"
                                                 style="height:160px; object-fit:cover;">


                                            <div class="d-flex justify-content-between align-items-center mt-2">


                                                <small class="text-muted">
                                                    Foto #<?= $photoId ?>
                                                </small>


                                                <button type="submit"
                                                        form="deletePhotoForm<?= $photoId ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Yakin ingin menghapus foto ini?')">

                                                    <i class="bi bi-trash"></i>

                                                </button>


                                            </div>


                                        </div>


                                    </div>


                                <?php endforeach; ?>


                            </div>


                        <?php else: ?>


                            <div class="text-center py-4">


                                <i class="bi bi-images display-4 text-muted"></i>


                                <p class="text-muted mt-2 mb-0">
                                    Belum ada foto kegiatan.
                                </p>


                            </div>


                        <?php endif; ?>


                    </div>

                </div>


                <!-- TAMBAH FOTO BARU -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">


                        <h5 class="fw-bold mb-3">
                            Tambahkan Foto Kegiatan
                        </h5>


                        <input type="file"
                               name="photos[]"
                               id="photos"
                               class="form-control"
                               accept="image/jpeg,image/png,image/webp"
                               multiple>


                        <small class="text-muted">
                            Kamu dapat memilih beberapa foto sekaligus.
                            Format JPG, PNG, atau WEBP.
                            Maksimal 5 MB per foto dan total maksimal 30 foto dalam satu album.
                        </small>


                        <!-- PREVIEW FOTO BARU -->
                        <div id="newPhotosPreview"
                             class="row g-3 mt-3">


                        </div>


                    </div>

                </div>


            </div>


            <!-- SIDEBAR -->
            <div class="col-lg-4">


                <!-- STATUS -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">


                        <h5 class="fw-bold mb-3">
                            Publikasi Album
                        </h5>


                        <input type="hidden"
                               name="is_published"
                               value="0">


                        <div class="form-check form-switch mb-3">


                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   name="is_published"
                                   id="is_published"
                                   value="1"
                                   <?= $isPublished ? 'checked' : '' ?>>


                            <label class="form-check-label fw-semibold"
                                   for="is_published">

                                Publikasikan Album

                            </label>


                        </div>


                        <p id="publicationStatus"
                           class="text-muted small mb-0">

                            <?= $isPublished
                                ? 'Album saat ini berstatus Published.'
                                : 'Album saat ini berstatus Draft.' ?>

                        </p>


                    </div>

                </div>


                <!-- RINGKASAN -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">


                        <h5 class="fw-bold mb-3">
                            Ringkasan
                        </h5>


                        <div class="d-flex justify-content-between mb-2">

                            <span class="text-muted">
                                Cover
                            </span>

                            <span id="coverSummary">

                                <?= $coverUrl ? 'Sudah tersedia' : 'Belum tersedia' ?>

                            </span>

                        </div>


                        <div class="d-flex justify-content-between mb-2">

                            <span class="text-muted">
                                Foto tersimpan
                            </span>

                            <span>
                                <?= $photoCount ?> foto
                            </span>

                        </div>


                        <div class="d-flex justify-content-between mb-2">

                            <span class="text-muted">
                                Foto baru dipilih
                            </span>

                            <span id="newPhotoCount">
                                0 foto
                            </span>

                        </div>


                        <div class="d-flex justify-content-between">

                            <span class="text-muted">
                                Status
                            </span>


                            <span id="statusBadge"
                                  class="badge <?= $isPublished ? 'bg-success' : 'bg-secondary' ?>">

                                <?= $isPublished ? 'Published' : 'Draft' ?>

                            </span>


                        </div>


                    </div>

                </div>


                <!-- ACTION -->
                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">


                        <button type="submit"
                                form="albumEditForm"
                                class="btn btn-primary w-100 mb-2">

                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan

                        </button>


                        <a href="<?= APP_URL ?>/gallery.php?action=detail&id=<?= $albumId ?>"
                           class="btn btn-outline-secondary w-100">

                            Batal

                        </a>


                    </div>

                </div>


            </div>


        </div>


    </form>


    <!-- FORM HAPUS FOTO -->
    <?php foreach ($media as $photo): ?>


        <?php $photoId = (int) ($photo['id'] ?? 0); ?>


        <form id="deletePhotoForm<?= $photoId ?>"
              action="<?= APP_URL ?>/gallery.php?action=delete-photo&id=<?= $albumId ?>"
              method="POST">


            <input type="hidden"
                   name="photo_id"
                   value="<?= $photoId ?>">


        </form>


    <?php endforeach; ?>


</div>


<script>

document.addEventListener('DOMContentLoaded', function () {


    // =====================================
    // COVER PREVIEW
    // =====================================
    const coverInput = document.getElementById('cover_image');

    const coverPreviewContainer = document.getElementById('coverPreviewContainer');

    const coverPreview = document.getElementById('coverPreview');

    const removeCoverButton = document.getElementById('removeCoverPreview');


    coverInput.addEventListener('change', function () {


        const file = this.files[0];


        if (!file) {

            coverPreviewContainer.classList.add('d-none');

            coverPreview.src = '';

            return;

        }


        const reader = new FileReader();


        reader.onload = function (event) {

            coverPreview.src = event.target.result;

            coverPreviewContainer.classList.remove('d-none');

        };


        reader.readAsDataURL(file);


    });


    removeCoverButton.addEventListener('click', function () {


        coverInput.value = '';

        coverPreview.src = '';

        coverPreviewContainer.classList.add('d-none');


    });


    // =====================================
    // FOTO BARU PREVIEW
    // =====================================
    const photosInput = document.getElementById('photos');

    const photosPreview = document.getElementById('newPhotosPreview');

    const newPhotoCount = document.getElementById('newPhotoCount');


    photosInput.addEventListener('change', function () {


        photosPreview.innerHTML = '';


        const files = Array.from(this.files);


        newPhotoCount.textContent = files.length + ' foto';


        files.forEach(function (file, index) {


            const reader = new FileReader();


            reader.onload = function (event) {


                const column = document.createElement('div');

                column.className = 'col-6 col-md-4 col-xl-3';


                const card = document.createElement('div');

                card.className = 'border rounded p-2';


                const image = document.createElement('img');

                image.src = event.target.result;

                image.className = 'img-fluid rounded w-100';

                image.style.height = '140px';

                image.style.objectFit = 'cover';


                const label = document.createElement('div');

                label.className = 'small text-muted mt-2';

                label.textContent = 'Foto baru #' + (index + 1);


                card.appendChild(image);

                card.appendChild(label);

                column.appendChild(card);

                photosPreview.appendChild(column);


            };


            reader.readAsDataURL(file);


        });


    });


    // =====================================
    // STATUS PUBLIKASI
    // =====================================
    const publishCheckbox = document.getElementById('is_published');

    const publicationStatus = document.getElementById('publicationStatus');

    const statusBadge = document.getElementById('statusBadge');


    publishCheckbox.addEventListener('change', function () {


        if (this.checked) {


            publicationStatus.textContent =
                'Album akan dipublikasikan.';


            statusBadge.textContent = 'Published';

            statusBadge.className = 'badge bg-success';


        } else {


            publicationStatus.textContent =
                'Album akan disimpan sebagai Draft.';


            statusBadge.textContent = 'Draft';

            statusBadge.className = 'badge bg-secondary';


        }


    });


});

</script>