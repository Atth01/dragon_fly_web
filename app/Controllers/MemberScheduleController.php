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

    // Menampilkan penempatan anggota dengan filter dan pagination
    public function index(
        string $tab = 'active',
        string $search = '',
        int $programId = 0,
        int $page = 1,
        int $perPage = 10
    ): array {
        return $this->memberScheduleModel->getPaginated(
            $tab,
            $search,
            $programId,
            $page,
            $perPage
        );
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

    // Soft delete penempatan anggota
    public function delete(int $id, int $deletedBy): array
    {
        if ($deletedBy < 1) {
            return [
                'success' => false,
                'message' => 'Identitas admin tidak valid.'
            ];
        }

        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Data penempatan tidak ditemukan.'
            ];
        }

        try {
            $success = $this->memberScheduleModel->delete($id, $deletedBy);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Penempatan anggota berhasil dipindahkan ke arsip.'
                    : 'Penempatan anggota gagal dihapus.'
            ];

        } catch (Throwable $e) {
            error_log('Member schedule delete error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengarsipkan penempatan.'
            ];
        }
    }

    // Mengambil seluruh penempatan yang sudah dihapus
    public function getDeleted(): array
    {
        return $this->memberScheduleModel->getDeleted();
    }

    
    // Memulihkan penempatan anggota
    public function restore(int $id): array
    {
        // Cari data di dalam arsip
        $deletedPlacements = $this->memberScheduleModel->getDeleted();

        $placement = null;

        foreach ($deletedPlacements as $item) {
            if ((int) $item['id'] === $id) {
                $placement = $item;
                break;
            }
        }

        if (!$placement) {
            return [
                'success' => false,
                'message' => 'Data arsip tidak ditemukan.'
            ];
        }

        // Tentukan apakah penempatan termasuk data historis
        $today = date('Y-m-d');

        $isHistory =
            $placement['status'] === 'inactive' ||
            (
                !empty($placement['end_date']) &&
                $placement['end_date'] < $today
            );

        // Ambil informasi jadwal
        $schedule = $this->scheduleModel->findById(
            (int) $placement['schedule_id']
        );

        if (!$schedule) {
            return [
                'success' => false,
                'message' => 'Data jadwal tidak ditemukan.'
            ];
        }

        // Validasi hanya untuk penempatan aktif atau yang akan berjalan
        if (!$isHistory) {

            // Jadwal harus aktif
            if ($schedule['status'] !== 'active') {
                return [
                    'success' => false,
                    'message' => 'Jadwal sudah tidak aktif. Penempatan tidak dapat dipulihkan sebagai penempatan aktif.'
                ];
            }

            // Anggota harus aktif dan sesuai program
            $availableMembers = $this->memberScheduleModel
                ->getAvailableMembers((int) $placement['schedule_id']);

            $validMemberIds = array_map(
                'intval',
                array_column($availableMembers, 'id')
            );

            if (!in_array((int) $placement['member_id'], $validMemberIds, true)) {
                return [
                    'success' => false,
                    'message' => 'Anggota tidak aktif atau tidak sesuai dengan program jadwal.'
                ];
            }

            // Periksa bentrok jadwal
            $conflict = $this->memberScheduleModel->hasConflictingSchedule(
                (int) $placement['member_id'],
                (int) $schedule['day_of_week'],
                $placement['start_date'],
                $placement['end_date'],
                $id
            );

            if ($conflict) {
                return [
                    'success' => false,
                    'message' => 'Penempatan tidak dapat dipulihkan karena berbenturan dengan jadwal anggota lainnya.'
                ];
            }
        }

        // Pulihkan data
        try {
            $success = $this->memberScheduleModel->restore($id);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Penempatan anggota berhasil dipulihkan.'
                    : 'Penempatan anggota gagal dipulihkan.'
            ];

        } catch (Throwable $e) {
            error_log('Member schedule restore error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memulihkan penempatan.'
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
