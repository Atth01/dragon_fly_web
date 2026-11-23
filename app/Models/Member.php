<?php

declare(strict_types=1);

class Member
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh data anggota.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                m.*,
                p.name AS program_name
            FROM members m
            LEFT JOIN programs p ON m.program_id = p.id
            ORDER BY m.created_at DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil data anggota berdasarkan ID.
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                m.*,
                p.name AS program_name
            FROM members m
            LEFT JOIN programs p ON m.program_id = p.id
            WHERE m.id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        return $member ?: null;
    }

    /**
     * Membuat token QR unik untuk anggota.
     */
    private function generateQrToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Menambahkan anggota baru.
     */
    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO members (
                registration_id,
                parent_id,
                program_id,
                member_code,
                name,
                birth_date,
                gender,
                join_date,
                status
            ) VALUES (
                :registration_id,
                :parent_id,
                :program_id,
                :member_code,
                :name,
                :birth_date,
                :gender,
                :join_date,
                :status
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'registration_id' => $data['registration_id'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'program_id' => $data['program_id'],
            'member_code' => $data['member_code'],
            'name' => $data['name'],
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'join_date' => $data['join_date'],
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * Memperbarui data anggota.
     */
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE members
            SET
                program_id = :program_id,
                name = :name,
                birth_date = :birth_date,
                gender = :gender,
                join_date = :join_date,
                status = :status,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'program_id' => $data['program_id'],
            'name' => $data['name'],
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'join_date' => $data['join_date'],
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * Mengubah status anggota.
     */
    /**
     * Mengubah status anggota.
     */
    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            return false;
        }

        if ($status === 'active') {
            $sql = "
                UPDATE members
                SET
                    status = :status,
                    qr_generated_at = CASE
                        WHEN qr_token IS NULL OR qr_token = ''
                        THEN CURRENT_TIMESTAMP
                        ELSE qr_generated_at
                    END,
                    qr_token = CASE
                        WHEN qr_token IS NULL OR qr_token = ''
                        THEN :qr_token
                        ELSE qr_token
                    END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            ";

            $stmt = $this->db->prepare($sql);

            return $stmt->execute([
                'status' => $status,
                'qr_token' => $this->generateQrToken(),
                'id' => $id,
            ]);
        }

        $stmt = $this->db->prepare("
            UPDATE members
            SET
                status = :status,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");

        return $stmt->execute([
            'status' => $status,
            'id' => $id,
        ]);
    }

    /**
     * Menghapus anggota jika belum memiliki riwayat aktivitas.
     */
    public function deleteIfUnused(int $id): array
    {
        $relations = [
            'attendance' => 'member_id',
            'training_records' => 'member_id',
        ];

        foreach ($relations as $table => $column) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE {$column} = :id"
            );

            $stmt->execute(['id' => $id]);

            if ((int) $stmt->fetchColumn() > 0) {
                return [
                    'success' => false,
                    'message' => 'Anggota tidak dapat dihapus karena sudah memiliki riwayat ' . $table . '.'
                ];
            }
        }

        try {
            $stmt = $this->db->prepare("
                DELETE FROM members
                WHERE id = :id
            ");

            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() === 0) {
                return [
                    'success' => false,
                    'message' => 'Data anggota tidak ditemukan.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Data anggota berhasil dihapus.'
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Anggota tidak dapat dihapus karena masih terhubung dengan data lain.'
            ];
        }
    }

    /**
     * Mengambil daftar program aktif.
     */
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


    /**
     * Menambahkan orang tua dan anggota dalam satu transaksi.
     */
    public function createWithParent(array $parent, array $member): bool
    {
        try {
            $this->db->beginTransaction();

            // 1. Simpan orang tua/wali.
            $parentSql = "
                INSERT INTO parents (
                    name,
                    phone,
                    email,
                    address
                ) VALUES (
                    :name,
                    :phone,
                    :email,
                    :address
                )
            ";

            $parentStmt = $this->db->prepare($parentSql);

            $parentStmt->execute([
                'name' => $parent['name'],
                'phone' => $parent['phone'],
                'email' => $parent['email'] ?: null,
                'address' => $parent['address'] ?: null,
            ]);

            $parentId = (int) $this->db->lastInsertId();

            $qrToken = ($member['status'] ?? 'active') === 'active'
            ? $this->generateQrToken()
            : null;
            // 2. Siapkan QR Code untuk anggota aktif.
            $status = $member['status'] ?? 'active';

            $qrToken = $status === 'active'
                ? $this->generateQrToken()
                : null;

            // 3. Simpan anggota dengan parent_id dan QR token.
            $memberSql = "
                INSERT INTO members (
                    registration_id,
                    parent_id,
                    program_id,
                    member_code,
                    qr_token,
                    qr_generated_at,
                    name,
                    birth_date,
                    gender,
                    join_date,
                    status
                ) VALUES (
                    NULL,
                    :parent_id,
                    :program_id,
                    :member_code,
                    :qr_token,
                    :qr_generated_at,
                    :name,
                    :birth_date,
                    :gender,
                    :join_date,
                    :status
                )
            ";

            $memberStmt = $this->db->prepare($memberSql);

            $memberStmt->execute([
                'parent_id' => $parentId,
                'program_id' => $member['program_id'],
                'member_code' => $member['member_code'],
                'qr_token' => $qrToken,
                'qr_generated_at' => $qrToken !== null ? date('Y-m-d H:i:s') : null,
                'name' => $member['name'],
                'birth_date' => $member['birth_date'],
                'gender' => $member['gender'],
                'join_date' => $member['join_date'],
                'status' => $status,
            ]);

            // 4. Commit jika kedua proses berhasil.
            $this->db->commit();

            return true;

        } catch (PDOException $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('MEMBER CREATE ERROR: ' . $e->getMessage());

            throw $e;
        }
    }


/**
 * Mengambil data anggota beserta orang tua/wali.
 */
public function findWithParent(int $id): ?array
{
    $sql = "
        SELECT
            m.*,
            p.name AS parent_name,
            p.phone AS parent_phone,
            p.email AS parent_email,
            p.address AS parent_address,
            pr.name AS program_name
        FROM members m
        INNER JOIN parents p ON m.parent_id = p.id
        LEFT JOIN programs pr ON m.program_id = pr.id
        WHERE m.id = :id
        LIMIT 1
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $id]);

    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    return $member ?: null;
}

    /**
     * Memperbarui data anggota dan orang tua dalam satu transaksi.
     */
    public function updateWithParent(
        int $id,
        array $parent,
        array $member
    ): bool {
        try {
            $this->db->beginTransaction();

            // 1. Ambil parent_id anggota.
            $stmt = $this->db->prepare("
                SELECT parent_id
                FROM members
                WHERE id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);
            $parentId = $stmt->fetchColumn();

            if (!$parentId) {
                throw new RuntimeException('Data anggota atau orang tua tidak ditemukan.');
            }

            // 2. Perbarui data orang tua/wali.
            $parentSql = "
                UPDATE parents
                SET
                    name = :name,
                    phone = :phone,
                    email = :email,
                    address = :address,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            ";

            $parentStmt = $this->db->prepare($parentSql);

            $parentStmt->execute([
                'id' => $parentId,
                'name' => $parent['name'],
                'phone' => $parent['phone'],
                'email' => $parent['email'] ?: null,
                'address' => $parent['address'] ?: null,
            ]);

            // 3. Perbarui data anggota.
            $memberSql = "
                UPDATE members
                SET
                    program_id = :program_id,
                    name = :name,
                    birth_date = :birth_date,
                    gender = :gender,
                    join_date = :join_date,
                    status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            ";

            $memberStmt = $this->db->prepare($memberSql);

            $memberStmt->execute([
                'id' => $id,
                'program_id' => $member['program_id'],
                'name' => $member['name'],
                'birth_date' => $member['birth_date'],
                'gender' => $member['gender'],
                'join_date' => $member['join_date'],
                'status' => $member['status'],
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('MEMBER UPDATE ERROR: ' . $e->getMessage());

            throw $e;
        }
    }


    /**
     * Pencarian dan filter data anggota.
     */
    public function filter(array $filters = []): array
    {
        $sql = "
            SELECT
                m.*,
                p.name AS program_name
            FROM members m
            LEFT JOIN programs p ON m.program_id = p.id
            WHERE 1 = 1
        ";

        $params = [];

        // Pencarian nama atau kode anggota.
        if (!empty($filters['search'])) {
            $sql .= "
                AND (
                    m.name LIKE :search_name
                    OR m.member_code LIKE :search_code
                )
            ";

            $keyword = '%' . trim($filters['search']) . '%';

            $params['search_name'] = $keyword;
            $params['search_code'] = $keyword;
        }

        // Filter program latihan.
        if (!empty($filters['program_id'])) {
            $sql .= " AND m.program_id = :program_id";
            $params['program_id'] = (int) $filters['program_id'];
        }

        // Filter status.
        if (!empty($filters['status'])) {
            $sql .= " AND m.status = :status";
            $params['status'] = $filters['status'];
        }

        // Filter jenis kelamin.
        if (!empty($filters['gender'])) {
            $sql .= " AND m.gender = :gender";
            $params['gender'] = $filters['gender'];
        }

        $sql .= " ORDER BY m.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil member berdasarkan token QR.
     */
    public function getByQrToken(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                m.*,
                p.name AS program_name
            FROM members m
            LEFT JOIN programs p ON p.id = m.program_id
            WHERE m.qr_token = :token
            LIMIT 1
        ");

        $stmt->execute(['token' => $token]);

        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        return $member ?: null;
    }

    /**
     * Membuat ulang token QR member.
     * QR lama otomatis tidak berlaku.
     */
    public function regenerateQrToken(int $id): bool
    {
        $stmt = $this->db->prepare("
            UPDATE members
            SET
                qr_token = :token,
                qr_generated_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND status = 'active'
        ");

        return $stmt->execute([
            'token' => $this->generateQrToken(),
            'id' => $id,
        ]);
    }

    /**
     * Membuat QR token untuk seluruh member aktif
     * yang belum memiliki token.
     */
    public function generateMissingQrTokens(): int
    {
        $stmt = $this->db->query("
            SELECT id
            FROM members
            WHERE status = 'active'
            AND (qr_token IS NULL OR qr_token = '')
        ");

        $members = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $update = $this->db->prepare("
            UPDATE members
            SET
                qr_token = :token,
                qr_generated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND (qr_token IS NULL OR qr_token = '')
        ");

        $count = 0;

        foreach ($members as $memberId) {
            $success = $update->execute([
                'token' => $this->generateQrToken(),
                'id' => (int) $memberId,
            ]);

            if ($success && $update->rowCount() > 0) {
                $count++;
            }
        }

        return $count;
    }


}
