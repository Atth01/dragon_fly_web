<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/MemberSchedule.php';
require_once APP_ROOT . '/app/Models/Schedule.php';

class MemberScheduleController
{
    private MemberSchedule $memberScheduleModel;
    private Schedule $scheduleModel;

    public function __construct(PDO $db)
    {
        $this->memberScheduleModel = new MemberSchedule($db);
        $this->scheduleModel = new Schedule($db);
    }

    // Menampilkan seluruh penempatan anggota
    public function index(): array
    {
        return $this->memberScheduleModel->getAll();
    }

    // Mengambil detail penempatan
    public function show(int $id): ?array
    {
        return $this->memberScheduleModel->findById($id);
    }

    // Mengambil anggota berdasarkan jadwal
    public function getBySchedule(int $scheduleId): array
    {
        return $this->memberScheduleModel->getBySchedule($scheduleId);
    }

    // Mengambil anggota yang tersedia untuk jadwal
    public function getAvailableMembers(int $scheduleId): array
    {
        return $this->memberScheduleModel->getAvailableMembers($scheduleId);
    }

    // Menambahkan anggota ke jadwal
    
    // Menambahkan anggota ke jadwal
    public function store(array $data): array
    {
        $memberId = filter_var(
            $data['member_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $scheduleId = filter_var(
            $data['schedule_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startDate = trim($data['start_date'] ?? '');
        $endDate = trim($data['end_date'] ?? '');

        if (!$memberId || $memberId < 1) {
            return ['success' => false, 'message' => 'Anggota wajib dipilih.'];
        }

        if (!$scheduleId || $scheduleId < 1) {
            return ['success' => false, 'message' => 'Jadwal latihan wajib dipilih.'];
        }

        $start = DateTime::createFromFormat('!Y-m-d', $startDate);

        if (!$start || $start->format('Y-m-d') !== $startDate) {
            return ['success' => false, 'message' => 'Tanggal mulai tidak valid.'];
        }

        if ($endDate !== '') {
            $end = DateTime::createFromFormat('!Y-m-d', $endDate);

            if (!$end || $end->format('Y-m-d') !== $endDate || $endDate < $startDate) {
                return [
                    'success' => false,
                    'message' => 'Tanggal selesai tidak valid atau lebih awal dari tanggal mulai.'
                ];
            }
        }

        $schedule = $this->scheduleModel->findById($scheduleId);

        if (!$schedule || $schedule['status'] !== 'active') {
            return [
                'success' => false,
                'message' => 'Jadwal tidak ditemukan atau tidak aktif.'
            ];
        }

        // Validasi anggota aktif dan sesuai program
        $availableMembers = $this->memberScheduleModel
            ->getAvailableMembers($scheduleId);

        $validMemberIds = array_map(
            'intval',
            array_column($availableMembers, 'id')
        );

        if (!in_array((int) $memberId, $validMemberIds, true)) {
            return [
                'success' => false,
                'message' => 'Anggota tidak aktif atau tidak sesuai dengan program jadwal.'
            ];
        }

        // Periksa bentrok hanya untuk anggota yang sama
        $conflict = $this->memberScheduleModel->hasConflictingSchedule(
            (int) $memberId,
            (int) $schedule['day_of_week'],
            $startDate,
            $endDate !== '' ? $endDate : null
        );

        if ($conflict) {
            return [
                'success' => false,
                'message' => 'Anggota sudah memiliki jadwal lain pada hari yang sama dalam periode tersebut.'
            ];
        }

        try {
            $success = $this->memberScheduleModel->create([
                'member_id' => $memberId,
                'schedule_id' => $scheduleId,
                'start_date' => $startDate,
                'end_date' => $endDate
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Anggota berhasil ditempatkan pada jadwal latihan.'
                    : 'Penempatan anggota gagal disimpan.'
            ];

        } catch (Throwable $e) {
            error_log('Member schedule store error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan penempatan.'
            ];
        }
    }


    // Mengubah status penempatan
    public function updateStatus(int $id, string $status): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Data penempatan tidak ditemukan.'
            ];
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            return [
                'success' => false,
                'message' => 'Status penempatan tidak valid.'
            ];
        }

        try {
            $success = $this->memberScheduleModel
                ->updateStatus($id, $status);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Status penempatan berhasil diperbarui.'
                    : 'Status penempatan gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('Member schedule status error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui status.'
            ];
        }
    }

    // Menghapus penempatan
    public function delete(int $id): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Data penempatan tidak ditemukan.'
            ];
        }

        try {
            $success = $this->memberScheduleModel->delete($id);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Penempatan anggota berhasil dihapus.'
                    : 'Penempatan anggota gagal dihapus.'
            ];

        } catch (Throwable $e) {
            error_log('Member schedule delete error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus penempatan.'
            ];
        }
    }


    // Memperbarui penempatan anggota
    
    // Memperbarui penempatan anggota
    public function update(int $id, array $data): array
    {
        $existing = $this->show($id);

        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Data penempatan tidak ditemukan.'
            ];
        }

        $memberId = filter_var(
            $data['member_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $scheduleId = filter_var(
            $data['schedule_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startDate = trim($data['start_date'] ?? '');
        $endDate = trim($data['end_date'] ?? '');

        if (!$memberId || $memberId < 1) {
            return ['success' => false, 'message' => 'Anggota wajib dipilih.'];
        }

        if (!$scheduleId || $scheduleId < 1) {
            return ['success' => false, 'message' => 'Jadwal latihan wajib dipilih.'];
        }

        $start = DateTime::createFromFormat('!Y-m-d', $startDate);

        if (!$start || $start->format('Y-m-d') !== $startDate) {
            return ['success' => false, 'message' => 'Tanggal mulai tidak valid.'];
        }

        if ($endDate !== '') {
            $end = DateTime::createFromFormat('!Y-m-d', $endDate);

            if (!$end || $end->format('Y-m-d') !== $endDate || $endDate < $startDate) {
                return [
                    'success' => false,
                    'message' => 'Tanggal selesai tidak valid atau lebih awal dari tanggal mulai.'
                ];
            }
        }

        $schedule = $this->scheduleModel->findById($scheduleId);

        if (!$schedule || $schedule['status'] !== 'active') {
            return [
                'success' => false,
                'message' => 'Jadwal tidak ditemukan atau tidak aktif.'
            ];
        }

        // Validasi anggota aktif dan sesuai program
        $availableMembers = $this->memberScheduleModel
            ->getAvailableMembers($scheduleId);

        $validMemberIds = array_map(
            'intval',
            array_column($availableMembers, 'id')
        );

        if (!in_array((int) $memberId, $validMemberIds, true)) {
            return [
                'success' => false,
                'message' => 'Anggota tidak aktif atau tidak sesuai dengan program jadwal.'
            ];
        }

        // Abaikan data penempatan yang sedang diedit
        $conflict = $this->memberScheduleModel->hasConflictingSchedule(
            (int) $memberId,
            (int) $schedule['day_of_week'],
            $startDate,
            $endDate !== '' ? $endDate : null,
            $id
        );

        if ($conflict) {
            return [
                'success' => false,
                'message' => 'Anggota sudah memiliki jadwal lain pada hari yang sama dalam periode tersebut.'
            ];
        }

        try {
            $success = $this->memberScheduleModel->update($id, [
                'member_id' => $memberId,
                'schedule_id' => $scheduleId,
                'start_date' => $startDate,
                'end_date' => $endDate
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Penempatan anggota berhasil diperbarui.'
                    : 'Penempatan anggota gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('Member schedule update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui penempatan.'
            ];
        }
    }


}
