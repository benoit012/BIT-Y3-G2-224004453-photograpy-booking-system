USE photography_booking;

INSERT INTO users (username, email, password_hash, role)
VALUES (
    'admin',
    'admin@example.com',
    '$2y$10$qboNLzj9uT3d6CIe0HQS8.SHpzKWBH5rweHzWxzGldKOzk3WRzqi2',
    'admin'
)
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO photographers (full_name, phone, specialty, hourly_rate)
SELECT 'Amara Niyonsaba', '+250788123456', 'Weddings', 85.00
WHERE NOT EXISTS (SELECT 1 FROM photographers WHERE full_name = 'Amara Niyonsaba');

INSERT INTO photographers (full_name, phone, specialty, hourly_rate)
SELECT 'Jean Claude Mugenzi', '+250788654321', 'Portraits', 65.00
WHERE NOT EXISTS (SELECT 1 FROM photographers WHERE full_name = 'Jean Claude Mugenzi');

INSERT INTO bookings
    (user_id, client_name, client_phone, photographer_id, event_date, duration, amount, status)
SELECT u.user_id, 'Aline Uwase', '+250788111222', p.photographer_id, '2027-02-14', 5.00, 425.00, 'confirmed'
FROM photographers p JOIN users u ON u.username = 'admin'
WHERE p.full_name = 'Amara Niyonsaba'
  AND NOT EXISTS (SELECT 1 FROM bookings WHERE client_name = 'Aline Uwase' AND event_date = '2027-02-14');

INSERT INTO galleries (booking_id, photo_url)
SELECT b.booking_id, 'https://images.unsplash.com/photo-1519741497674-611481863552'
FROM bookings b
WHERE b.client_name = 'Aline Uwase'
  AND b.event_date = '2027-02-14'
  AND NOT EXISTS (SELECT 1 FROM galleries WHERE booking_id = b.booking_id);
