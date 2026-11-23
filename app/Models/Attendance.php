<?php

declare(strict_types=1);

class Attendance
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh sesi latihan yang memiliki penugasan pelatih.
     * Digunakan oleh Admin dan Management.
     */
    public function getAllSessions(): array
    {
        $sql = "
            SELECT
                ts.id AS session_id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status AS session_status,
                s.location,
                p.name AS program_name,
                c.name AS coach_name,
                COUNT(DISTINCT a.id) AS total_attendance
            FROM training_sessions ts
            INNER JOIN schedules s
                ON s.id = ts.schedule_id
            INNER JOIN programs p
                ON p.id = s.program_id
            INNER JOIN coach_assignments ca
                ON ca.training_session_id = ts.id
            INNER JOIN coaches c
                ON c.id = ca.coach_id
            LEFT JOIN attendance a
                ON a.training_session_id = ts.id
            WHERE ts.status != 'cancelled'
            GROUP BY
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name,
                c.name
            ORDER BY ts.session_date DESC, ts.start_time ASC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil sesi latihan berdasarkan pelatih yang sedang login.
     */
    public function getSessionsByCoach(int $userId): array
    {
        $sql = "
            SELECT
                ts.id AS session_id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status AS session_status,
                s.location,
                p.name AS program_name,
                COUNT(DISTINCT a.id) AS total_attendance
            FROM coaches c
            INNER JOIN coach_assignments ca
                ON ca.coach_id = c.id
            INNER JOIN training_sessions ts
                ON ts.id = ca.training_session_id
            INNER JOIN schedules s
                ON s.id = ts.schedule_id
            INNER JOIN programs p
                ON p.id = s.program_id
            LEFT JOIN attendance a
                ON a.training_session_id = ts.id
            WHERE c.user_id = :user_id
              AND ts.status != 'cancelled'
            GROUP BY
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name
            ORDER BY ts.session_date DESC, ts.start_time ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil detail sesi latihan untuk halaman absensi.
     */
    public function getSessionDetail(int $sessionId): ?array
    {
        $sql = "
            SELECT
                ts.id AS session_id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status AS session_status,
                s.location,
                p.name AS program_name,
                c.id AS coach_id,
                c.name AS coach_name
            FROM training_sessions ts
            INNER JOIN schedules s
                ON s.id = ts.schedule_id
            INNER JOIN programs p
                ON p.id = s.program_id
            LEFT JOIN coach_assignments ca
                ON ca.training_session_id = ts.id
            LEFT JOIN coaches c
                ON c.id = ca.coach_id
            WHERE ts.id = :session_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'session_id' => $sessionId
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Mengambil data absensi anggota berdasarkan sesi.
     */
    public function getBySession(int $sessionId): array
    {
        $sql = "
            SELECT
                a.id,
                a.training_session_id,
                a.member_id,
                a.status,
                a.recorded_by,
                a.recorded_at,
                a.notes
            FROM attendance a
            WHERE a.training_session_id = :session_id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'session_id' => $sessionId
        ]);

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $attendance = [];

        foreach ($results as $row) {
            $attendance[(int) $row['member_id']] = $row;
        }

        return $attendance;
    }

    /**
     * Menyimpan atau memperbarui absensi beberapa anggota.
     */
    public function saveMany(
        int $sessionId,
        int $userId,
        array $attendanceData
    ): bool {
        $sql = "
            INSERT INTO attendance (
                training_session_id,
                member_id,
                status,
                recorded_by,
                recorded_at,
                notes
            ) VALUES (
                :session_id,
                :member_id,
                :status,
                :recorded_by,
                CURRENT_TIMESTAMP,
                :notes
            )
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                recorded_by = VALUES(recorded_by),
                recorded_at = CURRENT_TIMESTAMP,
                notes = VALUES(notes)
        ";

        $stmt = $this->db->prepare($sql);

        try {
            $this->db->beginTransaction();

            foreach ($attendanceData as $memberId => $data) {
                $stmt->execute([
                    'session_id' => $sessionId,
                    'member_id' => (int) $memberId,
                    'status' => $data['status'],
                    'recorded_by' => $userId,
                    'notes' => !empty($data['notes'])
                        ? trim($data['notes'])
                        : null
                ]);
            }

            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
