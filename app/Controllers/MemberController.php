<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/Member.php';

class MemberController
{
    private Member $memberModel;

    public function __construct(PDO $db)
    {
        $this->memberModel = new Member($db);
    }

    /**
     * Menampilkan seluruh anggota.
     */
    public function index(): array
    {
        return $this->memberModel->getAll();
    }

    /**
     * Mengambil detail anggota.
     */
    public function show(int $id): ?array
    {
        return $this->memberModel->findWithParent($id);
    }

    /**
     * Mengambil daftar program aktif.
     */
    public function getActivePrograms(): array
    {
        return $this->memberModel->getActivePrograms();
    }

    /**
     * Menambahkan anggota baru.
     */
   
    public function store(array $data): array
    {
        // Validasi data anggota.
        $validation = $this->validate($data);

        if (!$validation['success']) {
            return $validation;
        }

        // Validasi data orang tua/wali.
        $parentName = trim($data['parent_name'] ?? '');
        $parentPhone = trim($data['parent_phone'] ?? '');
        $parentEmail = trim($data['parent_email'] ?? '');
        $parentAddress = trim($data['parent_address'] ?? '');

        if ($parentName === '') {
            return [
                'success' => false,
                'message' => 'Nama orang tua/wali wajib diisi.'
            ];
        }

        if (mb_strlen($parentName) > 150) {
            return [
                'success' => false,
                'message' => 'Nama orang tua/wali maksimal 150 karakter.'
            ];
        }

        if ($parentPhone === '') {
            return [
                'success' => false,
                'message' => 'Nomor HP orang tua/wali wajib diisi.'
            ];
        }

        if (mb_strlen($parentPhone) > 25) {
            return [
                'success' => false,
                'message' => 'Nomor HP maksimal 25 karakter.'
            ];
        }

        if ($parentEmail !== '' && !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Format email orang tua/wali tidak valid.'
            ];
        }

        if (mb_strlen($parentEmail) > 150) {
            return [
                'success' => false,
                'message' => 'Email maksimal 150 karakter.'
            ];
        }

        $memberCode = $this->generateMemberCode();

        try {
            $result = $this->memberModel->createWithParent(
                [
                    'name' => $parentName,
                    'phone' => $parentPhone,
                    'email' => $parentEmail,
                    'address' => $parentAddress,
                ],
                [
                    'program_id' => (int) $data['program_id'],
                    'member_code' => $memberCode,
                    'name' => trim($data['name']),
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'join_date' => $data['join_date'] ?: date('Y-m-d'),
                    'status' => $data['status'] ?? 'active',
                ]
            );

            return [
                'success' => $result,
                'message' => 'Anggota berhasil ditambahkan.'
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Anggota gagal ditambahkan. Periksa kembali data yang dimasukkan.'
            ];
        }
    }


    /**
     * Memperbarui data anggota.
     */
    
public function update(int $id, array $data): array
{
    $member = $this->memberModel->findWithParent($id);

    if (!$member) {
        return [
            'success' => false,
            'message' => 'Data anggota tidak ditemukan.'
        ];
    }

    // Validasi data anggota.
    $validation = $this->validate($data);

    if (!$validation['success']) {
        return $validation;
    }

    // Ambil data orang tua.
    $parentName = trim($data['parent_name'] ?? '');
    $parentPhone = trim($data['parent_phone'] ?? '');
    $parentEmail = trim($data['parent_email'] ?? '');
    $parentAddress = trim($data['parent_address'] ?? '');

    if ($parentName === '' || $parentPhone === '') {
        return [
            'success' => false,
            'message' => 'Nama dan nomor HP orang tua/wali wajib diisi.'
        ];
    }

    if (mb_strlen($parentName) > 150 || mb_strlen($parentPhone) > 25) {
        return [
            'success' => false,
            'message' => 'Nama atau nomor HP orang tua melebihi batas karakter.'
        ];
    }

    if ($parentEmail !== '' && !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'message' => 'Format email orang tua/wali tidak valid.'
        ];
    }

    if (mb_strlen($parentEmail) > 150) {
        return [
            'success' => false,
            'message' => 'Email maksimal 150 karakter.'
        ];
    }

    try {
        $result = $this->memberModel->updateWithParent(
            $id,
            [
                'name' => $parentName,
                'phone' => $parentPhone,
                'email' => $parentEmail,
                'address' => $parentAddress,
            ],
            [
                'program_id' => (int) $data['program_id'],
                'name' => trim($data['name']),
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'join_date' => $data['join_date'],
                'status' => $data['status'] ?? $member['status'],
            ]
        );

        return [
            'success' => $result,
            'message' => 'Data anggota dan orang tua berhasil diperbarui.'
        ];

    } catch (Throwable $e) {
        error_log('MEMBER CONTROLLER UPDATE ERROR: ' . $e->getMessage());

        return [
            'success' => false,
            'message' => 'Data anggota gagal diperbarui.'
        ];
    }
}


    /**
     * Mengubah status anggota.
     */
    public function changeStatus(int $id, string $status): array
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            return [
                'success' => false,
                'message' => 'Status anggota tidak valid.'
            ];
        }

        if (!$this->memberModel->findById($id)) {
            return [
                'success' => false,
                'message' => 'Data anggota tidak ditemukan.'
            ];
        }

        $result = $this->memberModel->updateStatus($id, $status);

        return [
            'success' => $result,
            'message' => $result
                ? 'Status anggota berhasil diperbarui.'
                : 'Status anggota gagal diperbarui.'
        ];
    }

    /**
     * Menghapus anggota.
     */
    public function delete(int $id): array
    {
        if (!$this->memberModel->findById($id)) {
            return [
                'success' => false,
                'message' => 'Data anggota tidak ditemukan.'
            ];
        }

        return $this->memberModel->deleteIfUnused($id);
    }

    /**
     * Validasi data anggota.
     */
    private function validate(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $birthDate = $data['birth_date'] ?? '';
        $joinDate = $data['join_date'] ?? date('Y-m-d');
        $programId = (int) ($data['program_id'] ?? 0);
        $gender = trim($data['gender'] ?? '');
        $status = $data['status'] ?? 'active';

        if ($name === '') {
            return [
                'success' => false,
                'message' => 'Nama anggota wajib diisi.'
            ];
        }

        if (mb_strlen($name) > 150) {
            return [
                'success' => false,
                'message' => 'Nama anggota maksimal 150 karakter.'
            ];
        }

        if (!$this->isValidDate($birthDate)) {
            return [
                'success' => false,
                'message' => 'Tanggal lahir tidak valid.'
            ];
        }

        if (!$this->isValidDate($joinDate)) {
            return [
                'success' => false,
                'message' => 'Tanggal bergabung tidak valid.'
            ];
        }

        if ($gender === '') {
            return [
                'success' => false,
                'message' => 'Jenis kelamin wajib dipilih.'
            ];
        }

        if ($programId <= 0) {
            return [
                'success' => false,
                'message' => 'Program latihan wajib dipilih.'
            ];
        }

        $activePrograms = $this->memberModel->getActivePrograms();

        $programIds = array_map(
            'intval',
            array_column($activePrograms, 'id')
        );

        if (!in_array($programId, $programIds, true)) {
            return [
                'success' => false,
                'message' => 'Program latihan tidak ditemukan atau sudah tidak aktif.'
            ];
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            return [
                'success' => false,
                'message' => 'Status anggota tidak valid.'
            ];
        }

        return ['success' => true];
    }

    /**
     * Memeriksa format tanggal YYYY-MM-DD.
     */
    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Membuat kode anggota unik.
     */
    private function generateMemberCode(): string
    {
        return 'DF-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }


    /**
     * Pencarian dan filter anggota.
     */
    public function filter(array $filters = []): array
    {
        // Validasi status filter.
        if (!in_array($filters['status'] ?? '', ['', 'active', 'inactive'], true)) {
            $filters['status'] = '';
        }

        // Validasi jenis kelamin.
        if (!in_array($filters['gender'] ?? '', ['', 'male', 'female'], true)) {
            $filters['gender'] = '';
        }

        return $this->memberModel->filter($filters);
    }

    /**
     * Mengambil data member berdasarkan token QR.
     */
    public function getByQrToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return $this->memberModel->getByQrToken($token);
    }

    /**
     * Membuat ulang QR Code member.
     */
    public function regenerateQr(int $id): array
    {
        $member = $this->memberModel->findById($id);

        if (!$member) {
            return [
                'success' => false,
                'message' => 'Data anggota tidak ditemukan.'
            ];
        }

        if ($member['status'] !== 'active') {
            return [
                'success' => false,
                'message' => 'QR Code hanya dapat dibuat untuk anggota aktif.'
            ];
        }

        $result = $this->memberModel->regenerateQrToken($id);

        return [
            'success' => $result,
            'message' => $result
                ? 'QR Code berhasil diperbarui. QR lama sudah tidak berlaku.'
                : 'QR Code gagal diperbarui.'
        ];
    }

}
