<?php

declare(strict_types=1);

class TrainingSession
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Mengambil seluruh sesi latihan
    public function getAll(): array
    {
        $sql = "
            SELECT
                ts.*,
                s.day_of_week,
                s.location,
                p.name AS program_name
            FROM training_sessions ts
            INNER JOIN schedules s ON s.id = ts.schedule_id
            INNER JOIN programs p ON p.id = s.program_id
            ORDER BY ts.session_date DESC, ts.start_time ASC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil sesi berdasarkan ID
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                ts.*,
                s.day_of_week,
                s.location,
                p.name AS program_name
            FROM training_sessions ts
            INNER JOIN schedules s ON s.id = ts.schedule_id
            INNER JOIN programs p ON p.id = s.program_id
            WHERE ts.id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Membuat sesi latihan
    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO training_sessions (
                schedule_id,
                session_date,
                start_time,
                end_time,
                status,
                notes
            ) VALUES (
                :schedule_id,
                :session_date,
                :start_time,
                :end_time,
                :status,
                :notes
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'schedule_id' => $data['schedule_id'],
            'session_date' => $data['session_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => $data['status'],
            'notes' => $data['notes'] ?: null
        ]);
    }

    // Memperbarui sesi latihan
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE training_sessions SET
                schedule_id = :schedule_id,
                session_date = :session_date,
                start_time = :start_time,
                end_time = :end_time,
                status = :status,
                notes = :notes
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'schedule_id' => $data['schedule_id'],
            'session_date' => $data['session_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => $data['status'],
            'notes' => $data['notes'] ?: null
        ]);
    }

    // Mengambil jadwal rutin yang aktif
    public function getActiveSchedules(): array
    {
        $sql = "
            SELECT
                s.id,
                s.day_of_week,
                s.start_time,
                s.end_time,
                s.location,
                p.name AS program_name
            FROM schedules s
            INNER JOIN programs p ON p.id = s.program_id
            WHERE s.status = 'active'
              AND p.status = 'active'
            ORDER BY s.day_of_week, s.start_time
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil anggota yang terdaftar pada sesi latihan
    public function getMembersBySession(int $sessionId): array
    {
        $sql = "
            SELECT
                m.id AS member_id,
                m.member_code,
                m.name AS member_name,
                m.gender,
                m.birth_date,
                ms.id AS placement_id,
                ms.start_date,
                ms.end_date
            FROM training_sessions ts
            INNER JOIN member_schedules ms
                ON ms.schedule_id = ts.schedule_id
            INNER JOIN members m
                ON m.id = ms.member_id
            WHERE ts.id = :session_id
              AND ms.status = 'active'
              AND m.status = 'active'
              AND ms.start_date <= ts.session_date
              AND (
                    ms.end_date IS NULL
                    OR ms.end_date >= ts.session_date
              )
            ORDER BY m.name ASC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'session_id' => $sessionId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
