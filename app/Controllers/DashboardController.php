<?php

declare(strict_types=1);

require_once APP_ROOT . '/app/Models/Dashboard.php';

class DashboardController
{
    private Dashboard $dashboardModel;

    public function __construct(PDO $db)
    {
        $this->dashboardModel = new Dashboard($db);
    }

    public function index(array $user): array
    {
        $role = $user['role'] ?? '';
        $userId = (int) ($user['id'] ?? 0);

        if ($role === 'admin') {
            return [
                'stats' => $this->dashboardModel->getAdminStats(),
                'sessions' => $this->dashboardModel->getTodaySessions(),
            ];
        }

        if ($role === 'management') {
            return [
                'stats' => $this->dashboardModel->getManagementStats(),
                'sessions' => $this->dashboardModel->getTodaySessions(),
            ];
        }

        if ($role === 'coach') {
            $coachId = $this->dashboardModel->getCoachId($userId);

            if (!$coachId) {
                return [
                    'stats' => [
                        'today_sessions' => 0,
                        'upcoming_sessions' => 0,
                        'total_attendance' => 0,
                    ],
                    'sessions' => [],
                    'coach_not_linked' => true,
                ];
            }

            return [
                'stats' => $this->dashboardModel->getCoachStats($coachId),
                'sessions' => $this->dashboardModel
                    ->getTodaySessionsForCoach($coachId),
                'coach_not_linked' => false,
            ];
        }

        throw new RuntimeException('Role dashboard tidak valid.');
    }
}
