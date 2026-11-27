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
    
   /**
     * Mengambil seluruh sesi latihan untuk Admin dan Management.
     * Menampilkan sesi dari semua coach, termasuk sesi yang
     * belum memiliki coach assignment.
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

                GROUP_CONCAT(
                    DISTINCT c.name
                    ORDER BY c.name
                    SEPARATOR ', '
                ) AS coach_name,

                COUNT(DISTINCT m.id) AS total_attendance

            FROM training_sessions ts

            INNER JOIN schedules s
                ON s.id = ts.schedule_id

            INNER JOIN programs p
                ON p.id = s.program_id

            LEFT JOIN coach_assignments ca
                ON ca.training_session_id = ts.id

            LEFT JOIN coaches c
                ON c.id = ca.coach_id

            LEFT JOIN member_schedules ms
                ON ms.schedule_id = ts.schedule_id
                AND ms.status = 'active'
                AND ms.start_date <= ts.session_date
                AND (
                    ms.end_date IS NULL
                    OR ms.end_date >= ts.session_date
                )

            LEFT JOIN members m
                ON m.id = ms.member_id
                AND m.status = 'active'

            WHERE ts.status != 'cancelled'

            GROUP BY
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.location,
                p.name

            ORDER BY
                ts.session_date DESC,
                ts.start_time ASC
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
                COUNT(DISTINCT m.id) AS total_attendance
            FROM coaches c
            INNER JOIN coach_assignments ca
                ON ca.coach_id = c.id
            INNER JOIN training_sessions ts
                ON ts.id = ca.training_session_id
            INNER JOIN schedules s
                ON s.id = ts.schedule_id
            INNER JOIN programs p
                ON p.id = s.program_id
            LEFT JOIN member_schedules ms
                ON ms.schedule_id = ts.schedule_id
                AND ms.status = 'active'
                AND ms.start_date <= ts.session_date
                AND (
                    ms.end_date IS NULL
                    OR ms.end_date >= ts.session_date
                )
            LEFT JOIN members m
                ON m.id = ms.member_id
                AND m.status = 'active'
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
     * Mengunci baris sesi selama transaksi dan memastikan sesi masih planned.
     */
    private function lockPlannedSession(int $sessionId): void
    {
        $stmt = $this->db->prepare("
            SELECT status
            FROM training_sessions
            WHERE id = :session_id
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            'session_id' => $sessionId
        ]);

        $status = $stmt->fetchColumn();

        if ($status === false) {
            throw new RuntimeException('Sesi latihan tidak ditemukan.');
        }

        if ($status !== 'planned') {
            throw new RuntimeException(
                'Absensi tidak dapat diubah karena sesi bukan berstatus terjadwal.'
            );
        }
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

        try {
            $this->db->beginTransaction();

            // Mengunci sesi agar tidak bisa diselesaikan bersamaan
            // dengan proses penyimpanan absensi.
            $this->lockPlannedSession($sessionId);

            $stmt = $this->db->prepare($sql);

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

    /**
     * Mencari anggota berdasarkan QR token.
     */
    public function getMemberByQrToken(string $token): ?array
    {
        $sql = "
            SELECT
                id AS member_id,
                name AS member_name,
                status
            FROM members
            WHERE qr_token = :token
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'token' => $token
        ]);

        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        return $member ?: null;
    }

    /**
     * Mencatat kehadiran dari hasil scan QR.
     *
     * Tidak menggunakan ON DUPLICATE KEY UPDATE,
     * agar status absensi yang sudah ada tidak tertimpa.
     *
     * Return:
     * - recorded
     * - already_recorded
     */
    public function recordQrAttendance(
    int $sessionId,
    int $memberId,
    int $userId
    ): string {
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
                'present',
                :recorded_by,
                CURRENT_TIMESTAMP,
                'Absensi melalui QR Code'
            )
        ";

        try {
            $this->db->beginTransaction();

            // QR hanya bisa mencatat kehadiran pada sesi planned.
            $this->lockPlannedSession($sessionId);

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'session_id' => $sessionId,
                'member_id' => $memberId,
                'recorded_by' => $userId
            ]);

            $this->db->commit();

            return 'recorded';

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $mysqlErrorCode = (int) ($e->errorInfo[1] ?? 0);

            if ($mysqlErrorCode === 1062) {
                return 'already_recorded';
            }

            throw $e;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
 * Menyelesaikan sesi jika seluruh anggota yang memenuhi syarat
 * sudah memiliki status absensi.
 */
    public function completeSession(
        int $sessionId,
        int $userId
    ): array {
        try {
            $this->db->beginTransaction();

            // Lock sesi. Proses absensi manual dan QR juga memakai lock ini.
            $stmt = $this->db->prepare("
                SELECT status, session_date, schedule_id
                FROM training_sessions
                WHERE id = :session_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                'session_id' => $sessionId
            ]);

            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                throw new RuntimeException('Sesi latihan tidak ditemukan.');
            }

            if ($session['status'] !== 'planned') {
                throw new RuntimeException(
                    'Sesi hanya dapat diselesaikan jika masih berstatus planned.'
                );
            }

            /*
            * Menghitung anggota yang memenuhi syarat dengan aturan
            * yang sama seperti TrainingSession::getMembersBySession().
            *
            * Absensi dianggap lengkap jika setiap anggota memiliki
            * satu record dengan status yang valid.
            */
            
            $sqlCheck = "
                SELECT
                    COUNT(DISTINCT m.id) AS total_members,
                    COUNT(DISTINCT CASE
                        WHEN a.id IS NULL
                            OR a.status NOT IN (
                                'present',
                                'absent',
                                'sick',
                                'permission'
                            )
                        THEN m.id
                    END) AS missing_attendance
                FROM member_schedules ms
                INNER JOIN members m
                    ON m.id = ms.member_id
                LEFT JOIN attendance a
                    ON a.member_id = m.id
                    AND a.training_session_id = :session_id
                WHERE ms.schedule_id = :schedule_id
                    AND ms.status = 'active'
                    AND m.status = 'active'
                    AND ms.start_date <= :session_date_start
                    AND (
                        ms.end_date IS NULL
                        OR ms.end_date >= :session_date_end
                    )
            ";


            $checkStmt = $this->db->prepare($sqlCheck);

            $checkStmt->execute([
                'session_id' => $sessionId,
                'schedule_id' => $session['schedule_id'],
                'session_date_start' => $session['session_date'],
                'session_date_end' => $session['session_date']
            ]);

            $summary = $checkStmt->fetch(PDO::FETCH_ASSOC);

            $totalMembers = (int) $summary['total_members'];
            $missingAttendance = (int) $summary['missing_attendance'];

            if ($totalMembers === 0) {
                throw new RuntimeException(
                    'Sesi tidak dapat diselesaikan karena belum ada anggota aktif yang terdaftar.'
                );
            }

            if ($missingAttendance > 0) {
                throw new RuntimeException(
                    "Masih ada {$missingAttendance} anggota yang belum memiliki status absensi."
                );
            }

            $updateStmt = $this->db->prepare("
                UPDATE training_sessions
                SET
                    status = 'completed',
                    completed_at = CURRENT_TIMESTAMP,
                    completed_by = :user_id
                WHERE id = :session_id
                AND status = 'planned'
            ");

            $updateStmt->execute([
                'user_id' => $userId,
                'session_id' => $sessionId
            ]);

            if ($updateStmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Status sesi gagal diperbarui. Silakan muat ulang halaman.'
                );
            }

            $this->db->commit();

            return [
                'total_members' => $totalMembers,
                'completed' => true
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

        /**
     * Mengambil daftar coach untuk filter rekap.
     */
    public function getCoachesForRecap(): array
    {
        $sql = "
            SELECT DISTINCT
                c.id,
                c.name
            FROM coaches c
            INNER JOIN coach_assignments ca
                ON ca.coach_id = c.id
            INNER JOIN training_sessions ts
                ON ts.id = ca.training_session_id
            WHERE ts.status = 'completed'
            ORDER BY c.name ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar jadwal/program untuk filter rekap.
     * Jika Coach dipilih, daftar akan dibatasi sesuai penugasan Coach.
     */
    public function getRecapSchedules(int $coachId = 0): array
    {
        $sql = "
            SELECT DISTINCT
                s.id AS schedule_id,
                p.name AS program_name,
                s.location
            FROM schedules s
            INNER JOIN programs p
                ON p.id = s.program_id
            INNER JOIN training_sessions ts
                ON ts.schedule_id = s.id
            WHERE ts.status = 'completed'
        ";

        $params = [];

        if ($coachId > 0) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM coach_assignments ca
                    WHERE ca.training_session_id = ts.id
                      AND ca.coach_id = :coach_id
                )
            ";

            $params['coach_id'] = $coachId;
        }

        $sql .= "
            ORDER BY p.name ASC, s.location ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Rekap kehadiran per anggota.
     *
     * Filter:
     * - Coach
     * - Schedule
     * - Tanggal mulai
     * - Tanggal akhir
     */
    public function getRecapMembers(
        int $coachId = 0,
        int $scheduleId = 0,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $memberId = 0
    ): array {
        $sql = "
            SELECT
                m.id AS member_id,
                m.name AS member_name,

                COUNT(DISTINCT ts.id) AS total_sessions,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'present'
                    THEN ts.id
                END) AS total_present,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'permission'
                    THEN ts.id
                END) AS total_permission,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'sick'
                    THEN ts.id
                END) AS total_sick,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'absent'
                    THEN ts.id
                END) AS total_absent,

                ROUND(
                    (
                        COUNT(DISTINCT CASE
                            WHEN a.status = 'present'
                            THEN ts.id
                        END) /
                        NULLIF(COUNT(DISTINCT ts.id), 0)
                    ) * 100,
                    2
                ) AS attendance_percentage

            FROM training_sessions ts

            INNER JOIN schedules s
                ON s.id = ts.schedule_id

            INNER JOIN member_schedules ms
                ON ms.schedule_id = ts.schedule_id
                AND ms.status = 'active'
                AND ms.start_date <= ts.session_date
                AND (
                    ms.end_date IS NULL
                    OR ms.end_date >= ts.session_date
                )

            INNER JOIN members m
                ON m.id = ms.member_id
                AND m.status = 'active'

            LEFT JOIN attendance a
                ON a.training_session_id = ts.id
                AND a.member_id = m.id

            WHERE ts.status = 'completed'
        ";

        $params = [];

        // FILTER PROGRAM / JADWAL
        if ($scheduleId > 0) {
            $sql .= "
                AND ts.schedule_id = :schedule_id
            ";

            $params['schedule_id'] = $scheduleId;
        }

        // FILTER TANGGAL MULAI
        if ($dateFrom !== null && $dateFrom !== '') {
            $sql .= "
                AND ts.session_date >= :date_from
            ";

            $params['date_from'] = $dateFrom;
        }

        // FILTER TANGGAL AKHIR
        if ($dateTo !== null && $dateTo !== '') {
            $sql .= "
                AND ts.session_date <= :date_to
            ";

            $params['date_to'] = $dateTo;
        }

        // FILTER ANGGOTA
        if ($memberId > 0) {
            $sql .= "
                AND m.id = :member_id
            ";

            $params['member_id'] = $memberId;
        }

        $sql .= "
            GROUP BY
                m.id,
                m.name

            ORDER BY
                m.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMembersForRecap(): array
    {
        $sql = "
            SELECT
                id,
                name
            FROM members
            WHERE status = 'active'
            ORDER BY name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        /**
     * Rekap kehadiran per pertemuan.
     *
     * Filter:
     * - Coach
     * - Schedule
     * - Tanggal mulai
     * - Tanggal akhir
     */
    public function getRecapSessions(
        int $coachId = 0,
        int $scheduleId = 0,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $sql = "
            SELECT
                ts.id AS session_id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status AS session_status,
                s.id AS schedule_id,
                s.location,
                p.name AS program_name,

                GROUP_CONCAT(
                    DISTINCT c.name
                    ORDER BY c.name
                    SEPARATOR ', '
                ) AS coach_names,

                COUNT(DISTINCT m.id) AS total_members,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'present'
                    THEN m.id
                END) AS total_present,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'permission'
                    THEN m.id
                END) AS total_permission,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'sick'
                    THEN m.id
                END) AS total_sick,

                COUNT(DISTINCT CASE
                    WHEN a.status = 'absent'
                    THEN m.id
                END) AS total_absent,

                ROUND(
                    (
                        COUNT(DISTINCT CASE
                            WHEN a.status = 'present'
                            THEN m.id
                        END) /
                        NULLIF(COUNT(DISTINCT m.id), 0)
                    ) * 100,
                    2
                ) AS attendance_percentage

            FROM training_sessions ts

            INNER JOIN schedules s
                ON s.id = ts.schedule_id

            INNER JOIN programs p
                ON p.id = s.program_id

            LEFT JOIN coach_assignments ca
                ON ca.training_session_id = ts.id

            LEFT JOIN coaches c
                ON c.id = ca.coach_id

            LEFT JOIN member_schedules ms
                ON ms.schedule_id = ts.schedule_id
                AND ms.status = 'active'
                AND ms.start_date <= ts.session_date
                AND (
                    ms.end_date IS NULL
                    OR ms.end_date >= ts.session_date
                )

            LEFT JOIN members m
                ON m.id = ms.member_id
                AND m.status = 'active'

            LEFT JOIN attendance a
                ON a.training_session_id = ts.id
                AND a.member_id = m.id

            WHERE ts.status = 'completed'
        ";

        $params = [];

        if ($coachId > 0) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM coach_assignments ca_filter
                    WHERE ca_filter.training_session_id = ts.id
                      AND ca_filter.coach_id = :coach_id
                )
            ";

            $params['coach_id'] = $coachId;
        }

        if ($scheduleId > 0) {
            $sql .= "
                AND ts.schedule_id = :schedule_id
            ";

            $params['schedule_id'] = $scheduleId;
        }

        if ($dateFrom !== null && $dateFrom !== '') {
            $sql .= "
                AND ts.session_date >= :date_from
            ";

            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== null && $dateTo !== '') {
            $sql .= "
                AND ts.session_date <= :date_to
            ";

            $params['date_to'] = $dateTo;
        }

        $sql .= "
            GROUP BY
                ts.id,
                ts.session_date,
                ts.start_time,
                ts.end_time,
                ts.status,
                s.id,
                s.location,
                p.name

            ORDER BY
                ts.session_date DESC,
                ts.start_time ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
}
