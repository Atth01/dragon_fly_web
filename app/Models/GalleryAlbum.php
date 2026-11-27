<?php

declare(strict_types=1);

class GalleryAlbum
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh album yang belum dihapus.
     * Sekaligus menghitung jumlah media dalam album.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                a.*,
                COUNT(g.id) AS media_count
            FROM gallery_albums a
            LEFT JOIN gallery g ON a.id = g.album_id
            WHERE a.deleted_at IS NULL
            GROUP BY a.id
            ORDER BY a.event_date DESC, a.created_at DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil album berdasarkan ID.
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                a.*,
                COUNT(g.id) AS media_count
            FROM gallery_albums a
            LEFT JOIN gallery g ON a.id = g.album_id
            WHERE a.id = :id
            AND a.deleted_at IS NULL
            GROUP BY a.id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $album = $stmt->fetch(PDO::FETCH_ASSOC);

        return $album ?: null;
    }

    /**
     * Mengambil seluruh album yang sudah dipublikasikan.
     * Digunakan untuk Company Profile.
     */
    public function getPublished(): array
    {
        $sql = "
            SELECT
                a.*,
                COUNT(g.id) AS media_count
            FROM gallery_albums a
            LEFT JOIN gallery g ON a.id = g.album_id
            WHERE a.is_published = 1
            AND a.deleted_at IS NULL
            GROUP BY a.id
            ORDER BY a.event_date DESC, a.created_at DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Membuat album baru.
     */
    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO gallery_albums (
                title,
                description,
                event_date,
                cover_image,
                is_published,
                created_by
            ) VALUES (
                :title,
                :description,
                :event_date,
                :cover_image,
                :is_published,
                :created_by
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'] ?: null,
            'event_date' => $data['event_date'] ?: null,
            'cover_image' => $data['cover_image'] ?: null,
            'is_published' => $data['is_published'] ?? 0,
            'created_by' => $data['created_by'],
        ]);
    }

    /**
     * Memperbarui data album.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE gallery_albums
                SET title = :title,
                    description = :description,
                    event_date = :event_date,
                    cover_image = :cover_image,
                    is_published = :is_published,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
                AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':title'        => $data['title'],
            ':description'  => $data['description'] ?? null,
            ':event_date'   => $data['event_date'],
            ':cover_image'  => $data['cover_image'],
            ':is_published' => (int) ($data['is_published'] ?? 0),
            ':id'           => $id
        ]);
    }

    /**
     * Mengubah status publikasi album.
     */
    public function updatePublishStatus(
        int $id,
        int $isPublished
    ): bool {
        if (!in_array($isPublished, [0, 1], true)) {
            return false;
        }

        $sql = "
            UPDATE gallery_albums
            SET
                is_published = :is_published,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND deleted_at IS NULL
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'is_published' => $isPublished,
        ]);
    }

    /**
     * Soft delete album.
     */
    public function softDelete(int $id): bool
    {
        $sql = "
            UPDATE gallery_albums
            SET
                deleted_at = CURRENT_TIMESTAMP,
                is_published = 0,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND deleted_at IS NULL
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
        ]);
    }
}