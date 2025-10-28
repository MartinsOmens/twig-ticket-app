<?php

namespace Martins\TwigTicketly\Controllers;

class TicketController extends BaseController
{
    // Default tickets for initial load
    protected static $defaultTickets = [
        [
            'id' => 1,
            'title' => 'Login Issue',
            'description' => 'Users are reporting issues logging into the application',
            'status' => 'open',
            'priority' => 'high',
            'created_at' => '2023-10-24',
            'user_id' => 1,
            'assignee' => 'John Doe'
        ],
        [
            'id' => 2,
            'title' => 'Payment Failed',
            'description' => 'Payment transactions are failing for some users',
            'status' => 'closed',
            'priority' => 'critical',
            'created_at' => '2023-10-23',
            'user_id' => 1,
            'assignee' => 'Jane Smith'
        ],
        [
            'id' => 3,
            'title' => 'Email Notifications',
            'description' => 'Email notifications are delayed by several hours',
            'status' => 'in-progress',
            'priority' => 'medium',
            'created_at' => '2023-10-22',
            'user_id' => 2,
            'assignee' => 'John Doe'
        ],
        [
            'id' => 4,
            'title' => 'Mobile App Crash',
            'description' => 'Mobile app crashes when uploading images',
            'status' => 'open',
            'priority' => 'high',
            'created_at' => '2023-10-21',
            'user_id' => 1,
            'assignee' => 'Jane Smith'
        ]
    ];

    // Get a reference to the tickets stored in session
    protected static function &getTicketsStorage()
    {
        if (!isset($_SESSION['tickets'])) {
            $_SESSION['tickets'] = self::$defaultTickets;
        }
        return $_SESSION['tickets'];
    }

    // List tickets for authenticated user
    public function index()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tickets = self::getAllTickets();
        $userTickets = array_filter($tickets, fn($t) => $t['user_id'] === $userId);

        $this->render('pages/tickets.twig', [
            'tickets' => array_values($userTickets)
        ]);
    }

    // Create a new ticket
    public function create()
    {
        $this->requireAuth();

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';

        if (!$title || !$description) {
            if ($this->isAjax()) {
                $this->json(['error' => 'Title and description are required'], 400);
            } else {
                $this->render('pages/tickets.twig', ['error' => 'Title and description are required']);
            }
            return;
        }

        $tickets =& self::getTicketsStorage();
        $newTicket = [
            'id' => count($tickets) + 1,
            'title' => $title,
            'description' => $description,
            'status' => 'open',
            'priority' => $priority,
            'created_at' => date('Y-m-d'),
            'user_id' => $_SESSION['user_id'],
            'assignee' => 'Unassigned'
        ];

        $tickets[] = $newTicket;

        if ($this->isAjax()) {
            $this->json(['success' => true, 'ticket' => $newTicket]);
        } else {
            $this->redirect('/tickets');
        }
    }

    // Update ticket status
    public function update($vars)
    {
        $this->requireAuth();
        $ticketId = (int)($vars['id'] ?? 0);
        $status = $_POST['status'] ?? null;

        if (!$status) {
            $this->json(['error' => 'Status is required'], 400);
        }

        $userId = $_SESSION['user_id'];
        $tickets =& self::getTicketsStorage();
        $updated = false;

        foreach ($tickets as &$ticket) {
            if ($ticket['id'] === $ticketId && $ticket['user_id'] === $userId) {
                $ticket['status'] = $status;
                $updated = true;
                break;
            }
        }

        if ($updated) {
            $this->json(['success' => true]);
        } else {
            $this->json(['error' => 'Ticket not found'], 404);
        }
    }

    // Delete ticket
    public function delete($vars)
    {
        $this->requireAuth();
        $ticketId = (int)($vars['id'] ?? 0);
        $userId = $_SESSION['user_id'];

        $tickets =& self::getTicketsStorage();
        $originalCount = count($tickets);

        // Remove ticket and re-index array
        $tickets = array_values(array_filter($tickets, fn($t) => !($t['id'] === $ticketId && $t['user_id'] === $userId)));

        $deletedCount = $originalCount - count($tickets);

        if ($this->isAjax()) {
            if ($deletedCount) {
                $this->json(['success' => true]);
            } else {
                $this->json(['error' => 'Ticket not found'], 404);
            }
        } else {
            $this->redirect('/tickets');
        }
    }

    // Static getter for all tickets (session-based)
    public static function getAllTickets()
    {
        $tickets =& self::getTicketsStorage();
        return $tickets;
    }

    // Static helper for dashboard stats
    public static function getDashboardStatsStatic($userId)
    {
        $tickets = self::getAllTickets();
        $userTickets = array_filter($tickets, fn($t) => $t['user_id'] === $userId);

        return [
            'total_tickets' => count($userTickets),
            'open_tickets' => count(array_filter($userTickets, fn($t) => $t['status'] === 'open')),
            'in_progress_tickets' => count(array_filter($userTickets, fn($t) => $t['status'] === 'in-progress')),
            'closed_tickets' => count(array_filter($userTickets, fn($t) => $t['status'] === 'closed')),
            'high_priority_tickets' => count(array_filter($userTickets, fn($t) => $t['priority'] === 'high' && $t['status'] !== 'closed'))
        ];
    }

    // AJAX detection helper
    protected function isAjax()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
