<?php
declare(strict_types=1);

namespace App\Services;

final class EntityCatalog
{
    public static function all(): array
    {
        return [
            'photographers' => [
                'title' => 'Photographers',
                'singular' => 'photographer',
                'table' => 'photographers',
                'key' => 'photographer_id',
                'fields' => [
                    'full_name' => ['label' => 'Full name', 'type' => 'text', 'required' => true, 'max' => 120],
                    'phone' => ['label' => 'Phone', 'type' => 'tel', 'required' => true, 'max' => 30],
                    'specialty' => ['label' => 'Specialty', 'type' => 'text', 'required' => true, 'max' => 100],
                    'hourly_rate' => ['label' => 'Hourly rate (USD)', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01'],
                ],
                'columns' => ['full_name', 'phone', 'specialty', 'hourly_rate'],
                'display' => ['full_name', 'phone', 'specialty', 'hourly_rate'],
            ],
            'bookings' => [
                'title' => 'Bookings',
                'singular' => 'booking',
                'table' => 'bookings',
                'key' => 'booking_id',
                'fields' => [
                    'client_name' => ['label' => 'Client name', 'type' => 'text', 'required' => true, 'max' => 120],
                    'client_phone' => ['label' => 'Client phone', 'type' => 'tel', 'required' => true, 'max' => 30],
                    'user_id' => ['label' => 'Booking owner', 'type' => 'select', 'required' => true, 'options' => 'users'],
                    'photographer_id' => ['label' => 'Photographer', 'type' => 'select', 'required' => true, 'options' => 'photographers'],
                    'event_date' => ['label' => 'Event date', 'type' => 'date', 'required' => true],
                    'duration' => ['label' => 'Duration (hours)', 'type' => 'number', 'required' => true, 'min' => 0.25, 'max' => 24, 'step' => '0.25'],
                    'amount' => ['label' => 'Total amount (USD)', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'values' => ['pending', 'confirmed', 'completed', 'cancelled']],
                ],
                'columns' => ['client_name', 'client_phone', 'user_id', 'photographer_id', 'event_date', 'duration', 'amount', 'status'],
                'display' => ['client_name', 'owner_username', 'photographer_name', 'event_date', 'duration', 'amount', 'status'],
                'list_sql' => 'SELECT b.*, COALESCE(u.username, "Unassigned") AS owner_username, p.full_name AS photographer_name
                               FROM bookings b
                               JOIN photographers p ON p.photographer_id = b.photographer_id
                               LEFT JOIN users u ON u.user_id = b.user_id',
            ],
            'galleries' => [
                'title' => 'Galleries',
                'singular' => 'gallery photo',
                'table' => 'galleries',
                'key' => 'gallery_id',
                'fields' => [
                    'booking_id' => ['label' => 'Booking', 'type' => 'select', 'required' => true, 'options' => 'bookings'],
                    'photo_url' => ['label' => 'Photo URL (https://)', 'type' => 'url', 'required' => true, 'max' => 2048],
                ],
                'columns' => ['booking_id', 'photo_url'],
                'display' => ['client_name', 'photographer_name', 'photo_url', 'uploaded_at'],
                'list_sql' => 'SELECT g.*, b.client_name, p.full_name AS photographer_name
                               FROM galleries g
                               JOIN bookings b ON b.booking_id = g.booking_id
                               JOIN photographers p ON p.photographer_id = b.photographer_id',
            ],
            'users' => [
                'title' => 'Users',
                'singular' => 'user',
                'table' => 'users',
                'key' => 'user_id',
                'fields' => [
                    'username' => ['label' => 'Username', 'type' => 'text', 'required' => true, 'max' => 60],
                    'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 190],
                    'password' => ['label' => 'Password', 'type' => 'password', 'required' => true, 'min' => 10],
                    'role' => ['label' => 'Role', 'type' => 'select', 'required' => true, 'values' => ['admin', 'client', 'photographer']],
                ],
                'columns' => ['username', 'email', 'role'],
                'display' => ['username', 'email', 'role', 'created_at'],
            ],
        ];
    }

    public static function get(string $entity): array
    {
        $catalog = self::all();
        if (!isset($catalog[$entity])) {
            throw new \InvalidArgumentException('Unknown entity.');
        }

        return $catalog[$entity];
    }
}
