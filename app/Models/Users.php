<?php

declare(strict_types=1);

class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Mengambil seluruh pengguna.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                u.id,
                u.role_id,
                u.name,
                u.username,
                u.email,
                u.status,
                u.last_login_at,
                u.created_at,
                r.name AS role_name,
                c.id AS coach_id,
                c.name AS coach_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            LEFT JOIN coaches c ON c.user_id = u.id
            ORDER BY u.created_at DESC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil pengguna berdasarkan ID.
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                u.id,
                u.role_id,
                u.name,
                u.username,
                u.email,
                u.status,
                u.last_login_at,
                r.name AS role_name,
                c.id AS coach_id,
                c.name AS coach_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            LEFT JOIN coaches c ON c.user_id = u.id
            WHERE u.id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Mengambil seluruh role.
     */
    public function getRoles(): array
    {
        $sql = "
            SELECT id, name, description
            FROM roles
            ORDER BY id ASC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar pelatih aktif yang belum memiliki akun.
     */
    public function getAvailableCoaches(): array
    {
        $sql = "
            SELECT
                c.id,
                c.name,
                c.phone,
                c.specialization
            FROM coaches c
            WHERE c.status = 'active'
              AND c.user_id IS NULL
            ORDER BY c.name ASC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil data pelatih berdasarkan ID.
     */
    public function findCoachById(int $coachId): ?array
    {
        $sql = "
            SELECT
                id,
                user_id,
                name,
                status
            FROM coaches
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $coachId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Mengambil role berdasarkan nama.
     */
    public function findRoleByName(string $name): ?array
    {
        $sql = "
            SELECT id, name
            FROM roles
            WHERE name = :name
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['name' => $name]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Memeriksa username sudah digunakan atau belum.
     */
    public function usernameExists(
        string $username,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM users
            WHERE username = :username
        ";

        $params = [
            'username' => $username
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Memeriksa email sudah digunakan atau belum.
     */
    public function emailExists(
        string $email,
        ?int $excludeId = null
    ): bool {
        if ($email === '') {
            return false;
        }

        $sql = "
            SELECT COUNT(*)
            FROM users
            WHERE email = :email
        ";

        $params = [
            'email' => $email
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Membuat pengguna baru.
     *
     * Untuk role coach, akun otomatis dihubungkan
     * dengan data pelatih menggunakan transaksi.
     */
    public function create(array $data): bool
    {
        try {
            $this->db->beginTransaction();

            $role = $this->findRoleByName($data['role_name']);

            if (!$role) {
                throw new RuntimeException('Role pengguna tidak ditemukan.');
            }

            $coachId = null;
            $name = trim($data['name']);

            if ($data['role_name'] === 'coach') {
                $coach = $this->findCoachById(
                    (int) $data['coach_id']
                );

                if (
                    !$coach ||
                    $coach['status'] !== 'active' ||
                    $coach['user_id'] !== null
                ) {
                    throw new RuntimeException(
                        'Data pelatih tidak tersedia atau sudah memiliki akun.'
                    );
                }

                $coachId = (int) $coach['id'];
                $name = $coach['name'];
            }

            $sql = "
                INSERT INTO users (
                    role_id,
                    name,
                    username,
                    email,
                    password_hash,
                    status
                ) VALUES (
                    :role_id,
                    :name,
                    :username,
                    :email,
                    :password_hash,
                    'active'
                )
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'role_id' => (int) $role['id'],
                'name' => $name,
                'username' => trim($data['username']),
                'email' => $data['email'] !== ''
                    ? trim($data['email'])
                    : null,
                'password_hash' => password_hash(
                    $data['password'],
                    PASSWORD_DEFAULT
                )
            ]);

            $userId = (int) $this->db->lastInsertId();

            // Hubungkan akun dengan data pelatih.
            if ($coachId !== null) {
                $link = $this->db->prepare("
                    UPDATE coaches
                    SET user_id = :user_id
                    WHERE id = :coach_id
                      AND user_id IS NULL
                ");

                $link->execute([
                    'user_id' => $userId,
                    'coach_id' => $coachId
                ]);

                if ($link->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Gagal menghubungkan akun dengan data pelatih.'
                    );
                }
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
     * Memperbarui data pengguna.
     *
     * Mendukung perubahan role dan relasi akun Coach.
     */
    public function update(int $id, array $data): bool
    {
        try {
            $this->db->beginTransaction();

            // Pastikan pengguna tersedia
            $currentUser = $this->findById($id);

            if (!$currentUser) {
                throw new RuntimeException(
                    'Pengguna tidak ditemukan.'
                );
            }

            // Pastikan role tersedia
            $role = $this->findRoleByName($data['role_name']);

            if (!$role) {
                throw new RuntimeException(
                    'Role pengguna tidak ditemukan.'
                );
            }

            $roleName = $data['role_name'];
            $name = trim($data['name']);
            $coachId = null;

            // Jika role Coach, validasi relasi pelatih
            if ($roleName === 'coach') {

                $coachId = (int) ($data['coach_id'] ?? 0);

                if ($coachId <= 0) {
                    throw new RuntimeException(
                        'Pilih data pelatih.'
                    );
                }

                $coach = $this->findCoachById($coachId);

                if (!$coach || $coach['status'] !== 'active') {
                    throw new RuntimeException(
                        'Data pelatih tidak tersedia atau tidak aktif.'
                    );
                }

                // Pelatih tidak boleh terhubung ke akun lain
                if (
                    $coach['user_id'] !== null &&
                    (int) $coach['user_id'] !== $id
                ) {
                    throw new RuntimeException(
                        'Pelatih sudah terhubung dengan akun lain.'
                    );
                }

                $name = $coach['name'];
            }

            // Perbarui informasi pengguna
            $sql = "
                UPDATE users SET
                    role_id = :role_id,
                    name = :name,
                    username = :username,
                    email = :email
                WHERE id = :id
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'id' => $id,
                'role_id' => (int) $role['id'],
                'name' => $name,
                'username' => trim((string) ($data['username'] ?? '')),
                'email' => trim((string) ($data['email'] ?? '')) !== ''
                    ? trim((string) ($data['email'] ?? ''))
                    : null
            ]);

            // Lepaskan relasi Coach lama jika ada
            $unlink = $this->db->prepare("
                UPDATE coaches
                SET user_id = NULL
                WHERE user_id = :user_id
            ");

            $unlink->execute([
                'user_id' => $id
            ]);

            // Hubungkan kembali jika role yang dipilih adalah Coach
            if ($roleName === 'coach') {

                $link = $this->db->prepare("
                    UPDATE coaches
                    SET user_id = :user_id
                    WHERE id = :coach_id
                    AND user_id IS NULL
                ");

                $link->execute([
                    'user_id' => $id,
                    'coach_id' => $coachId
                ]);

                if ($link->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Gagal menghubungkan akun dengan data pelatih.'
                    );
                }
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

    public function deleteIfUnused(int $id): void
    {
        try {
            $this->db->beginTransaction();

            // Periksa akun
            $stmt = $this->db->prepare("
                SELECT id, role_id
                FROM users
                WHERE id = :id
                LIMIT 1
            ");
            $stmt->execute(['id' => $id]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new RuntimeException('Pengguna tidak ditemukan.');
            }

            // Jangan hapus akun yang memiliki riwayat pencatatan absensi
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM attendance
                WHERE recorded_by = :id
            ");
            $stmt->execute(['id' => $id]);

            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException(
                    'Akun tidak dapat dihapus karena sudah memiliki riwayat pencatatan absensi.'
                );
            }

            // Jangan sampai Admin terakhir terhapus
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE r.name = 'admin'
            ");
            $stmt->execute();

            $adminCount = (int) $stmt->fetchColumn();

            $stmt = $this->db->prepare("
                SELECT name FROM roles WHERE id = :id
            ");
            $stmt->execute(['id' => $user['role_id']]);

            $roleName = $stmt->fetchColumn();

            if ($roleName === 'admin' && $adminCount <= 1) {
                throw new RuntimeException(
                    'Admin terakhir tidak boleh dihapus.'
                );
            }

            // Lepaskan relasi akun dari data pelatih
            $stmt = $this->db->prepare("
                UPDATE coaches
                SET user_id = NULL
                WHERE user_id = :id
            ");
            $stmt->execute(['id' => $id]);

            // Hapus akun pengguna
            $stmt = $this->db->prepare("
                DELETE FROM users
                WHERE id = :id
            ");
            $stmt->execute(['id' => $id]);

            $this->db->commit();

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }


    /**
     * Mengubah status pengguna.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = "
            UPDATE users
            SET status = :status
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status
        ]);
    }

    /**
     * Mengubah password pengguna.
     */
    public function updatePassword(
        int $id,
        string $password
    ): bool {
        $sql = "
            UPDATE users
            SET password_hash = :password_hash
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'password_hash' => password_hash(
                $password,
                PASSWORD_DEFAULT
            )
        ]);
    }
}
