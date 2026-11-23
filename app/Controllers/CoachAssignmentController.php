<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/CoachAssignment.php';

class CoachAssignmentController
{
    private CoachAssignment $assignmentModel;

    public function __construct(PDO $db)
    {
        $this->assignmentModel = new CoachAssignment($db);
    }

    // Menampilkan seluruh penugasan
    public function index(): array
    {
        return $this->assignmentModel->getAll();
    }

    // Mengambil detail penugasan
    public function show(int $id): ?array
    {
        return $this->assignmentModel->findById($id);
    }

    // Mengambil penugasan berdasarkan sesi
    public function getBySession(int $sessionId): array
    {
        return $this->assignmentModel->getBySession($sessionId);
    }

    // Mengambil daftar pelatih aktif
    public function getActiveCoaches(): array
    {
        return $this->assignmentModel->getActiveCoaches();
    }

    // Mengambil sesi yang dapat menerima penugasan
    public function getAvailableSessions(): array
    {
        return $this->assignmentModel->getAvailableSessions();
    }

    // Menambahkan penugasan pelatih
    public function store(array $data): array
    {
        $sessionId = filter_var(
            $data['training_session_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $coachId = filter_var(
            $data['coach_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $notes = trim($data['assignment_notes'] ?? '');

        if (!$sessionId || $sessionId < 1) {
            return [
                'success' => false,
                'message' => 'Sesi latihan wajib dipilih.'
            ];
        }

        if (!$coachId || $coachId < 1) {
            return [
                'success' => false,
                'message' => 'Pelatih wajib dipilih.'
            ];
        }

        if (strlen($notes) > 5000) {
            return [
                'success' => false,
                'message' => 'Catatan penugasan terlalu panjang.'
            ];
        }

        // Pastikan sesi masih tersedia
        $availableSessions = $this->getAvailableSessions();

        $validSessionIds = array_map(
            'intval',
            array_column($availableSessions, 'id')
        );

        if (!in_array($sessionId, $validSessionIds, true)) {
            return [
                'success' => false,
                'message' => 'Sesi tidak ditemukan, sudah selesai, atau dibatalkan.'
            ];
        }

        // Pastikan pelatih aktif
        $coaches = $this->getActiveCoaches();

        $validCoachIds = array_map(
            'intval',
            array_column($coaches, 'id')
        );

        if (!in_array($coachId, $validCoachIds, true)) {
            return [
                'success' => false,
                'message' => 'Pelatih tidak ditemukan atau tidak aktif.'
            ];
        }

        // Pastikan satu sesi hanya memiliki satu pelatih
        if ($this->assignmentModel->exists($sessionId)) {
            return [
                'success' => false,
                'message' => 'Sesi latihan ini sudah memiliki pelatih.'
            ];
        }

        try {
            $success = $this->assignmentModel->create([
                'training_session_id' => $sessionId,
                'coach_id' => $coachId,
                'assignment_notes' => $notes
            ]);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Pelatih berhasil ditugaskan.'
                    : 'Penugasan pelatih gagal disimpan.'
            ];

        } catch (PDOException $e) {
            error_log('Coach assignment store error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Penugasan gagal disimpan. Periksa kembali data sesi dan pelatih.'
            ];

        } catch (Throwable $e) {
            error_log('Coach assignment error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan penugasan.'
            ];
        }
    }

    // Menghapus penugasan
    public function delete(int $id): array
    {
        if (!$this->show($id)) {
            return [
                'success' => false,
                'message' => 'Data penugasan tidak ditemukan.'
            ];
        }

        try {
            $success = $this->assignmentModel->delete($id);

            return [
                'success' => $success,
                'message' => $success
                    ? 'Penugasan pelatih berhasil dihapus.'
                    : 'Penugasan pelatih gagal dihapus.'
            ];

        } catch (Throwable $e) {
            error_log('Coach assignment delete error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus penugasan.'
            ];
        }
    }
}
