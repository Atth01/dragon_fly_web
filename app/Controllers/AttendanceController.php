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

        if ($session['session_status'] !== 'planned') {
            http_response_code(403);
            exit('Absensi tidak dapat diubah karena sesi bukan berstatus planned.');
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

        // Hilangkan ID anggota yang duplikat.
        $validMemberIds = array_values(
            array_unique($validMemberIds)
        );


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

        if (count($attendanceData) !== count($validMemberIds)) {
            throw new InvalidArgumentException(
                'Data absensi harus mencakup seluruh anggota yang terdaftar pada sesi ini.'
            );
        }

        return $this->attendanceModel->saveMany(
            $sessionId,
            (int) $user['id'],
            $attendanceData
        );
    }

    /**
     * Memproses absensi melalui QR Code.
     */
    public function scan(int $sessionId): array
    {
        $user = $this->authorize();

        if ($user['role'] !== 'coach') {
            http_response_code(403);

            return [
                'success' => false,
                'message' => 'Hanya pelatih yang dapat melakukan absensi melalui QR.'
            ];
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);

            return [
                'success' => false,
                'message' => 'Method tidak diperbolehkan.'
            ];
        }

        // Pastikan pengguna memiliki akses ke sesi.
        $session = $this->authorizeSession($sessionId, $user);

        if ($session['session_status'] !== 'planned') {
            http_response_code(403);

            return [
                'success' => false,
                'message' => 'Sesi sudah tidak menerima absensi.'
            ];
        }

        // Ambil token QR.
        $token = trim((string) ($_POST['qr_token'] ?? ''));

        // Token dibuat menggunakan bin2hex(random_bytes(32)).
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            http_response_code(422);

            return [
                'success' => false,
                'message' => 'QR Code tidak valid.'
            ];
        }

        // Cari anggota berdasarkan token, bukan ID dari browser.
        $member = $this->attendanceModel->getMemberByQrToken($token);

        if (!$member) {
            http_response_code(404);

            return [
                'success' => false,
                'message' => 'QR Code tidak terdaftar.'
            ];
        }

        if ($member['status'] !== 'active') {
            http_response_code(422);

            return [
                'success' => false,
                'message' => 'Anggota sudah tidak aktif.'
            ];
        }

        $memberId = (int) $member['member_id'];

        // Pastikan anggota memang terdaftar pada sesi ini.
        $members = $this->sessionModel->getMembersBySession($sessionId);

        $isEligible = false;

        foreach ($members as $eligibleMember) {
            if ((int) $eligibleMember['member_id'] === $memberId) {
                $isEligible = true;
                break;
            }
        }

        if (!$isEligible) {
            http_response_code(422);

            return [
                'success' => false,
                'message' => 'Anggota tidak terdaftar pada sesi latihan ini.',
                'member_name' => $member['member_name']
            ];
        }

        // Simpan kehadiran tanpa menimpa catatan sebelumnya.
        $result = $this->attendanceModel->recordQrAttendance(
            $sessionId,
            $memberId,
            (int) $user['id']
        );

        if ($result === 'already_recorded') {
            return [
                'success' => false,
                'already_recorded' => true,
                'message' => 'Absensi anggota sudah tercatat sebelumnya.',
                'member_id' => $memberId,
                'member_name' => $member['member_name']
            ];
        }

        return [
            'success' => true,
            'message' => 'Absensi berhasil dicatat.',
            'member_id' => $memberId,
            'member_name' => $member['member_name'],
            'status' => 'present'
        ];
    }

    /**
 * Menyelesaikan sesi latihan.
 * Hanya coach yang ditugaskan pada sesi tersebut yang boleh melakukannya.
    */
    public function complete(int $sessionId): array
    {
        $user = $this->authorize();

        if ($user['role'] !== 'coach') {
            http_response_code(403);
            require __DIR__ . '/../Views/errors/403.php';
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method tidak diperbolehkan.');
        }

        // Memastikan coach memang ditugaskan pada sesi ini.
        $session = $this->authorizeSession($sessionId, $user);

        if ($session['session_status'] !== 'planned') {
            throw new RuntimeException(
                'Sesi ini tidak dapat diselesaikan karena statusnya bukan planned.'
            );
        }

        return $this->attendanceModel->completeSession(
            $sessionId,
            (int) $user['id']
        );
    }

        /**
     * Authorization khusus halaman rekap.
     * Hanya Admin dan Management.
     */
    private function authorizeRecap(): array
    {
        $user = $this->authorize();

        if (!in_array($user['role'], ['admin', 'management'], true)) {
            http_response_code(403);
            require __DIR__ . '/../Views/errors/403.php';
            exit;
        }

        return $user;
    }

    /**
     * Validasi filter tanggal rekap.
     */
    private function validateRecapDate(?string $date): ?string
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        $date = trim($date);

        $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);

        if (
            !$parsedDate ||
            $parsedDate->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Format tanggal filter tidak valid.'
            );
        }

        return $date;
    }

        /**
     * Halaman rekap kehadiran anggota.
     */
   public function recapMembers(): array
    {
        $user = $this->authorizeRecap();

        $memberId = filter_var(
            $_GET['member_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $scheduleId = filter_var(
            $_GET['schedule_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $memberId = $memberId !== false ? (int) $memberId : 0;
        $scheduleId = $scheduleId !== false ? (int) $scheduleId : 0;

        $dateFrom = $this->validateRecapDate(
            $_GET['date_from'] ?? null
        );

        $dateTo = $this->validateRecapDate(
            $_GET['date_to'] ?? null
        );

        if (
            $dateFrom !== null &&
            $dateTo !== null &&
            $dateFrom > $dateTo
        ) {
            throw new InvalidArgumentException(
                'Tanggal mulai tidak boleh melebihi tanggal akhir.'
            );
        }

        return [
            'user' => $user,

            // Dropdown anggota
            'memberList' => $this->attendanceModel->getMembersForRecap(),

            // Dropdown program
            'schedules' => $this->attendanceModel->getRecapSchedules(0),

            // Data rekap
            'members' => $this->attendanceModel->getRecapMembers(
                0,
                $scheduleId,
                $dateFrom,
                $dateTo,
                $memberId
            ),

            'filters' => [
                'member_id' => $memberId,
                'schedule_id' => $scheduleId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]
        ];
    }

        /**
     * Halaman rekap kehadiran per pertemuan.
     */
    public function recapSessions(): array
    {
        $user = $this->authorizeRecap();

        $coachId = filter_var(
            $_GET['coach_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $scheduleId = filter_var(
            $_GET['schedule_id'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $coachId = $coachId !== false ? (int) $coachId : 0;
        $scheduleId = $scheduleId !== false ? (int) $scheduleId : 0;

        $dateFrom = $this->validateRecapDate(
            $_GET['date_from'] ?? null
        );

        $dateTo = $this->validateRecapDate(
            $_GET['date_to'] ?? null
        );

        if (
            $dateFrom !== null &&
            $dateTo !== null &&
            $dateFrom > $dateTo
        ) {
            throw new InvalidArgumentException(
                'Tanggal mulai tidak boleh melebihi tanggal akhir.'
            );
        }

        return [
            'user' => $user,
            'coaches' => $this->attendanceModel->getCoachesForRecap(),
            'schedules' => $this->attendanceModel->getRecapSchedules(
                $coachId
            ),
            'sessions' => $this->attendanceModel->getRecapSessions(
                $coachId,
                $scheduleId,
                $dateFrom,
                $dateTo
            ),
            'filters' => [
                'coach_id' => $coachId,
                'schedule_id' => $scheduleId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]
        ];
    }

    public function exportMembersExcel(): void
    {
        // Ambil data rekap menggunakan filter yang sama dengan halaman rekap
        $data = $this->recapMembers();

        $members = $data['members'] ?? [];
        $filters = $data['filters'] ?? [];

        // =====================================
        // MEMBUAT KETERANGAN FILTER EXCEL
        // =====================================
        $filterDescriptions = [];

        $memberId = (int) ($filters['member_id'] ?? 0);
        $scheduleId = (int) ($filters['schedule_id'] ?? 0);
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        // Filter anggota
        if ($memberId > 0) {
            foreach ($data['memberList'] ?? [] as $member) {
                if ((int) $member['id'] === $memberId) {
                    $filterDescriptions[] = 'Anggota: ' . $member['name'];
                    break;
                }
            }
        } else {
            $filterDescriptions[] = 'Semua Anggota';
        }

        // Filter program
        if ($scheduleId > 0) {
            foreach ($data['schedules'] ?? [] as $schedule) {
                if ((int) $schedule['schedule_id'] === $scheduleId) {
                    $filterDescriptions[] = 'Program: ' . $schedule['program_name'];
                    break;
                }
            }
        }

        // Filter tanggal
        if ($dateFrom) {
            $filterDescriptions[] = 'Dari: ' . date('d-m-Y', strtotime($dateFrom));
        }

        if ($dateTo) {
            $filterDescriptions[] = 'Sampai: ' . date('d-m-Y', strtotime($dateTo));
        }

        $filterText = 'Filter: ' . implode(' | ', $filterDescriptions);

        require_once APP_ROOT . '/vendor/autoload.php';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Rekap Anggota');

        // ==============================
        // JUDUL
        // ==============================
        $sheet->mergeCells('A1:H1');

        $sheet->setCellValue(
            'A1',
            'REKAP KEHADIRAN ANGGOTA DRAGONFLY SWIMMING CLUB'
        );

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
            ],
            'alignment' => [
                'horizontal' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(25);

        // ==============================
        // INFORMASI CETAK DAN FILTER
        // ==============================
        $sheet->mergeCells('A2:H2');

        $sheet->setCellValue(
            'A2',
            'Dicetak pada: ' . date('d-m-Y H:i:s')
        );

        $sheet->mergeCells('A3:H3');

        $filterInformation = [];

        if (!empty($filters['date_from'])) {
            $filterInformation[] = 'Tanggal Mulai: ' .
                date('d-m-Y', strtotime($filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $filterInformation[] = 'Tanggal Akhir: ' .
                date('d-m-Y', strtotime($filters['date_to']));
        }

        $sheet->setCellValue('A3', $filterText);

        // ==============================
        // HEADER TABEL
        // ==============================
        $headers = [
            'No',
            'Nama Anggota',
            'Total Pertemuan',
            'Hadir',
            'Izin',
            'Sakit',
            'Alpa',
            'Persentase Kehadiran',
        ];

        $sheet->fromArray($headers, null, 'A5');

        $sheet->getStyle('A5:H5')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => [
                    'rgb' => 'FFFFFF',
                ],
            ],
            'fill' => [
                'fillType' =>
                    \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => 'FF6700',
                ],
            ],
            'alignment' => [
                'horizontal' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(5)->setRowHeight(25);

        // ==============================
        // DATA ANGGOTA
        // ==============================
        $row = 6;

        foreach ($members as $index => $member) {

            $sheet->setCellValue('A' . $row, $index + 1);

            $sheet->setCellValue(
                'B' . $row,
                $member['member_name'] ?? '-'
            );

            $sheet->setCellValue(
                'C' . $row,
                (int) ($member['total_sessions'] ?? 0)
            );

            $sheet->setCellValue(
                'D' . $row,
                (int) ($member['total_present'] ?? 0)
            );

            $sheet->setCellValue(
                'E' . $row,
                (int) ($member['total_permission'] ?? 0)
            );

            $sheet->setCellValue(
                'F' . $row,
                (int) ($member['total_sick'] ?? 0)
            );

            $sheet->setCellValue(
                'G' . $row,
                (int) ($member['total_absent'] ?? 0)
            );

            $sheet->setCellValue(
                'H' . $row,
                (float) ($member['attendance_percentage'] ?? 0) . '%'
            );

            $row++;
        }

        // ==============================
        // STYLE DATA
        // ==============================
        $lastRow = max(5, $row - 1);

        $sheet->getStyle('A5:H' . $lastRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' =>
                        \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => [
                        'rgb' => 'D9D9D9',
                    ],
                ],
            ],
            'alignment' => [
                'vertical' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Rata tengah kolom nomor
        $sheet->getStyle('A6:A' . $lastRow)
            ->getAlignment()
            ->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );

        // Rata tengah kolom angka
        $sheet->getStyle('C6:H' . $lastRow)
            ->getAlignment()
            ->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );

        // ==============================
        // AUTO WIDTH
        // ==============================
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Freeze header
        $sheet->freezePane('A6');

        // ==============================
        // DOWNLOAD
        // ==============================
        $filename = 'Rekap_Kehadiran_Anggota_' .
            date('Ymd_His') .
            '.xlsx';

        header(
            'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        header(
            'Content-Disposition: attachment; filename="' . $filename . '"'
        );

        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $writer->save('php://output');

        exit;
    }

    public function exportSessionsExcel(): void
    {
        // Ambil data menggunakan filter halaman rekap
        $data = $this->recapSessions();

        $sessions = $data['sessions'] ?? [];
        $filters = $data['filters'] ?? [];

        require_once APP_ROOT . '/vendor/autoload.php';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Rekap Pertemuan');

        // ==============================
        // JUDUL
        // ==============================
        $sheet->mergeCells('A1:L1');

        $sheet->setCellValue(
            'A1',
            'REKAP KEHADIRAN PERTEMUAN DRAGONFLY SWIMMING CLUB'
        );

        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
            ],
            'alignment' => [
                'horizontal' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(28);

        // ==============================
        // INFORMASI LAPORAN
        // ==============================
        $sheet->mergeCells('A2:L2');

        $sheet->setCellValue(
            'A2',
            'Dicetak pada: ' . date('d-m-Y H:i:s')
        );

        $sheet->mergeCells('A3:L3');

        $filterInformation = [];

        if (!empty($filters['date_from'])) {
            $filterInformation[] = 'Tanggal Mulai: ' .
                date('d-m-Y', strtotime($filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $filterInformation[] = 'Tanggal Akhir: ' .
                date('d-m-Y', strtotime($filters['date_to']));
        }

        $sheet->setCellValue(
            'A3',
            !empty($filterInformation)
                ? 'Filter: ' . implode(' | ', $filterInformation)
                : 'Filter: Semua Data'
        );

        // ==============================
        // HEADER TABEL
        // ==============================
        $headers = [
            'No',
            'Tanggal',
            'Program',
            'Pelatih',
            'Waktu',
            'Lokasi',
            'Total Anggota',
            'Hadir',
            'Izin',
            'Sakit',
            'Alpa',
            'Kehadiran',
        ];

        $sheet->fromArray($headers, null, 'A5');

        $sheet->getStyle('A5:L5')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => [
                    'rgb' => 'FFFFFF',
                ],
            ],
            'fill' => [
                'fillType' =>
                    \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => 'FF6700',
                ],
            ],
            'alignment' => [
                'horizontal' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(5)->setRowHeight(25);

        // ==============================
        // DATA PERTEMUAN
        // ==============================
        $row = 6;

        foreach ($sessions as $index => $session) {

            $sessionDate = !empty($session['session_date'])
                ? date('d-m-Y', strtotime($session['session_date']))
                : '-';

            $startTime = !empty($session['start_time'])
                ? date('H:i', strtotime($session['start_time']))
                : '-';

            $endTime = !empty($session['end_time'])
                ? date('H:i', strtotime($session['end_time']))
                : '-';

            $sheet->setCellValue('A' . $row, $index + 1);

            $sheet->setCellValue(
                'B' . $row,
                $sessionDate
            );

            $sheet->setCellValue(
                'C' . $row,
                $session['program_name'] ?? '-'
            );

            $sheet->setCellValue(
                'D' . $row,
                $session['coach_names'] ?? '-'
            );

            $sheet->setCellValue(
                'E' . $row,
                $startTime . ' - ' . $endTime
            );

            $sheet->setCellValue(
                'F' . $row,
                $session['location'] ?? '-'
            );

            $sheet->setCellValue(
                'G' . $row,
                (int) ($session['total_members'] ?? 0)
            );

            $sheet->setCellValue(
                'H' . $row,
                (int) ($session['total_present'] ?? 0)
            );

            $sheet->setCellValue(
                'I' . $row,
                (int) ($session['total_permission'] ?? 0)
            );

            $sheet->setCellValue(
                'J' . $row,
                (int) ($session['total_sick'] ?? 0)
            );

            $sheet->setCellValue(
                'K' . $row,
                (int) ($session['total_absent'] ?? 0)
            );

            $sheet->setCellValue(
                'L' . $row,
                (float) ($session['attendance_percentage'] ?? 0) . '%'
            );

            $row++;
        }

        // ==============================
        // STYLE DATA
        // ==============================
        $lastRow = max(5, $row - 1);

        $sheet->getStyle('A5:L' . $lastRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' =>
                        \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => [
                        'rgb' => 'D9D9D9',
                    ],
                ],
            ],
            'alignment' => [
                'vertical' =>
                    \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Kolom nomor
        $sheet->getStyle('A6:A' . $lastRow)
            ->getAlignment()
            ->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );

        // Kolom angka dan persentase
        $sheet->getStyle('G6:L' . $lastRow)
            ->getAlignment()
            ->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );

        // ==============================
        // AUTO WIDTH
        // ==============================
        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Freeze header
        $sheet->freezePane('A6');

        // ==============================
        // DOWNLOAD
        // ==============================
        $filename = 'Rekap_Kehadiran_Pertemuan_' .
            date('Ymd_His') .
            '.xlsx';

        header(
            'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        header(
            'Content-Disposition: attachment; filename="' . $filename . '"'
        );

        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $writer->save('php://output');

        exit;
    }

    public function exportMembersPdf(): void
    {
        // Ambil data rekap sesuai filter aktif
        $data = $this->recapMembers();

        $members = $data['members'] ?? [];
        $filters = $data['filters'] ?? [];

        require_once APP_ROOT . '/vendor/autoload.php';

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Arial');

        $dompdf = new \Dompdf\Dompdf($options);

        // ==============================
        // INFORMASI FILTER
        // ==============================
        $filterText = [];

        $memberId = (int) ($filters['member_id'] ?? 0);
        $scheduleId = (int) ($filters['schedule_id'] ?? 0);

        // FILTER ANGGOTA
        if ($memberId > 0) {
            $memberName = 'Anggota tidak ditemukan';

            foreach ($data['memberList'] ?? [] as $member) {
                if ((int) $member['id'] === $memberId) {
                    $memberName = $member['name'];
                    break;
                }
            }

            $filterText[] = 'Anggota: ' . $memberName;
        } else {
            $filterText[] = 'Semua Anggota';
        }

        // FILTER PROGRAM / SESI
        if ($scheduleId > 0) {
            $scheduleName = 'Program tidak ditemukan';

            foreach ($data['schedules'] ?? [] as $schedule) {
                if ((int) $schedule['schedule_id'] === $scheduleId) {
                    $scheduleName = $schedule['program_name'];

                    if (!empty($schedule['location'])) {
                        $scheduleName .= ' - ' . $schedule['location'];
                    }

                    break;
                }
            }

            $filterText[] = 'Program: ' . $scheduleName;
        } else {
            $filterText[] = 'Semua Program';
        }

        // FILTER TANGGAL MULAI
        if (!empty($filters['date_from'])) {
            $filterText[] = 'Tanggal Mulai: ' .
                date('d-m-Y', strtotime($filters['date_from']));
        }

        // FILTER TANGGAL AKHIR
        if (!empty($filters['date_to'])) {
            $filterText[] = 'Tanggal Akhir: ' .
                date('d-m-Y', strtotime($filters['date_to']));
        }

        // KETERANGAN FILTER
        $filterDescription = implode(' | ', $filterText);

        // ==============================
        // HTML LAPORAN
        // ==============================
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">

            <style>
                @page {
                    margin: 25px;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 10px;
                    color: #181819;
                }

                .header {
                    text-align: center;
                    margin-bottom: 15px;
                }

                .header h2 {
                    margin: 0 0 5px 0;
                    font-size: 16px;
                }

                .header p {
                    margin: 3px 0;
                    color: #555;
                }

                .filter {
                    margin-bottom: 12px;
                    font-size: 10px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                }

                th {
                    background-color: #FF6700;
                    color: white;
                    padding: 7px 5px;
                    text-align: center;
                    border: 1px solid #ddd;
                }

                td {
                    padding: 6px 5px;
                    border: 1px solid #ddd;
                }

                td.center {
                    text-align: center;
                }

                tbody tr:nth-child(even) {
                    background-color: #f7f7f7;
                }

                .footer {
                    margin-top: 15px;
                    text-align: right;
                    font-size: 9px;
                    color: #777;
                }
            </style>
        </head>

        <body>

            <div class="header">
                <h2>REKAP KEHADIRAN ANGGOTA</h2>
                <h2>DRAGONFLY SWIMMING CLUB</h2>

                <p>
                    Dicetak pada: ' . date('d-m-Y H:i:s') . '
                </p>
            </div>

            <div class="filter">
                <strong>Filter:</strong>
                ' . htmlspecialchars($filterDescription) . '
            </div>

            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="30%">Nama Anggota</th>
                        <th width="12%">Pertemuan</th>
                        <th width="10%">Hadir</th>
                        <th width="10%">Izin</th>
                        <th width="10%">Sakit</th>
                        <th width="10%">Alpa</th>
                        <th width="13%">Kehadiran</th>
                    </tr>
                </thead>

                <tbody>
        ';

        // ==============================
        // DATA ANGGOTA
        // ==============================
        if (empty($members)) {

            $html .= '
                <tr>
                    <td colspan="8" style="text-align:center;">
                        Tidak ada data anggota.
                    </td>
                </tr>
            ';

        } else {

            foreach ($members as $index => $member) {

                $memberName = htmlspecialchars(
                    $member['member_name'] ?? '-',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $totalSessions = (int) (
                    $member['total_sessions'] ?? 0
                );

                $totalPresent = (int) (
                    $member['total_present'] ?? 0
                );

                $totalPermission = (int) (
                    $member['total_permission'] ?? 0
                );

                $totalSick = (int) (
                    $member['total_sick'] ?? 0
                );

                $totalAbsent = (int) (
                    $member['total_absent'] ?? 0
                );

                $percentage = (float) (
                    $member['attendance_percentage'] ?? 0
                );

                $html .= '
                    <tr>
                        <td class="center">' . ($index + 1) . '</td>

                        <td>' . $memberName . '</td>

                        <td class="center">' . $totalSessions . '</td>

                        <td class="center">' . $totalPresent . '</td>

                        <td class="center">' . $totalPermission . '</td>

                        <td class="center">' . $totalSick . '</td>

                        <td class="center">' . $totalAbsent . '</td>

                        <td class="center">' .
                            number_format($percentage, 2) . '%</td>
                    </tr>
                ';
            }
        }

        $html .= '
                </tbody>
            </table>

            <div class="footer">
                DragonFly Swimming Club - Rekap Kehadiran Anggota
            </div>

        </body>
        </html>
        ';

        // ==============================
        // GENERATE PDF
        // ==============================
        $dompdf->loadHtml($html);

        $dompdf->setPaper('A4', 'landscape');

        $dompdf->render();

        // ==============================
        // DOWNLOAD
        // ==============================
        $filename = 'Rekap_Kehadiran_Anggota_' .
            date('Ymd_His') .
            '.pdf';

        $dompdf->stream(
            $filename,
            [
                'Attachment' => true,
            ]
        );

        exit;
    }

    public function exportSessionsPdf(): void
    {
        // Ambil data rekap sesuai filter aktif
        $data = $this->recapSessions();

        $sessions = $data['sessions'] ?? [];
        $filters = $data['filters'] ?? [];

        require_once APP_ROOT . '/vendor/autoload.php';

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Arial');

        $dompdf = new \Dompdf\Dompdf($options);

        // ==============================
        // INFORMASI FILTER
        // ==============================
        $filterText = [];

        if (!empty($filters['date_from'])) {
            $filterText[] = 'Tanggal Mulai: ' .
                date('d-m-Y', strtotime($filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $filterText[] = 'Tanggal Akhir: ' .
                date('d-m-Y', strtotime($filters['date_to']));
        }

        $filterDescription = !empty($filterText)
            ? implode(' | ', $filterText)
            : 'Semua Data';

        // ==============================
        // HTML LAPORAN
        // ==============================
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">

            <style>
                @page {
                    margin: 25px;
                }

                body {
                    font-family: Arial, sans-serif;
                    font-size: 9px;
                    color: #181819;
                }

                .header {
                    text-align: center;
                    margin-bottom: 15px;
                }

                .header h2 {
                    margin: 0 0 5px 0;
                    font-size: 16px;
                }

                .header p {
                    margin: 3px 0;
                    color: #555;
                }

                .filter {
                    margin-bottom: 12px;
                    font-size: 9px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                }

                thead {
                    display: table-header-group;
                }

                tr {
                    page-break-inside: avoid;
                }

                th {
                    background-color: #FF6700;
                    color: white;
                    padding: 6px 4px;
                    text-align: center;
                    border: 1px solid #ddd;
                }

                td {
                    padding: 5px 4px;
                    border: 1px solid #ddd;
                }

                td.center {
                    text-align: center;
                }

                tbody tr:nth-child(even) {
                    background-color: #f7f7f7;
                }

                .footer {
                    margin-top: 15px;
                    text-align: right;
                    font-size: 8px;
                    color: #777;
                }
            </style>
        </head>

        <body>

            <div class="header">
                <h2>REKAP KEHADIRAN PERTEMUAN</h2>
                <h2>DRAGONFLY SWIMMING CLUB</h2>

                <p>
                    Dicetak pada: ' . date('d-m-Y H:i:s') . '
                </p>
            </div>

            <div class="filter">
                <strong>Filter:</strong>
                ' . htmlspecialchars($filterDescription, ENT_QUOTES, 'UTF-8') . '
            </div>

            <table>
                <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th width="10%">Tanggal</th>
                        <th width="16%">Program</th>
                        <th width="16%">Pelatih</th>
                        <th width="11%">Waktu</th>
                        <th width="12%">Lokasi</th>
                        <th width="7%">Anggota</th>
                        <th width="6%">Hadir</th>
                        <th width="5%">Izin</th>
                        <th width="5%">Sakit</th>
                        <th width="5%">Alpa</th>
                        <th width="8%">Kehadiran</th>
                    </tr>
                </thead>

                <tbody>
        ';

        // ==============================
        // DATA PERTEMUAN
        // ==============================
        if (empty($sessions)) {

            $html .= '
                <tr>
                    <td colspan="12" style="text-align:center;">
                        Tidak ada data pertemuan.
                    </td>
                </tr>
            ';

        } else {

            foreach ($sessions as $index => $session) {

                $sessionDate = !empty($session['session_date'])
                    ? date('d-m-Y', strtotime($session['session_date']))
                    : '-';

                $startTime = !empty($session['start_time'])
                    ? date('H:i', strtotime($session['start_time']))
                    : '-';

                $endTime = !empty($session['end_time'])
                    ? date('H:i', strtotime($session['end_time']))
                    : '-';

                $programName = htmlspecialchars(
                    $session['program_name'] ?? '-',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $coachNames = htmlspecialchars(
                    $session['coach_names'] ?? '-',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $location = htmlspecialchars(
                    $session['location'] ?? '-',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $totalMembers = (int) (
                    $session['total_members'] ?? 0
                );

                $totalPresent = (int) (
                    $session['total_present'] ?? 0
                );

                $totalPermission = (int) (
                    $session['total_permission'] ?? 0
                );

                $totalSick = (int) (
                    $session['total_sick'] ?? 0
                );

                $totalAbsent = (int) (
                    $session['total_absent'] ?? 0
                );

                $percentage = (float) (
                    $session['attendance_percentage'] ?? 0
                );

                $html .= '
                    <tr>
                        <td class="center">' . ($index + 1) . '</td>

                        <td class="center">' . $sessionDate . '</td>

                        <td>' . $programName . '</td>

                        <td>' . $coachNames . '</td>

                        <td class="center">
                            ' . $startTime . ' - ' . $endTime . '
                        </td>

                        <td>' . $location . '</td>

                        <td class="center">' . $totalMembers . '</td>

                        <td class="center">' . $totalPresent . '</td>

                        <td class="center">' . $totalPermission . '</td>

                        <td class="center">' . $totalSick . '</td>

                        <td class="center">' . $totalAbsent . '</td>

                        <td class="center">
                            ' . number_format($percentage, 2) . '%
                        </td>
                    </tr>
                ';
            }
        }

        $html .= '
                </tbody>
            </table>

            <div class="footer">
                DragonFly Swimming Club - Rekap Kehadiran Pertemuan
            </div>

        </body>
        </html>
        ';

        // ==============================
        // GENERATE PDF
        // ==============================
        $dompdf->loadHtml($html);

        $dompdf->setPaper('A4', 'landscape');

        $dompdf->render();

        // ==============================
        // DOWNLOAD
        // ==============================
        $filename = 'Rekap_Kehadiran_Pertemuan_' .
            date('Ymd_His') .
            '.pdf';

        $dompdf->stream(
            $filename,
            [
                'Attachment' => true,
            ]
        );

        exit;
    }

}
