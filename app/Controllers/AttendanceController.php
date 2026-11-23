<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/Attendance.php';
require_once APP_ROOT . '/app/Models/TrainingSession.php';

class AttendanceController
{
    private PDO $db;
    private Attendance $attendanceModel;
    private TrainingSession $sessionModel;

    private const ALLOWED_ROLES = [
        'admin',
        'management',
        'coach'
    ];

    private const ATTENDANCE_STATUSES = [
        'present',
        'absent',
        'sick',
        'permission'
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->attendanceModel = new Attendance($db);
        $this->sessionModel = new TrainingSession($db);
    }

    /**
     * Memastikan pengguna memiliki role yang diperbolehkan.
     */
    private function authorize(): array
    {
        requireAuth();

        $user = currentUser();

        if (
            !$user ||
            !isset($user['role']) ||
            !in_array($user['role'], self::ALLOWED_ROLES, true)
        ) {
            http_response_code(403);
            require __DIR__ . '/../Views/errors/403.php';
            exit;
        }

        return $user;
    }

    /**
     * Memastikan sesi boleh diakses oleh pengguna.
     */
    private function authorizeSession(int $sessionId, array $user): array
    {
        $session = $this->attendanceModel->getSessionDetail($sessionId);

        if (!$session) {
            http_response_code(404);
            exit('Sesi latihan tidak ditemukan.');
        }

        if ($user['role'] === 'coach') {
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM coach_assignments ca
                INNER JOIN coaches c ON c.id = ca.coach_id
                WHERE ca.training_session_id = :session_id
                  AND c.user_id = :user_id
            ");

            $stmt->execute([
                'session_id' => $sessionId,
                'user_id' => $user['id']
            ]);

            if ((int) $stmt->fetchColumn() === 0) {
                http_response_code(403);
                require __DIR__ . '/../Views/errors/403.php';
                exit;
            }
        }

        return $session;
    }

    /**
     * Halaman daftar sesi latihan.
     */
    public function index(): array
    {
        $user = $this->authorize();

        if ($user['role'] === 'coach') {
            return [
                'user' => $user,
                'sessions' => $this->attendanceModel->getSessionsByCoach(
                    (int) $user['id']
                )
            ];
        }

        return [
            'user' => $user,
            'sessions' => $this->attendanceModel->getAllSessions()
        ];
    }

    /**
     * Detail sesi dan daftar anggota untuk absensi.
     */
    public function show(int $sessionId): array
    {
        $user = $this->authorize();

        $session = $this->authorizeSession($sessionId, $user);

        if ($session['session_status'] === 'cancelled') {
            http_response_code(403);
            exit('Sesi latihan dibatalkan. Absensi tidak dapat dilakukan.');
        }

        $members = $this->sessionModel->getMembersBySession($sessionId);

        $attendance = $this->attendanceModel->getBySession($sessionId);

        return [
            'user' => $user,
            'session' => $session,
            'members' => $members,
            'attendance' => $attendance
        ];
    }

    /**
     * Menyimpan absensi anggota.
     */
    public function store(int $sessionId): bool
    {
        $user = $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method tidak diperbolehkan.');
        }

        $session = $this->authorizeSession($sessionId, $user);

        if ($session['session_status'] === 'cancelled') {
            http_response_code(403);
            exit('Sesi latihan dibatalkan.');
        }

        if (!isset($_POST['attendance']) || !is_array($_POST['attendance'])) {
            throw new InvalidArgumentException(
                'Data absensi tidak ditemukan.'
            );
        }

        $members = $this->sessionModel->getMembersBySession($sessionId);

        $validMemberIds = [];

        foreach ($members as $member) {
            $validMemberIds[] = (int) $member['member_id'];
        }

        $attendanceData = [];

        foreach ($_POST['attendance'] as $memberId => $data) {
            $memberId = filter_var(
                $memberId,
                FILTER_VALIDATE_INT
            );

            if (
                !$memberId ||
                !in_array((int) $memberId, $validMemberIds, true) ||
                !is_array($data)
            ) {
                throw new InvalidArgumentException(
                    'Data anggota tidak valid.'
                );
            }

            $status = $data['status'] ?? '';

            if (!in_array($status, self::ATTENDANCE_STATUSES, true)) {
                throw new InvalidArgumentException(
                    'Status absensi tidak valid.'
                );
            }

            $notes = trim((string) ($data['notes'] ?? ''));

            if (mb_strlen($notes) > 1000) {
                throw new InvalidArgumentException(
                    'Catatan maksimal 1000 karakter.'
                );
            }

            $attendanceData[(int) $memberId] = [
                'status' => $status,
                'notes' => $notes
            ];
        }

        if (empty($attendanceData)) {
            throw new InvalidArgumentException(
                'Belum ada data absensi yang diisi.'
            );
        }

        return $this->attendanceModel->saveMany(
            $sessionId,
            (int) $user['id'],
            $attendanceData
        );
    }
}
