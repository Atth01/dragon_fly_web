<?php

declare(strict_types=1);

class CoachAssignment
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Mengambil seluruh penugasan pelatih
    public function getAll(): array
    {
        $sql = "
            SELECT
                ca.id,
                ca.training_session_id,
                ca.coach_id,
                ca.assignment_notes,
                c.name AS coach_name,
                c.phone AS coach_phone,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status AS session_status,
                s.location,
                p.name AS program_name
            FROM coach_assignments ca
            INNER JOIN coaches c
                ON c.id = ca.coach_id
            INNER JOIN training_sessions ts
                ON ts.id = ca.training_session_id
            INNER JOIN schedules s
                ON s.id = ts.schedule_id
            INNER JOIN programs p
                ON p.id = s.program_id
            ORDER BY
                ts.session_date DESC,
                ts.start_time ASC,
                c.name ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil satu penugasan berdasarkan ID
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM coach_assignments
            WHERE id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Mengambil penugasan berdasarkan sesi
    public function getBySession(int $sessionId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ca.*,
                c.name AS coach_name,
                c.phone AS coach_phone
            FROM coach_assignments ca
            INNER JOIN coaches c
                ON c.id = ca.coach_id
            WHERE ca.training_session_id = :session_id
            ORDER BY c.name ASC
        ");

        $stmt->execute([
            'session_id' => $sessionId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil seluruh pelatih aktif
    public function getActiveCoaches(): array
    {
        $stmt = $this->db->query("
            SELECT
                id,
                name,
                phone,
                specialization
            FROM coaches
            WHERE status = 'active'
            ORDER BY name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil sesi latihan yang belum memiliki pelatih
    public function getAvailableSessions(): array
    {
        $sql = "
            SELECT
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                s.location,
                p.name AS program_name
            FROM training_sessions ts
            INNER JOIN schedules s
                ON s.id = ts.schedule_id
            INNER JOIN programs p
                ON p.id = s.program_id
            LEFT JOIN coach_assignments ca
                ON ca.training_session_id = ts.id
            WHERE ts.status = 'planned'
            AND ca.id IS NULL
            ORDER BY ts.session_date ASC, ts.start_time ASC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Memeriksa apakah sesi sudah memiliki pelatih
    public function exists(int $sessionId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM coach_assignments
            WHERE training_session_id = :session_id
        ");

        $stmt->execute([
            'session_id' => $sessionId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Menambahkan penugasan pelatih
    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO coach_assignments (
                training_session_id,
                coach_id,
                assignment_notes
            ) VALUES (
                :training_session_id,
                :coach_id,
                :assignment_notes
            )
        ");

        return $stmt->execute([
            'training_session_id' => $data['training_session_id'],
            'coach_id' => $data['coach_id'],
            'assignment_notes' => $data['assignment_notes'] ?: null
        ]);
    }

    // Menghapus penugasan pelatih
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM coach_assignments
            WHERE id = :id
        ");

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
