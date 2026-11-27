<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/GalleryAlbum.php';
require_once APP_ROOT . '/app/Models/Gallery.php';

class GalleryController
{
    private PDO $db;
    private GalleryAlbum $albumModel;
    private Gallery $galleryModel;

    private const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB
    private const MAX_PHOTOS = 30;

    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->albumModel = new GalleryAlbum($db);
        $this->galleryModel = new Gallery($db);
    }

    // =====================================
    // DAFTAR ALBUM
    // =====================================
    public function index(): array
    {
        return $this->albumModel->getAll();
    }

    // =====================================
    // DETAIL ALBUM
    // =====================================
    public function show(int $id): ?array
    {
        $album = $this->albumModel->findById($id);

        if (!$album) {
            return null;
        }

        $album['media'] = $this->galleryModel->getByAlbum($id);

        return $album;
    }

    // =====================================
    // SIMPAN ALBUM + UPLOAD FILE
    // =====================================
    public function store(array $data, array $files = []): array
    {
        $validation = $this->validateAlbum($data);

        if (!$validation['success']) {
            return $validation;
        }

        if (empty($data['created_by'])) {
            return [
                'success' => false,
                'message' => 'Pengguna pembuat album tidak valid.'
            ];
        }

        $uploadedFiles = [];

        try {

            // ---------------------------------
            // VALIDASI JUMLAH FOTO
            // ---------------------------------
            $photoFiles = $this->normalizeFiles(
                $files['photos'] ?? null
            );

            if (count($photoFiles) > self::MAX_PHOTOS) {
                return [
                    'success' => false,
                    'message' => 'Maksimal upload ' . self::MAX_PHOTOS . ' foto dalam satu album.'
                ];
            }

            // ---------------------------------
            // UPLOAD COVER
            // ---------------------------------
            $coverPath = null;

            if (
                isset($files['cover_image']) &&
                $files['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $coverPath = $this->uploadImage(
                    $files['cover_image'],
                    'covers'
                );

                if (!$coverPath) {
                    return [
                        'success' => false,
                        'message' => 'Cover album gagal diupload. Pastikan format JPG, PNG, atau WEBP dan ukuran maksimal 5 MB.'
                    ];
                }

                $uploadedFiles[] = $coverPath;
            }

            // ---------------------------------
            // UPLOAD FOTO ALBUM
            // ---------------------------------
            $uploadedPhotos = [];

            foreach ($photoFiles as $photo) {

                // File kosong dilewati
                if ($photo['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $photoPath = $this->uploadImage(
                    $photo,
                    'photos'
                );

                if (!$photoPath) {

                    $this->cleanupUploadedFiles($uploadedFiles);

                    return [
                        'success' => false,
                        'message' => 'Salah satu foto gagal diupload. Format harus JPG, PNG, atau WEBP dengan ukuran maksimal 5 MB per foto.'
                    ];
                }

                $uploadedPhotos[] = $photoPath;
                $uploadedFiles[] = $photoPath;
            }

            // ---------------------------------
            // TRANSAKSI DATABASE
            // ---------------------------------
            $this->db->beginTransaction();

            $albumResult = $this->albumModel->create([
                'title' => trim($data['title']),
                'description' => trim($data['description'] ?? ''),
                'event_date' => $data['event_date'] ?? '',
                'cover_image' => $coverPath,
                'is_published' => (int) ($data['is_published'] ?? 0),
                'created_by' => (int) $data['created_by'],
            ]);

            if (!$albumResult) {
                throw new RuntimeException('Album gagal disimpan.');
            }

            // Ambil ID album yang baru dibuat
            $albumId = (int) $this->db->lastInsertId();

            if ($albumId <= 0) {
                throw new RuntimeException('ID album tidak berhasil diperoleh.');
            }

            // ---------------------------------
            // SIMPAN DATA FOTO KE DATABASE
            // ---------------------------------
            foreach ($uploadedPhotos as $photoPath) {

                $photoResult = $this->galleryModel->create([
                    'album_id' => $albumId,
                    'title' => trim($data['title']),
                    'media_type' => 'image',
                    'media_url' => $photoPath,
                    'thumbnail_url' => $photoPath,
                    'description' => '',
                    'event_date' => $data['event_date'] ?? '',
                    'is_published' => (int) ($data['is_published'] ?? 0),
                    'created_by' => (int) $data['created_by'],
                ]);

                if (!$photoResult) {
                    throw new RuntimeException('Data foto gagal disimpan.');
                }
            }

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Album dan foto berhasil dibuat.'
            ];

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->cleanupUploadedFiles($uploadedFiles);

            error_log('GALLERY STORE ERROR: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Album gagal dibuat. Silakan periksa file yang diupload dan coba kembali.'
            ];
        }
    }

    // =====================================
    // UPDATE ALBUM + TAMBAH FOTO
    // =====================================
    public function update(int $id, array $data, array $files = []): array
    {
        $album = $this->albumModel->findById($id);

        if (!$album) {
            return [
                'success' => false,
                'message' => 'Album tidak ditemukan.'
            ];
        }

        $validation = $this->validateAlbum($data);

        if (!$validation['success']) {
            return $validation;
        }

        $oldCoverPath = $album['cover_image'] ?? null;
        $newCoverPath = null;

        $uploadedFiles = [];
        $uploadedPhotos = [];

        try {

            // =====================================
            // VALIDASI FOTO BARU
            // =====================================
            $photoFiles = $this->normalizeFiles(
                $files['photos'] ?? null
            );

            $existingPhotos = $this->galleryModel->getByAlbum($id);

            $totalExistingPhotos = count($existingPhotos);

            $validNewPhotoCount = 0;

            foreach ($photoFiles as $photo) {
                if ($photo['error'] !== UPLOAD_ERR_NO_FILE) {
                    $validNewPhotoCount++;
                }
            }

            if (
                $totalExistingPhotos + $validNewPhotoCount
                > self::MAX_PHOTOS
            ) {
                return [
                    'success' => false,
                    'message' => 'Jumlah foto dalam album maksimal '
                        . self::MAX_PHOTOS
                        . ' foto. Foto saat ini: '
                        . $totalExistingPhotos
                        . '.'
                ];
            }


            // =====================================
            // UPLOAD COVER BARU
            // =====================================
            if (
                isset($files['cover_image']) &&
                $files['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $newCoverPath = $this->uploadImage(
                    $files['cover_image'],
                    'covers'
                );

                if (!$newCoverPath) {
                    return [
                        'success' => false,
                        'message' => 'Cover gagal diupload. Format JPG, PNG, atau WEBP, maksimal 5 MB.'
                    ];
                }

                $uploadedFiles[] = $newCoverPath;
            }


            // =====================================
            // UPLOAD FOTO BARU
            // =====================================
            foreach ($photoFiles as $photo) {

                if ($photo['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $photoPath = $this->uploadImage(
                    $photo,
                    'photos'
                );

                if (!$photoPath) {

                    $this->cleanupUploadedFiles($uploadedFiles);

                    return [
                        'success' => false,
                        'message' => 'Salah satu foto gagal diupload. Format JPG, PNG, atau WEBP dengan maksimal 5 MB per foto.'
                    ];
                }

                $uploadedPhotos[] = $photoPath;
                $uploadedFiles[] = $photoPath;
            }


            // =====================================
            // TRANSAKSI
            // =====================================
            $this->db->beginTransaction();


            // =====================================
            // UPDATE DATA ALBUM
            // =====================================
            $coverPath = $newCoverPath ?? $oldCoverPath;

            $albumResult = $this->albumModel->update($id, [
                'title' => trim($data['title']),
                'description' => trim($data['description'] ?? ''),
                'event_date' => $data['event_date'] ?? '',
                'cover_image' => $coverPath,
                'is_published' => (int) (
                    isset($data['is_published'])
                    ? $data['is_published']
                    : 0
                )
            ]);

            if (!$albumResult) {
                throw new RuntimeException(
                    'Informasi album gagal diperbarui.'
                );
            }

            // =====================================
            // SINKRONISASI STATUS PUBLIKASI FOTO
            // =====================================
            $isPublished = (int) (
                isset($data['is_published'])
                ? $data['is_published']
                : 0
            );

            $photoPublishResult = $this->galleryModel
                ->updatePublishStatusByAlbum(
                    $id,
                    $isPublished
                );

            if (!$photoPublishResult) {
                throw new RuntimeException(
                    'Status publikasi foto gagal disinkronkan.'
                );
            }

            // =====================================
            // SIMPAN FOTO BARU
            // =====================================
            foreach ($uploadedPhotos as $photoPath) {

                $photoResult = $this->galleryModel->create([
                    'album_id' => $id,
                    'title' => trim($data['title']),
                    'media_type' => 'image',
                    'media_url' => $photoPath,
                    'thumbnail_url' => $photoPath,
                    'description' => '',
                    'event_date' => $data['event_date'] ?? '',
                    'is_published' => (int) (
                        isset($data['is_published'])
                        ? $data['is_published']
                        : 0
                    ),
                    'created_by' => (int) ($album['created_by'] ?? 0)
                ]);

                if (!$photoResult) {
                    throw new RuntimeException(
                        'Data foto baru gagal disimpan.'
                    );
                }
            }


            // =====================================
            // COMMIT
            // =====================================
            $this->db->commit();


            // =====================================
            // HAPUS COVER LAMA JIKA DIGANTI
            // =====================================
            if (
                $newCoverPath &&
                $oldCoverPath &&
                $newCoverPath !== $oldCoverPath
            ) {
                $this->cleanupUploadedFiles([$oldCoverPath]);
            }


            return [
                'success' => true,
                'message' => count($uploadedPhotos) > 0
                    ? 'Album berhasil diperbarui dan '
                        . count($uploadedPhotos)
                        . ' foto baru berhasil ditambahkan.'
                    : 'Album berhasil diperbarui.'
            ];


        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->cleanupUploadedFiles($uploadedFiles);

            error_log(
                'GALLERY ALBUM UPDATE ERROR: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Album gagal diperbarui. Silakan coba kembali.'
            ];
        }
    }

    // =====================================
    // STATUS PUBLIKASI
    // =====================================
    public function changePublishStatus(int $id, int $status): array
    {
        if (!in_array($status, [0, 1], true)) {
            return [
                'success' => false,
                'message' => 'Status publikasi tidak valid.'
            ];
        }

        $album = $this->albumModel->findById($id);

        if (!$album) {
            return [
                'success' => false,
                'message' => 'Album tidak ditemukan.'
            ];
        }

        try {
            $this->db->beginTransaction();

            $result = $this->albumModel->updatePublishStatus(
                $id,
                $status
            );

            if (!$result) {
                throw new RuntimeException('Status album gagal diperbarui.');
            }

            $photoResult = $this->galleryModel->updatePublishStatusByAlbum(
                $id,
                $status
            );

            if (!$photoResult) {
                throw new RuntimeException('Status foto gagal disinkronkan.');
            }

            $this->db->commit();

            return [
                'success' => true,
                'message' => $status === 1
                    ? 'Album dan foto berhasil dipublikasikan.'
                    : 'Album dan foto berhasil disimpan sebagai draft.'
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('GALLERY PUBLISH ERROR: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Status publikasi album gagal diperbarui.'
            ];
        }
    }


    // =====================================
    // HAPUS ALBUM (SOFT DELETE)
    // =====================================
    public function delete(int $id): array
    {
        $album = $this->albumModel->findById($id);

        if (!$album) {
            return [
                'success' => false,
                'message' => 'Album tidak ditemukan.'
            ];
        }

        try {

            $result = $this->albumModel->softDelete($id);

            return [
                'success' => $result,
                'message' => $result
                    ? 'Album berhasil dihapus.'
                    : 'Album gagal dihapus.'
            ];

        } catch (PDOException $e) {

            error_log('GALLERY DELETE ERROR: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Album gagal dihapus.'
            ];
        }
    }

    // =====================================
    // VALIDASI ALBUM
    // =====================================
    private function validateAlbum(array $data): array
    {
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $eventDate = $data['event_date'] ?? '';

        if ($title === '') {
            return [
                'success' => false,
                'message' => 'Judul album wajib diisi.'
            ];
        }

        if (mb_strlen($title) > 150) {
            return [
                'success' => false,
                'message' => 'Judul album maksimal 150 karakter.'
            ];
        }

        if (mb_strlen($description) > 10000) {
            return [
                'success' => false,
                'message' => 'Deskripsi album terlalu panjang.'
            ];
        }

        if (
            $eventDate !== '' &&
            !$this->isValidDate($eventDate)
        ) {
            return [
                'success' => false,
                'message' => 'Tanggal kegiatan tidak valid.'
            ];
        }

        return [
            'success' => true
        ];
    }

    // =====================================
    // VALIDASI TANGGAL
    // =====================================
    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }

    // =====================================
    // NORMALISASI MULTIPLE UPLOAD
    // =====================================
    private function normalizeFiles(?array $files): array
    {
        if (!$files || !isset($files['name'])) {
            return [];
        }

        if (!is_array($files['name'])) {
            return [$files];
        }

        $normalized = [];

        foreach ($files['name'] as $index => $name) {

            $normalized[] = [
                'name' => $name,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
        }

        return $normalized;
    }

    // =====================================
    // UPLOAD IMAGE
    // =====================================
    private function uploadImage(array $file, string $folder): ?string
    {
        if (
            !isset($file['error']) ||
            $file['error'] !== UPLOAD_ERR_OK
        ) {
            return null;
        }

        if (
            !isset($file['tmp_name']) ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            return null;
        }

        if (
            !isset($file['size']) ||
            $file['size'] <= 0 ||
            $file['size'] > self::MAX_FILE_SIZE
        ) {
            return null;
        }

        // Deteksi MIME berdasarkan isi file
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($file['tmp_name']);

        if (!isset(self::ALLOWED_MIME[$mime])) {
            return null;
        }

        $extension = self::ALLOWED_MIME[$mime];

        $uploadDirectory = APP_ROOT
            . '/public/uploads/gallery/'
            . $folder;

        if (!is_dir($uploadDirectory)) {

            if (!mkdir($uploadDirectory, 0755, true)) {
                return null;
            }
        }

        if (!is_writable($uploadDirectory)) {
            return null;
        }

        // Nama file unik
        $filename = bin2hex(random_bytes(16))
            . '.'
            . $extension;

        $destination = $uploadDirectory
            . DIRECTORY_SEPARATOR
            . $filename;

        if (!move_uploaded_file(
            $file['tmp_name'],
            $destination
        )) {
            return null;
        }

        // Simpan path relatif untuk URL
        return 'uploads/gallery/'
            . $folder
            . '/'
            . $filename;
    }

    // =====================================
    // CLEANUP FILE
    // =====================================
    private function cleanupUploadedFiles(array $files): void
    {
        foreach ($files as $relativePath) {

            $fullPath = APP_ROOT
                . '/public/'
                . $relativePath;

            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    // =====================================
    // HAPUS FOTO DARI ALBUM
    // =====================================
    public function deletePhoto(int $albumId, int $photoId): array
    {
        $album = $this->albumModel->findById($albumId);

        if (!$album) {
            return [
                'success' => false,
                'message' => 'Album tidak ditemukan.'
            ];
        }

        $photo = $this->galleryModel->findById($photoId);

        if (!$photo || (int) ($photo['album_id'] ?? 0) !== $albumId) {
            return [
                'success' => false,
                'message' => 'Foto tidak ditemukan dalam album ini.'
            ];
        }

        $photoPath = $photo['media_url'] ?? null;

        try {

            $this->db->beginTransaction();

            $result = $this->galleryModel->deleteByAlbumAndId(
                $photoId,
                $albumId
            );

            if (!$result) {
                throw new RuntimeException('Foto gagal dihapus dari database.');
            }

            $this->db->commit();

            // File fisik dihapus setelah DB berhasil
            if ($photoPath) {
                $this->cleanupUploadedFiles([$photoPath]);
            }

            return [
                'success' => true,
                'message' => 'Foto berhasil dihapus.'
            ];

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'GALLERY PHOTO DELETE ERROR: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Foto gagal dihapus.'
            ];
        }
    }
}