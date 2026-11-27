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

    // Mengambil jadwal rutin berdasarkan ID
    public function getScheduleById(int $scheduleId): ?array
    {
        return $this->sessionModel->getScheduleById($scheduleId);
    }

    // Mengubah input tanggal menjadi DateTimeImmutable
    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }

    // Menghasilkan tanggal latihan berdasarkan hari jadwal rutin
    public function generateSessionDates(
        int $scheduleId,
        string $startDate,
        string $endDate
    ): array {
        $schedule = $this->getScheduleById($scheduleId);

        if (!$schedule) {
            throw new InvalidArgumentException(
                'Jadwal latihan tidak ditemukan.'
            );
        }

        if (
            $schedule['status'] !== 'active' ||
            $schedule['program_status'] !== 'active'
        ) {
            throw new InvalidArgumentException(
                'Jadwal atau program sudah tidak aktif.'
            );
        }

        $start = $this->parseDate($startDate);
        $end = $this->parseDate($endDate);

        if (!$start || !$end) {
            throw new InvalidArgumentException(
                'Format tanggal tidak valid.'
            );
        }

        if ($start > $end) {
            throw new InvalidArgumentException(
                'Tanggal mulai tidak boleh melebihi tanggal akhir.'
            );
        }

        // Maksimal rentang 366 hari
        if ((int) $start->diff($end)->days > 366) {
            throw new InvalidArgumentException(
                'Rentang tanggal maksimal 366 hari.'
            );
        }

        $scheduleDay = (int) $schedule['day_of_week'];

        if ($scheduleDay < 1 || $scheduleDay > 7) {
            throw new InvalidArgumentException(
                'Hari pada jadwal rutin tidak valid.'
            );
        }

        $dates = [];

        $current = $start;

        while ($current <= $end) {

            // ISO weekday: Senin = 1, Minggu = 7
            if ((int) $current->format('N') === $scheduleDay) {
                $dates[] = $current->format('Y-m-d');
            }

            $current = $current->modify('+1 day');
        }

        if (empty($dates)) {
            throw new InvalidArgumentException(
                'Tidak ditemukan tanggal latihan yang sesuai dengan hari jadwal dalam rentang tersebut.'
            );
        }

        return $dates;
    }

    // Menyimpan sesi latihan otomatis
    public function store(array $data): array
    {
        $scheduleId = filter_var(
            $data['schedule_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $startDate = trim((string) ($data['start_date'] ?? ''));
        $endDate = trim((string) ($data['end_date'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));

        if (!$scheduleId || $scheduleId < 1) {
            return [
                'success' => false,
                'message' => 'Silakan pilih jadwal latihan.'
            ];
        }

        if (strlen($notes) > 10000) {
            return [
                'success' => false,
                'message' => 'Catatan terlalu panjang.'
            ];
        }

        try {
            $dates = $this->generateSessionDates(
                (int) $scheduleId,
                $startDate,
                $endDate
            );

            $result = $this->sessionModel->createManyForSchedule(
                (int) $scheduleId,
                $dates,
                $notes
            );

            $created = $result['created'];
            $skipped = $result['skipped'];

            if ($created === 0 && $skipped > 0) {
                return [
                    'success' => true,
                    'message' => "Tidak ada sesi baru. {$skipped} tanggal sudah memiliki sesi."
                ];
            }

            return [
                'success' => true,
                'message' => "Berhasil membuat {$created} sesi latihan. {$skipped} tanggal dilewati karena sudah memiliki sesi."
            ];

        } catch (InvalidArgumentException $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];

        } catch (Throwable $e) {
            error_log('Training session store error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat sesi latihan.'
            ];
        }
    }

    // Validasi untuk memperbarui sesi yang sudah ada
    private function validateUpdate(array $data): array
    {
        $errors = [];

        $scheduleId = filter_var(
            $data['schedule_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $sessionDate = trim((string) ($data['session_date'] ?? ''));
        $startTime = trim((string) ($data['start_time'] ?? ''));
        $endTime = trim((string) ($data['end_time'] ?? ''));
        $status = $data['status'] ?? 'planned';
        $notes = trim((string) ($data['notes'] ?? ''));

        $schedule = $scheduleId
            ? $this->getScheduleById((int) $scheduleId)
            : null;

        if (
            !$schedule ||
            $schedule['status'] !== 'active' ||
            $schedule['program_status'] !== 'active'
        ) {
            $errors[] = 'Jadwal latihan tidak valid atau tidak aktif.';
        }

        $date = $this->parseDate($sessionDate);

        if (!$date) {
            $errors[] = 'Tanggal sesi latihan tidak valid.';
        } elseif ($schedule) {
            if ((int) $date->format('N') !== (int) $schedule['day_of_week']) {
                $errors[] = 'Tanggal yang dipilih tidak sesuai dengan hari jadwal rutin.';
            }
        }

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

        if (!in_array($status, ['planned', 'cancelled'], true)) {
            $errors[] = 'Status sesi hanya boleh planned atau cancelled melalui fitur edit.';
        }

        if (strlen($notes) > 10000) {
            $errors[] = 'Catatan terlalu panjang.';
        }

        return $errors;
    }

    // Memperbarui sesi latihan
   // Memperbarui sesi latihan
public function update(int $id, array $data): bool
{
    $errors = $this->validateUpdate($data);

    if (!empty($errors)) {
        throw new InvalidArgumentException(
            implode(' ', $errors)
        );
    }

    $existingSession = $this->show($id);

    if (!$existingSession) {
        throw new RuntimeException(
            'Sesi latihan tidak ditemukan.'
        );
    }

    if ($existingSession['status'] === 'completed') {
        throw new RuntimeException(
            'Sesi yang sudah selesai tidak dapat diubah lagi.'
        );
    }

    return $this->sessionModel->update($id, [
        'schedule_id' => (int) $data['schedule_id'],
        'session_date' => trim($data['session_date']),
        'start_time' => trim($data['start_time']),
        'end_time' => trim($data['end_time']),
        'status' => $data['status'],
        'notes' => trim((string) ($data['notes'] ?? ''))
    ]);
}
}
