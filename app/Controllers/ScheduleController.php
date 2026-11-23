<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/Schedule.php';

class ScheduleController
{
    private Schedule $scheduleModel;

    public function __construct(PDO $db)
    {
        $this->scheduleModel = new Schedule($db);
    }

    // Menampilkan seluruh jadwal
    public function index(): array
    {
        return $this->scheduleModel->getAll();
    }

    // Mengambil detail jadwal
    public function show(int $id): ?array
    {
        return $this->scheduleModel->findById($id);
    }

    // Mengambil program aktif
    public function getActivePrograms(): array
    {
        return $this->scheduleModel->getActivePrograms();
    }

    // Validasi data jadwal
    private function validate(array $data): array
    {
        $errors = [];

        $programId = filter_var(
            $data['program_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $day = filter_var(
            $data['day_of_week'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startTime = trim($data['start_time'] ?? '');
        $endTime = trim($data['end_time'] ?? '');
        $location = trim($data['location'] ?? '');
        $status = $data['status'] ?? 'active';

        if (!$programId || $programId < 1) {
            $errors[] = 'Program latihan wajib dipilih.';
        } else {
            $programs = $this->getActivePrograms();

            $validProgramIds = array_column($programs, 'id');

            if (!in_array($programId, array_map('intval', $validProgramIds), true)) {
                $errors[] = 'Program latihan tidak valid atau tidak aktif.';
            }
        }

        if ($day === false || $day < 1 || $day > 7) {
            $errors[] = 'Hari latihan tidak valid.';
        }

        if (
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $startTime)
        ) {
            $errors[] = 'Jam mulai tidak valid.';
        }

        if (
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $endTime)
        ) {
            $errors[] = 'Jam selesai tidak valid.';
        }

        if (
            preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $startTime) &&
            preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $endTime) &&
            strtotime($endTime) <= strtotime($startTime)
        ) {
            $errors[] = 'Jam selesai harus lebih besar dari jam mulai.';
        }

        if (strlen($location) > 150) {
            $errors[] = 'Lokasi maksimal 150 karakter.';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors[] = 'Status jadwal tidak valid.';
        }

        return $errors;
    }

    // Menambahkan jadwal
    public function store(array $data): array
    {
        $errors = $this->validate($data);

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode(' ', $errors)
            ];
        }

        try {
            $success = $this->scheduleModel->create([
                'program_id' => (int) $data['program_id'],
                'day_of_week' => (int) $data['day_of_week'],
                'start_time' => trim($data['start_time']),
                'end_time' => trim($data['end_time']),
                'location' => trim($data['location'] ?? ''),
                'status' => $data['status']
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Jadwal berhasil ditambahkan.'
                    : 'Jadwal gagal ditambahkan.'
            ];

        } catch (Throwable $e) {
            error_log('Schedule store error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan jadwal.'
            ];
        }
    }

    // Memperbarui jadwal
    public function update(int $id, array $data): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Jadwal tidak ditemukan.'
            ];
        }

        $errors = $this->validate($data);

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode(' ', $errors)
            ];
        }

        try {
            $success = $this->scheduleModel->update($id, [
                'program_id' => (int) $data['program_id'],
                'day_of_week' => (int) $data['day_of_week'],
                'start_time' => trim($data['start_time']),
                'end_time' => trim($data['end_time']),
                'location' => trim($data['location'] ?? ''),
                'status' => $data['status']
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Jadwal berhasil diperbarui.'
                    : 'Jadwal gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('Schedule update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui jadwal.'
            ];
        }
    }

    // Mengubah status jadwal
    public function changeStatus(int $id, string $status): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Jadwal tidak ditemukan.'
            ];
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            return [
                'success' => false,
                'message' => 'Status tidak valid.'
            ];
        }

        try {
            $success = $this->scheduleModel->updateStatus($id, $status);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Status jadwal berhasil diperbarui.'
                    : 'Status jadwal gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('Schedule status error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengubah status.'
            ];
        }
    }

    // Menghapus jadwal
    public function delete(int $id): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Jadwal tidak ditemukan.'
            ];
        }

        try {
            $success = $this->scheduleModel->deleteIfUnused($id);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Jadwal berhasil dihapus.'
                    : 'Jadwal tidak dapat dihapus karena sudah memiliki sesi latihan.'
            ];

        } catch (Throwable $e) {
            error_log('Schedule delete error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus jadwal.'
            ];
        }
    }
}
