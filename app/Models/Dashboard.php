<?php

declare(strict_types=1);

class Dashboard
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil satu nilai COUNT dari query.
     */
    private function count(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Statistik untuk Admin.
     */
    public function getAdminStats(): array
    {
        return [
            'total_members' => $this->count("
                SELECT COUNT(*) FROM members
            "),
            'active_members' => $this->count("
                SELECT COUNT(*) FROM members
                WHERE status = 'active'
            "),
            'total_coaches' => $this->count("
                SELECT COUNT(*) FROM coaches
            "),
            'active_coaches' => $this->count("
                SELECT COUNT(*) FROM coaches
                WHERE status = 'active'
            "),
            'active_programs' => $this->count("
                SELECT COUNT(*) FROM programs
                WHERE status = 'active'
            "),
            'today_sessions' => $this->count("
                SELECT COUNT(*) FROM training_sessions
                WHERE session_date = CURDATE()
            "),
            'upcoming_sessions' => $this->count("
                SELECT COUNT(*) FROM training_sessions
                WHERE session_date >= CURDATE()
                  AND status = 'planned'
            "),
            'pending_registrations' => $this->count("
                SELECT COUNT(*) FROM registrations
                WHERE status = 'pending'
            "),
        ];
    }

    /**
     * Statistik untuk Management.
     */
    public function getManagementStats(): array
    {
        return [
            'active_members' => $this->count("
                SELECT COUNT(*) FROM members
                WHERE status = 'active'
            "),
            'active_coaches' => $this->count("
                SELECT COUNT(*) FROM coaches
                WHERE status = 'active'
            "),
            'active_programs' => $this->count("
                SELECT COUNT(*) FROM programs
                WHERE status = 'active'
            "),
            'today_sessions' => $this->count("
                SELECT COUNT(*) FROM training_sessions
                WHERE session_date = CURDATE()
            "),
            'unassigned_sessions' => $this->count("
                SELECT COUNT(*)
                FROM training_sessions ts
                LEFT JOIN coach_assignments ca
                    ON ca.training_session_id = ts.id
                WHERE ts.session_date >= CURDATE()
                  AND ts.status = 'planned'
                  AND ca.id IS NULL
            "),
        ];
    }

    /**
     * Jadwal latihan hari ini untuk Admin dan Management.
     */
    public function getTodaySessions(): array
    {
        $sql = "
            SELECT
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name AS program_name,
                c.name AS coach_name,
                COUNT(DISTINCT a.id) AS attendance_count
            FROM training_sessions ts
            INNER JOIN schedules s ON s.id = ts.schedule_id
            LEFT JOIN programs p ON p.id = s.program_id
            LEFT JOIN coach_assignments ca
                ON ca.training_session_id = ts.id
            LEFT JOIN coaches c ON c.id = ca.coach_id
            LEFT JOIN attendance a
                ON a.training_session_id = ts.id
            WHERE ts.session_date = CURDATE()
            GROUP BY
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name,
                c.name
            ORDER BY ts.start_time ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil ID coach berdasarkan akun login.
     */
    public function getCoachId(int $userId): ?int
    {
        $stmt = $this->db->prepare("
            SELECT id
            FROM coaches
            WHERE user_id = :user_id
            LIMIT 1
        ");

        $stmt->execute(['user_id' => $userId]);

        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /**
     * Statistik khusus Coach.
     */
    public function getCoachStats(int $coachId): array
    {
        return [
            'today_sessions' => $this->count("
                SELECT COUNT(*)
                FROM coach_assignments ca
                INNER JOIN training_sessions ts
                    ON ts.id = ca.training_session_id
                WHERE ca.coach_id = :coach_id
                  AND ts.session_date = CURDATE()
                  AND ts.status <> 'cancelled'
            ", ['coach_id' => $coachId]),

            'upcoming_sessions' => $this->count("
                SELECT COUNT(*)
                FROM coach_assignments ca
                INNER JOIN training_sessions ts
                    ON ts.id = ca.training_session_id
                WHERE ca.coach_id = :coach_id
                  AND ts.session_date >= CURDATE()
                  AND ts.status = 'planned'
            ", ['coach_id' => $coachId]),

            'total_attendance' => $this->count("
                SELECT COUNT(*)
                FROM attendance a
                INNER JOIN coach_assignments ca
                    ON ca.training_session_id = a.training_session_id
                WHERE ca.coach_id = :coach_id
                  AND a.status = 'present'
            ", ['coach_id' => $coachId]),
        ];
    }

    /**
     * Jadwal hari ini milik Coach.
     */
    public function getTodaySessionsForCoach(int $coachId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name AS program_name,
                COUNT(DISTINCT a.id) AS attendance_count
            FROM coach_assignments ca
            INNER JOIN training_sessions ts
                ON ts.id = ca.training_session_id
            INNER JOIN schedules s ON s.id = ts.schedule_id
            LEFT JOIN programs p ON p.id = s.program_id
            LEFT JOIN attendance a
                ON a.training_session_id = ts.id
            WHERE ca.coach_id = :coach_id
              AND ts.session_date = CURDATE()
            GROUP BY
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name
            ORDER BY ts.start_time ASC
        ");

        $stmt->execute(['coach_id' => $coachId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
