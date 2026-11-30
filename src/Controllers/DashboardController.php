<?php
declare(strict_types=1);

namespace App\Controllers;

final class DashboardController
{
    public function index(): void
    {
        $user = require_login();
        $counts = [];
        foreach (['photographers', 'galleries'] as $table) {
            $counts[$table] = (int) db()->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        }
        if ($user['role'] === 'admin') {
            $counts['bookings'] = (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
            $stmt = db()->query(
                'SELECT b.booking_id, b.client_name, b.event_date, b.status, p.full_name AS photographer_name
                 FROM bookings b JOIN photographers p ON p.photographer_id = b.photographer_id
                 ORDER BY b.event_date DESC LIMIT 5'
            );
        } else {
            $count = db()->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = :user_id');
            $count->execute([':user_id' => $user['user_id']]);
            $counts['bookings'] = (int) $count->fetchColumn();
            $stmt = db()->prepare(
                'SELECT b.booking_id, b.client_name, b.event_date, b.status, p.full_name AS photographer_name
                 FROM bookings b JOIN photographers p ON p.photographer_id = b.photographer_id
                 WHERE b.user_id = :user_id
                 ORDER BY b.event_date DESC LIMIT 5'
            );
            $stmt->execute([':user_id' => $user['user_id']]);
        }
        render('dashboard', [
            'title' => 'Dashboard',
            'counts' => $counts,
            'recentBookings' => $stmt->fetchAll(),
        ]);
    }
}
