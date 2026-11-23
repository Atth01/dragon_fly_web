<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/TrainingSession.php';

class TrainingSessionController
{
    private TrainingSession $sessionModel;

    public function __construct(PDO $db)
    {
        $this->sessionModel = new TrainingSession($db);
    }

    // Menampilkan seluruh sesi latihan
    public function index(): array
    {
        return $this->sessionModel->getAll();
    }

    // Mengambil detail sesi latihan
    public function show(int $id): ?array
    {
        return $this->sessionModel->findById($id);
    }


    // Mengambil anggota yang terdaftar pada sesi latihan
    public function getMembersBySession(int $sessionId): array
    {
        // Pastikan sesi tersedia
        if (!$this->show($sessionId)) {
            return [];
        }

        return $this->sessionModel->getMembersBySession($sessionId);
    }


    // Mengambil jadwal rutin aktif
    public function getActiveSchedules(): array
    {
        return $this->sessionModel->getActiveSchedules();
    }

    // Validasi data sesi latihan
    private function validate(array $data): array
    {
        $errors = [];

        $scheduleId = filter_var(
            $data['schedule_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $sessionDate = trim($data['session_date'] ?? '');
        $startTime = trim($data['start_time'] ?? '');
        $endTime = trim($data['end_time'] ?? '');
        $status = $data['status'] ?? 'planned';
        $notes = trim($data['notes'] ?? '');

        // Validasi jadwal
        $schedules = $this->getActiveSchedules();

        $schedule = null;

        foreach ($schedules as $item) {
            if ((int) $item['id'] === (int) $scheduleId) {
                $schedule = $item;
                break;
            }
        }

        if (!$scheduleId || !$schedule) {
            $errors[] = 'Jadwal latihan tidak valid atau tidak aktif.';
        }

        // Validasi tanggal
        $date = DateTime::createFromFormat('!Y-m-d', $sessionDate);

        if (!$date || $date->format('Y-m-d') !== $sessionDate) {
            $errors[] = 'Tanggal sesi latihan tidak valid.';
        } elseif ($schedule) {
            // Pastikan tanggal sesuai dengan hari jadwal rutin
            $dayOfWeek = (int) $date->format('N');

            if ($dayOfWeek !== (int) $schedule['day_of_week']) {
                $errors[] = 'Tanggal yang dipilih tidak sesuai dengan hari jadwal rutin.';
            }
        }

        // Validasi jam
        $timePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/';

        if (!preg_match($timePattern, $startTime)) {
            $errors[] = 'Jam mulai tidak valid.';
        }

        if (!preg_match($timePattern, $endTime)) {
            $errors[] = 'Jam selesai tidak valid.';
        }

        if (
            preg_match($timePattern, $startTime) &&
            preg_match($timePattern, $endTime) &&
            strtotime($endTime) <= strtotime($startTime)
        ) {
            $errors[] = 'Jam selesai harus lebih besar dari jam mulai.';
        }

        // Validasi status
        if (!in_array($status, ['planned', 'completed', 'cancelled'], true)) {
            $errors[] = 'Status sesi latihan tidak valid.';
        }

        if (strlen($notes) > 10000) {
            $errors[] = 'Catatan terlalu panjang.';
        }

        return $errors;
    }

    // Menambahkan sesi latihan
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
            $success = $this->sessionModel->create([
                'schedule_id' => (int) $data['schedule_id'],
                'session_date' => trim($data['session_date']),
                'start_time' => trim($data['start_time']),
                'end_time' => trim($data['end_time']),
                'status' => $data['status'],
                'notes' => trim($data['notes'] ?? '')
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Sesi latihan berhasil ditambahkan.'
                    : 'Sesi latihan gagal ditambahkan.'
            ];

        } catch (Throwable $e) {
            error_log('Training session store error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan sesi latihan.'
            ];
        }
    }

    // Memperbarui sesi latihan
    public function update(int $id, array $data): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Sesi latihan tidak ditemukan.'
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
            $success = $this->sessionModel->update($id, [
                'schedule_id' => (int) $data['schedule_id'],
                'session_date' => trim($data['session_date']),
                'start_time' => trim($data['start_time']),
                'end_time' => trim($data['end_time']),
                'status' => $data['status'],
                'notes' => trim($data['notes'] ?? '')
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Sesi latihan berhasil diperbarui.'
                    : 'Sesi latihan gagal diperbarui.'
            ];

        } catch (Throwable $e) {
            error_log('Training session update error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui sesi latihan.'
            ];
        }
    }
}
