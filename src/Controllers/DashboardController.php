<?php

namespace Martins\TwigTicketly\Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];

        // Get dashboard stats from TicketController
        $stats = TicketController::getDashboardStatsStatic($userId);

        // Get recent tickets
        $allTickets = TicketController::getAllTickets();
        $userTickets = array_filter($allTickets, fn($t) => $t['user_id'] === $userId);

        // Sort by newest first and take 5
        usort($userTickets, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
        $recent_tickets = array_slice($userTickets, 0, 5);

        $this->render('pages/dashboard.twig', [
            'stats' => $stats,
            'recent_tickets' => $recent_tickets,
            'user' => [
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email']
            ]
        ]);
    }

    // AJAX endpoint for live stats
    public function getStats()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $stats = TicketController::getDashboardStatsStatic($userId);
        $this->json($stats);
    }

    // AJAX endpoint to get recent tickets (for dynamic dashboard updates)
    public function getRecentTickets()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];

        $allTickets = TicketController::getAllTickets();
        $userTickets = array_filter($allTickets, fn($t) => $t['user_id'] === $userId);

        usort($userTickets, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
        $recentTickets = array_slice($userTickets, 0, 5);

        $this->json(array_values($recentTickets));
    }

    // Optional: AJAX endpoint to delete a ticket from dashboard
    public function deleteTicket($vars)
    {
        $this->requireAuth();
        $ticketId = (int)($vars['id'] ?? 0);

        $ticketController = new TicketController($this->twig);
        $_POST = []; // clear POST just in case
        $ticketController->delete(['id' => $ticketId]);
    }
}
