<?php

declare(strict_types=1);

class Schedule
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Mengambil seluruh jadwal
    public function getAll(): array
    {
        $sql = "
            SELECT
                s.*,
                p.name AS program_name
            FROM schedules s
            LEFT JOIN programs p ON p.id = s.program_id
            ORDER BY s.day_of_week ASC, s.start_time ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil jadwal berdasarkan ID
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                s.*,
                p.name AS program_name
            FROM schedules s
            LEFT JOIN programs p ON p.id = s.program_id
            WHERE s.id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Menambahkan jadwal
    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO schedules (
                program_id,
                day_of_week,
                start_time,
                end_time,
                location,
                status
            ) VALUES (
                :program_id,
                :day_of_week,
                :start_time,
                :end_time,
                :location,
                :status
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'program_id' => $data['program_id'],
            'day_of_week' => $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'location' => $data['location'] ?: null,
            'status' => $data['status'],
        ]);
    }

    // Memperbarui jadwal
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE schedules SET
                program_id = :program_id,
                day_of_week = :day_of_week,
                start_time = :start_time,
                end_time = :end_time,
                location = :location,
                status = :status
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'program_id' => $data['program_id'],
            'day_of_week' => $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'location' => $data['location'] ?: null,
            'status' => $data['status'],
        ]);
    }

    // Mengubah status jadwal
    public function updateStatus(int $id, string $status): bool
    {
        $sql = "
            UPDATE schedules
            SET status = :status
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    // Menghapus jadwal jika belum memiliki sesi latihan
    public function deleteIfUnused(int $id): bool
    {
        $check = $this->db->prepare("
            SELECT COUNT(*)
            FROM training_sessions
            WHERE schedule_id = :id
        ");

        $check->execute(['id' => $id]);

        if ((int) $check->fetchColumn() > 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            DELETE FROM schedules
            WHERE id = :id
        ");

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    // Mengambil program aktif untuk dropdown
    public function getActivePrograms(): array
    {
        $stmt = $this->db->query("
            SELECT id, name
            FROM programs
            WHERE status = 'active'
            ORDER BY name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
