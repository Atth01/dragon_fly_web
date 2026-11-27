<?php

declare(strict_types=1);

class Gallery
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh media dalam album.
     */
    public function getByAlbum(int $albumId): array
    {
        $sql = "
            SELECT *
            FROM gallery
            WHERE album_id = :album_id
            ORDER BY created_at DESC, id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'album_id' => $albumId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil media berdasarkan ID.
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT *
            FROM gallery
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $id,
        ]);

        $media = $stmt->fetch(PDO::FETCH_ASSOC);

        return $media ?: null;
    }

    /**
     * Mengambil media yang dipublikasikan
     * dari album yang juga sudah dipublikasikan.
     */
    public function getPublishedByAlbum(int $albumId): array
    {
        $sql = "
            SELECT g.*
            FROM gallery g
            INNER JOIN gallery_albums a
                ON g.album_id = a.id
            WHERE g.album_id = :album_id
            AND g.is_published = 1
            AND a.is_published = 1
            AND a.deleted_at IS NULL
            ORDER BY g.created_at DESC, g.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'album_id' => $albumId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil seluruh media yang dipublikasikan
     * untuk kebutuhan Company Profile.
     */
    public function getPublished(): array
    {
        $sql = "
            SELECT
                g.*,
                a.title AS album_title
            FROM gallery g
            INNER JOIN gallery_albums a
                ON g.album_id = a.id
            WHERE g.is_published = 1
            AND a.is_published = 1
            AND a.deleted_at IS NULL
            ORDER BY
                a.event_date DESC,
                g.created_at DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menambahkan media baru ke album.
     */
    public function create(array $data): bool
    {
        if (!in_array($data['media_type'], ['image', 'video'], true)) {
            return false;
        }

        $sql = "
            INSERT INTO gallery (
                album_id,
                title,
                media_type,
                media_url,
                thumbnail_url,
                description,
                event_date,
                is_published,
                created_by
            ) VALUES (
                :album_id,
                :title,
                :media_type,
                :media_url,
                :thumbnail_url,
                :description,
                :event_date,
                :is_published,
                :created_by
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'album_id' => $data['album_id'],
            'title' => $data['title'],
            'media_type' => $data['media_type'],
            'media_url' => $data['media_url'],
            'thumbnail_url' => $data['thumbnail_url'] ?? null,
            'description' => $data['description'] ?: null,
            'event_date' => $data['event_date'] ?: null,
            'is_published' => $data['is_published'] ?? 0,
            'created_by' => $data['created_by'],
        ]);
    }

    /**
     * Memperbarui informasi media.
     */
    public function update(int $id, array $data): bool
    {
        if (!in_array($data['media_type'], ['image', 'video'], true)) {
            return false;
        }

        $sql = "
            UPDATE gallery
            SET
                album_id = :album_id,
                title = :title,
                media_type = :media_type,
                media_url = :media_url,
                thumbnail_url = :thumbnail_url,
                description = :description,
                event_date = :event_date,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'album_id' => $data['album_id'],
            'title' => $data['title'],
            'media_type' => $data['media_type'],
            'media_url' => $data['media_url'],
            'thumbnail_url' => $data['thumbnail_url'] ?? null,
            'description' => $data['description'] ?: null,
            'event_date' => $data['event_date'] ?: null,
        ]);
    }

    /**
     * Mengubah status publikasi media.
     */
    public function updatePublishStatus(
        int $id,
        int $isPublished
    ): bool {
        if (!in_array($isPublished, [0, 1], true)) {
            return false;
        }

        $sql = "
            UPDATE gallery
            SET
                is_published = :is_published,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'is_published' => $isPublished,
        ]);
    }

    /**
     * Menghapus media dari database.
     */
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM gallery
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
        ]);
    }

    /**
     * Menghapus media berdasarkan ID dan album.
     * Memastikan media memang milik album tersebut.
     */
    public function deleteByAlbumAndId(int $mediaId, int $albumId): bool
    {
        $sql = "
            DELETE FROM gallery
            WHERE id = :id
            AND album_id = :album_id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $mediaId,
            'album_id' => $albumId
        ]);
    }

    /**
     * Sinkronisasi status publikasi seluruh foto dalam album.
     */
    public function updatePublishStatusByAlbum(
        int $albumId,
        int $isPublished
    ): bool {
        if (!in_array($isPublished, [0, 1], true)) {
            return false;
        }

        $sql = "
            UPDATE gallery
            SET
                is_published = :is_published,
                updated_at = CURRENT_TIMESTAMP
            WHERE album_id = :album_id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'album_id' => $albumId,
            'is_published' => $isPublished
        ]);
    }
}