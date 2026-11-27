<?php

declare(strict_types=1);

?>

<div class="container-fluid py-4">

    <!-- HEADER -->
    <div class="d-flex align-items-center gap-3 mb-4">

        <a href="<?= APP_URL ?>/gallery.php"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left"></i>

        </a>

        <div>
            <h3 class="fw-bold mb-1">
                Tambah Album Galeri
            </h3>

            <p class="text-muted mb-0">
                Buat album baru untuk dokumentasi kegiatan DragonFly Swimming Club.
            </p>
        </div>

    </div>


    <!-- FORM -->
    <form action="<?= APP_URL ?>/gallery.php?action=store"
          method="POST"
          enctype="multipart/form-data">

        <div class="row g-4">


            <!-- FORM UTAMA -->
            <div class="col-lg-8">

                <div class="card border-0 shadow-sm">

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
                                   placeholder="Contoh: Latihan Bersama DragonFly Swimming Club"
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
                                   class="form-control">

                            <small class="text-muted">
                                Tanggal pelaksanaan kegiatan atau dokumentasi.
                            </small>

                        </div>


                        <!-- DESKRIPSI -->
                        <div class="mb-3">

                            <label for="description"
                                   class="form-label fw-semibold">

                                Deskripsi Album

                            </label>

                            <textarea name="description"
                                      id="description"
                                      class="form-control"
                                      rows="5"
                                      placeholder="Ceritakan mengenai kegiatan ini..."></textarea>

                        </div>


                        <!-- COVER -->
                        <div class="mb-4">

                            <label for="cover_image"
                                   class="form-label fw-semibold">

                                Cover Album

                            </label>

                            <input type="file"
                                   name="cover_image"
                                   id="cover_image"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp">

                            <small class="text-muted">
                                JPG, PNG, atau WEBP. Cover digunakan sebagai thumbnail album.
                            </small>


                            <!-- PREVIEW COVER -->
                            <div id="coverPreviewContainer"
                                 class="mt-3 d-none">

                                <div class="position-relative d-inline-block">

                                    <img id="coverPreview"
                                         src=""
                                         alt="Preview Cover"
                                         class="img-fluid rounded shadow-sm"
                                         style="max-height:250px;">

                                    <button type="button"
                                            id="removeCover"
                                            class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2">

                                        <i class="bi bi-x-lg"></i>

                                    </button>

                                </div>

                            </div>

                        </div>


                        <!-- FOTO ALBUM -->
                        <div class="mb-3">

                            <label for="photos"
                                   class="form-label fw-semibold">

                                Foto Kegiatan

                            </label>

                            <input type="file"
                                   name="photos[]"
                                   id="photos"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple>

                            <small class="text-muted">
                                Anda dapat memilih beberapa foto sekaligus.
                            </small>

                        </div>


                        <!-- PREVIEW FOTO -->
                        <div id="photoPreviewContainer"
                             class="row g-3 mt-2">

                        </div>


                    </div>

                </div>


                <!-- INFORMASI -->
                <div class="alert alert-info mt-4 mb-0">

                    <i class="bi bi-info-circle me-2"></i>

                    Album yang disimpan sebagai draft tidak akan ditampilkan
                    pada website publik DragonFly Swimming Club.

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


                        <div class="form-check form-switch mb-3">

                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   id="is_published"
                                   name="is_published"
                                   value="1">

                            <label class="form-check-label fw-semibold"
                                   for="is_published">

                                Publikasikan Album

                            </label>

                        </div>


                        <p class="text-muted small mb-0">

                            Jika diaktifkan, album akan ditampilkan
                            pada halaman website publik DragonFly.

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

                            <span id="coverStatus">
                                Belum dipilih
                            </span>

                        </div>


                        <div class="d-flex justify-content-between mb-2">

                            <span class="text-muted">
                                Foto
                            </span>

                            <span id="photoCount">
                                0 foto
                            </span>

                        </div>


                        <div class="d-flex justify-content-between">

                            <span class="text-muted">
                                Status
                            </span>

                            <span id="publishStatus"
                                  class="badge bg-secondary">

                                Draft

                            </span>

                        </div>

                    </div>

                </div>


                <!-- ACTION -->
                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <button type="submit"
                                class="btn btn-primary w-100 mb-2">

                            <i class="bi bi-save me-1"></i>

                            Simpan Album

                        </button>


                        <a href="<?= APP_URL ?>/gallery.php"
                           class="btn btn-outline-secondary w-100">

                            Batal

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </form>

</div>


<!-- SCRIPT PREVIEW -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const coverInput = document.getElementById('cover_image');
    const coverPreview = document.getElementById('coverPreview');
    const coverPreviewContainer = document.getElementById('coverPreviewContainer');
    const removeCover = document.getElementById('removeCover');
    const coverStatus = document.getElementById('coverStatus');

    const photosInput = document.getElementById('photos');
    const photoPreviewContainer = document.getElementById('photoPreviewContainer');
    const photoCount = document.getElementById('photoCount');

    const publishInput = document.getElementById('is_published');
    const publishStatus = document.getElementById('publishStatus');


    // =========================
    // PREVIEW COVER
    // =========================

    coverInput.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) {

            coverPreviewContainer.classList.add('d-none');
            coverStatus.textContent = 'Belum dipilih';

            return;

        }

        const reader = new FileReader();

        reader.onload = function (event) {

            coverPreview.src = event.target.result;

            coverPreviewContainer.classList.remove('d-none');

            coverStatus.textContent = 'Sudah dipilih';

        };

        reader.readAsDataURL(file);

    });


    // =========================
    // HAPUS COVER
    // =========================

    removeCover.addEventListener('click', function () {

        coverInput.value = '';

        coverPreview.src = '';

        coverPreviewContainer.classList.add('d-none');

        coverStatus.textContent = 'Belum dipilih';

    });


    // =========================
    // PREVIEW FOTO
    // =========================

    photosInput.addEventListener('change', function () {

        photoPreviewContainer.innerHTML = '';

        const files = Array.from(this.files);

        photoCount.textContent = files.length + ' foto';

        files.forEach(function (file) {

            const reader = new FileReader();

            reader.onload = function (event) {

                const col = document.createElement('div');

                col.className = 'col-6 col-md-4 col-xl-3';

                col.innerHTML = `
                    <div class="position-relative">
                        <img src="${event.target.result}"
                             class="img-fluid rounded shadow-sm w-100"
                             style="height:120px;object-fit:cover;">

                        <span class="badge bg-dark position-absolute bottom-0 start-0 m-2">
                            Foto
                        </span>
                    </div>
                `;

                photoPreviewContainer.appendChild(col);

            };

            reader.readAsDataURL(file);

        });

    });


    // =========================
    // STATUS PUBLIKASI
    // =========================

    publishInput.addEventListener('change', function () {

        if (this.checked) {

            publishStatus.textContent = 'Published';

            publishStatus.className = 'badge bg-success';

        } else {

            publishStatus.textContent = 'Draft';

            publishStatus.className = 'badge bg-secondary';

        }

    });

});

</script>