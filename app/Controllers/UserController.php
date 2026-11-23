<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/Users.php';

class UserController
{
    private User $userModel;

    private const ALLOWED_ROLES = [
        'admin',
        'management',
        'coach'
    ];

    public function __construct(PDO $db)
    {
        $this->userModel = new User($db);
    }

    /**
     * Memastikan hanya Admin yang dapat mengelola pengguna.
     */
    private function authorize(): array
    {
        requireAuth();

        $user = currentUser();

        if (!$user || ($user['role'] ?? '') !== 'admin') {
            http_response_code(403);
            require APP_ROOT . '/app/Views/errors/403.php';
            exit;
        }

        return $user;
    }

    /**
     * Menampilkan seluruh pengguna.
     */
    public function index(): array
    {
        $this->authorize();

        return $this->userModel->getAll();
    }

    /**
     * Mengambil data yang dibutuhkan form tambah pengguna.
     */
    public function getCreateData(): array
    {
        $this->authorize();

        $roles = $this->userModel->getRoles();

        $roles = array_values(array_filter(
            $roles,
            static fn(array $role): bool =>
                in_array($role['name'], self::ALLOWED_ROLES, true)
        ));

        return [
            'roles' => $roles,
            'coaches' => $this->userModel->getAvailableCoaches()
        ];
    }

    /**
     * Mengambil detail pengguna.
     */
    public function show(int $id): ?array
    {
        $this->authorize();

        return $this->userModel->findById($id);
    }

    /**
     * Validasi pembuatan pengguna.
     */
    private function validate(array $data): array
    {
        $errors = [];

        $name = trim($data['name'] ?? '');
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';
        $roleName = $data['role_name'] ?? '';
        $coachId = filter_var(
            $data['coach_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        // Nama
        if ($roleName !== 'coach' && $name === '') {
            $errors[] = 'Nama pengguna wajib diisi.';
        }

        // Role
        if (!in_array($roleName, self::ALLOWED_ROLES, true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }

        // Username
        if ($username === '') {
            $errors[] = 'Username wajib diisi.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{4,50}$/', $username)) {
            $errors[] = 'Username harus 4-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        } elseif ($this->userModel->usernameExists($username)) {
            $errors[] = 'Username sudah digunakan.';
        }

        // Email
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid.';
            } elseif ($this->userModel->emailExists($email)) {
                $errors[] = 'Email sudah digunakan.';
            }
        }

        // Password
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        // Relasi Coach
        if ($roleName === 'coach') {
            if (!$coachId) {
                $errors[] = 'Pilih data pelatih yang akan dihubungkan.';
            } else {
                $coach = $this->userModel->findCoachById($coachId);

                if (
                    !$coach ||
                    $coach['status'] !== 'active' ||
                    $coach['user_id'] !== null
                ) {
                    $errors[] = 'Data pelatih tidak tersedia atau sudah memiliki akun.';
                }
            }
        }

        return $errors;
    }

    /**
     * Membuat akun pengguna baru.
     */
    public function store(array $data): array
    {
        $this->authorize();

        $errors = $this->validate($data);

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode(' ', $errors)
            ];
        }

        $roleName = $data['role_name'];

        $coachId = null;
        $name = trim($data['name'] ?? '');

        if ($roleName === 'coach') {
            $coachId = (int) $data['coach_id'];

            $coach = $this->userModel->findCoachById($coachId);

            if (!$coach) {
                return [
                    'success' => false,
                    'message' => 'Data pelatih tidak ditemukan.'
                ];
            }

            $name = $coach['name'];
        }

        try {
            $success = $this->userModel->create([
                'name' => $name,
                'username' => trim($data['username']),
                'email' => trim($data['email'] ?? ''),
                'password' => $data['password'],
                'role_name' => $roleName,
                'coach_id' => $coachId
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Pengguna berhasil ditambahkan.'
                    : 'Pengguna gagal ditambahkan.'
            ];

        } catch (PDOException $e) {
            error_log('User store database error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Gagal membuat akun. Periksa kembali username, email, dan relasi pelatih.'
            ];

        } catch (Throwable $e) {
            error_log('User store error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function update(int $id): array
    {
        $user = $this->userModel->findById($id);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Data pengguna tidak ditemukan.'
            ];
        }

        $name = trim($_POST['name'] ?? '');
        $role = trim($_POST['role'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $coachId = !empty($_POST['coach_id'])
            ? (int) $_POST['coach_id']
            : null;

        if ($role === '' || $username === '') {
            return [
                'success' => false,
                'message' => 'Role dan username wajib diisi.'
            ];
        }

        if ($role !== 'coach' && $name === '') {
            return [
                'success' => false,
                'message' => 'Nama pengguna wajib diisi.'
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            return [
                'success' => false,
                'message' => 'Username minimal 3 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.'
            ];
        }

        if ($this->userModel->usernameExists($username, $id)) {
            return [
                'success' => false,
                'message' => 'Username sudah digunakan.'
            ];
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Format email tidak valid.'
            ];
        }

        if (
            $email !== '' &&
            $this->userModel->emailExists($email, $id)
        ) {
            return [
                'success' => false,
                'message' => 'Email sudah digunakan.'
            ];
        }

        if ($role === 'coach' && !$coachId) {
            return [
                'success' => false,
                'message' => 'Pilih data pelatih yang akan dihubungkan.'
            ];
        }

        if (!in_array($role, ['admin', 'management', 'coach'], true)) {
            return [
                'success' => false,
                'message' => 'Role tidak valid.'
            ];
        }

        try {
            $this->userModel->update($id, [
                'name' => $name,
                'role' => $role,
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'coach_id' => $coachId
            ]);

            return [
                'success' => true,
                'message' => 'Data pengguna berhasil diperbarui.'
            ];

        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Gagal memperbarui pengguna: ' . $e->getMessage()
            ];
        }
    }

    public function delete(int $id): array
    {
        $currentUser = currentUser();

        // Cegah pengguna menghapus akun sendiri
        if ((int) $currentUser['id'] === $id) {
            return [
                'success' => false,
                'message' => 'Anda tidak dapat menghapus akun sendiri.'
            ];
        }

        try {
            $this->userModel->deleteIfUnused($id);

            return [
                'success' => true,
                'message' => 'Pengguna berhasil dihapus.'
            ];

        } catch (Throwable $e) {

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Mengubah status pengguna.
     */
    public function changeStatus(int $id, string $status): array
    {
        $currentUser = $this->authorize();

        if (!in_array($status, ['active', 'inactive'], true)) {
            return [
                'success' => false,
                'message' => 'Status pengguna tidak valid.'
            ];
        }

        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'ID pengguna tidak valid.'
            ];
        }

        // Admin tidak boleh menonaktifkan akunnya sendiri.
        if (
            $id === (int) $currentUser['id'] &&
            $status === 'inactive'
        ) {
            return [
                'success' => false,
                'message' => 'Anda tidak dapat menonaktifkan akun sendiri.'
            ];
        }

        $targetUser = $this->userModel->findById($id);

        if (!$targetUser) {
            return [
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.'
            ];
        }

        try {
            $success = $this->userModel->updateStatus($id, $status);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Status pengguna berhasil diperbarui.'
                    : 'Status pengguna gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('User status error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui status.'
            ];
        }
    }

    /**
     * Reset password pengguna.
     */
    public function resetPassword(int $id, array $data): array
    {
        $this->authorize();

        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'ID pengguna tidak valid.'
            ];
        }

        if (!$this->userModel->findById($id)) {
            return [
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.'
            ];
        }

        if (strlen($password) < 8) {
            return [
                'success' => false,
                'message' => 'Password minimal 8 karakter.'
            ];
        }

        if ($password !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Konfirmasi password tidak cocok.'
            ];
        }

        try {
            $success = $this->userModel->updatePassword(
                $id,
                $password
            );

            return [
                'success' => $success,
                'message' => $success
                    ? 'Password berhasil diperbarui.'
                    : 'Password gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('User password reset error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui password.'
            ];
        }
    }
}
