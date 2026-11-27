<?php

declare(strict_types=1);

class MemberSchedule
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Mengambil seluruh penempatan anggota
    public function getAll(): array
    {
        $sql = "
            SELECT
                ms.*,
                m.member_code,
                m.name AS member_name,
                m.program_id,
                p.name AS program_name,
                s.day_of_week,
                s.start_time,
                s.end_time,
                s.location
            FROM member_schedules ms
            INNER JOIN members m ON m.id = ms.member_id
            INNER JOIN schedules s ON s.id = ms.schedule_id
            LEFT JOIN programs p ON p.id = m.program_id
            WHERE ms.deleted_at IS NULL
            ORDER BY
                s.day_of_week ASC,
                s.start_time ASC,
                m.name ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Mengambil penempatan anggota dengan filter dan pagination.
     *
     * Tab:
     * - active  : penempatan aktif dan belum berakhir
     * - history : penempatan inactive atau sudah berakhir
     */
    public function getPaginated(
        string $tab = 'active',
        string $search = '',
        int $programId = 0,
        int $page = 1,
        int $perPage = 10
    ): array {

        // Validasi parameter
        if (!in_array($tab, ['active', 'history'], true)) {
            $tab = 'active';
        }

        $page = max(1, $page);

        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $offset = ($page - 1) * $perPage;

        // Kondisi berdasarkan tab
        if ($tab === 'active') {
            $statusCondition = "
                ms.status = 'active'
                AND (
                    ms.end_date IS NULL
                    OR ms.end_date >= CURDATE()
                )
            ";
        } else {
            $statusCondition = "
                (
                    ms.status = 'inactive'
                    OR (
                        ms.status = 'active'
                        AND ms.end_date < CURDATE()
                    )
                )
            ";
        }

        // Filter pencarian dan program
        $filterCondition = "
            {$statusCondition}
        ";

        $params = [];

        if ($search !== '') {
            $filterCondition .= "
                AND (
                    m.name LIKE :search_name
                    OR m.member_code LIKE :search_code
                )
            ";

            $keyword = '%' . $search . '%';

            $params['search_name'] = $keyword;
            $params['search_code'] = $keyword;
        }

        if ($programId > 0) {
            $filterCondition .= "
                AND m.program_id = :program_id
            ";

            $params['program_id'] = $programId;
        }

        // Hitung seluruh data sesuai filter
        $countSql = "
            SELECT COUNT(*)
            FROM member_schedules ms
            INNER JOIN members m
                ON m.id = ms.member_id
            WHERE ms.deleted_at IS NULL
            AND {$filterCondition}
        ";

        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);

        $totalData = (int) $countStmt->fetchColumn();

        // Ambil data sesuai halaman
        $sql = "
            SELECT
                ms.*,
                m.member_code,
                m.name AS member_name,
                m.program_id,
                p.name AS program_name,
                s.day_of_week,
                s.start_time,
                s.end_time,
                s.location
            FROM member_schedules ms
            INNER JOIN members m
                ON m.id = ms.member_id
            INNER JOIN schedules s
                ON s.id = ms.schedule_id
            LEFT JOIN programs p
                ON p.id = m.program_id
            WHERE ms.deleted_at IS NULL
            AND {$filterCondition}
            ORDER BY
                ms.start_date DESC,
                ms.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $totalData,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int) ceil($totalData / $perPage)
        ];
    }


    // Mengambil penempatan berdasarkan ID
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                ms.*,
                m.member_code,
                m.name AS member_name,
                m.program_id,
                p.name AS program_name,
                s.day_of_week,
                s.start_time,
                s.end_time,
                s.location
            FROM member_schedules ms
            INNER JOIN members m ON m.id = ms.member_id
            INNER JOIN schedules s ON s.id = ms.schedule_id
            LEFT JOIN programs p ON p.id = m.program_id
            WHERE ms.id = :id
            AND ms.deleted_at is NULL
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Mengambil anggota yang sudah ditempatkan pada jadwal
    public function getBySchedule(int $scheduleId): array
    {
        $sql = "
            SELECT
                ms.id AS placement_id,
                ms.member_id,
                ms.schedule_id,
                ms.start_date,
                ms.end_date,
                ms.status,
                m.member_code,
                m.name AS member_name,
                m.gender,
                m.birth_date
            FROM member_schedules ms
            INNER JOIN members m ON m.id = ms.member_id
            WHERE ms.schedule_id = :schedule_id
            AND ms.deleted_at IS NULL
              AND ms.status = 'active'
            ORDER BY m.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['schedule_id' => $scheduleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil anggota yang belum ditempatkan pada jadwal tertentu
    
    // Mengambil anggota aktif yang sesuai dengan program jadwal
    // Tidak menolak anggota hanya karena sudah memiliki jadwal pada hari yang sama.
    public function getAvailableMembers(int $scheduleId): array
    {
        $sql = "
            SELECT
                m.id,
                m.member_code,
                m.name,
                m.gender,
                m.birth_date
            FROM members m
            INNER JOIN schedules target_schedule
                ON target_schedule.id = :schedule_id
            WHERE target_schedule.status = 'active'
            AND m.status = 'active'

            -- Cegah anggota yang sudah memiliki
            -- penempatan aktif pada hari yang sama
            AND NOT EXISTS (
                SELECT 1
                FROM member_schedules ms
                INNER JOIN schedules existing_schedule
                    ON existing_schedule.id = ms.schedule_id
                WHERE ms.member_id = m.id
                    AND ms.deleted_at IS NULL
                    AND ms.status = 'active'
                    AND existing_schedule.day_of_week =
                        target_schedule.day_of_week
                    AND (
                        ms.end_date IS NULL
                        OR ms.end_date >= CURDATE()
                    )
            )

            ORDER BY m.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'schedule_id' => $scheduleId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Memeriksa apakah anggota sudah memiliki jadwal pada hari yang sama
    public function hasScheduleOnDay(
        int $memberId,
        int $dayOfWeek,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM member_schedules ms
            INNER JOIN schedules s ON s.id = ms.schedule_id
            WHERE ms.member_id = :member_id
            AND ms.deleted_at IS NULL
              AND s.day_of_week = :day_of_week
              AND ms.status = 'active'
              AND (ms.end_date IS NULL OR ms.end_date >= CURDATE())
        ";

        if ($excludeId !== null) {
            $sql .= " AND ms.id != :exclude_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = [
            'member_id' => $memberId,
            'day_of_week' => $dayOfWeek,
        ];

        if ($excludeId !== null) {
            $params['exclude_id'] = $excludeId;
        }

        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Memeriksa penempatan yang sama
    public function exists(int $memberId, int $scheduleId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM member_schedules
            WHERE member_id = :member_id
            AND deleted_at IS NULL
              AND schedule_id = :schedule_id
              AND status = 'active'
        ");

        $stmt->execute([
            'member_id' => $memberId,
            'schedule_id' => $scheduleId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Menambahkan penempatan anggota
    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO member_schedules (
                member_id,
                schedule_id,
                start_date,
                end_date,
                status
            ) VALUES (
                :member_id,
                :schedule_id,
                :start_date,
                :end_date,
                'active'
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'member_id' => $data['member_id'],
            'schedule_id' => $data['schedule_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?: null,
        ]);
    }

    // Mengubah status penempatan
    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare("
            UPDATE member_schedules
            SET status = :status
            WHERE id = :id
            AND deleted_at IS NULL
        ");

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    // Soft delete penempatan anggota
    public function delete(int $id, int $deletedBy): bool
    {
        $stmt = $this->db->prepare("
            UPDATE member_schedules
            SET
                deleted_at = NOW(),
                deleted_by = :deleted_by
            WHERE id = :id
            AND deleted_at IS NULL
        ");

        $stmt->execute([
            'id' => $id,
            'deleted_by' => $deletedBy
        ]);

        return $stmt->rowCount() > 0;
    }

    // Memulihkan penempatan anggota dari arsip
    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare("
            UPDATE member_schedules
            SET
                deleted_at = NULL,
                deleted_by = NULL
            WHERE id = :id
            AND deleted_at IS NOT NULL
        ");

        $stmt->execute([
            'id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    // Mengambil daftar penempatan yang sudah dihapus
    public function getDeleted(): array
    {
        $sql = "
            SELECT
                ms.*,
                m.member_code,
                m.name AS member_name,
                m.program_id,
                p.name AS program_name,
                s.day_of_week,
                s.start_time,
                s.end_time,
                s.location,
                u.name AS deleted_by_name
            FROM member_schedules ms
            INNER JOIN members m ON m.id = ms.member_id
            INNER JOIN schedules s ON s.id = ms.schedule_id
            LEFT JOIN programs p ON p.id = m.program_id
            LEFT JOIN users u ON u.id = ms.deleted_by
            WHERE ms.deleted_at IS NOT NULL
            ORDER BY ms.deleted_at DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Memperbarui penempatan anggota
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE member_schedules SET
                member_id = :member_id,
                schedule_id = :schedule_id,
                start_date = :start_date,
                end_date = :end_date
            WHERE id = :id
            AND deleted_at IS NULL
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'member_id' => $data['member_id'],
            'schedule_id' => $data['schedule_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?: null,
        ]);
    }


    // Memeriksa bentrok jadwal berdasarkan periode penempatan
    
    // Memeriksa bentrok jadwal anggota berdasarkan hari dan periode tanggal
    public function hasConflictingSchedule(
        int $memberId,
        int $dayOfWeek,
        string $startDate,
        ?string $endDate,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM member_schedules ms
            INNER JOIN schedules s ON s.id = ms.schedule_id
            WHERE ms.member_id = :member_id
            AND ms.deleted_at IS NULL
              AND s.day_of_week = :day_of_week
              AND ms.status = 'active'
              AND ms.start_date <= :end_date
              AND COALESCE(ms.end_date, '9999-12-31') >= :start_date
        ";

        if ($excludeId !== null) {
            $sql .= " AND ms.id != :exclude_id";
        }

        $stmt = $this->db->prepare($sql);

        $params = [
            'member_id' => $memberId,
            'day_of_week' => $dayOfWeek,
            'start_date' => $startDate,
            'end_date' => $endDate ?? '9999-12-31',
        ];

        if ($excludeId !== null) {
            $params['exclude_id'] = $excludeId;
        }

        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }


}
