<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\EntityCatalog;
use PDO;

final class CatalogModel
{
    private array $definition;

    public function __construct(private PDO $db, private string $entity)
    {
        if (!in_array($entity, ['photographers', 'bookings', 'galleries'], true)) {
            throw new \InvalidArgumentException('Unsupported catalog entity.');
        }
        $this->definition = EntityCatalog::get($entity);
    }

    public function all(?int $ownerId = null): array
    {
        $sql = $this->definition['list_sql']
            ?? 'SELECT * FROM ' . $this->definition['table'] . ' ORDER BY ' . $this->definition['key'] . ' DESC';
        if ($this->entity === 'bookings') {
            if ($ownerId !== null) {
                $sql .= ' WHERE b.user_id = :owner_id';
            }
            $sql .= ' ORDER BY b.booking_id DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ownerId === null ? [] : [':owner_id' => $ownerId]);
            return $stmt->fetchAll();
        }
        if ($this->entity === 'galleries') {
            if ($ownerId !== null) {
                $sql .= ' WHERE b.user_id = :owner_id';
            }
            $sql .= ' ORDER BY g.gallery_id DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ownerId === null ? [] : [':owner_id' => $ownerId]);
            return $stmt->fetchAll();
        }
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $sql = $this->entity === 'galleries'
            ? 'SELECT g.*, b.user_id AS booking_owner_id FROM galleries g JOIN bookings b ON b.booking_id = g.booking_id WHERE g.gallery_id = :id'
            : 'SELECT * FROM ' . $this->definition['table'] . ' WHERE ' . $this->definition['key'] . ' = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function save(array $values, ?int $id = null): void
    {
        $columns = $this->definition['columns'];
        $safeValues = array_intersect_key($values, array_flip($columns));

        if ($id === null) {
            $names = implode(', ', $columns);
            $placeholders = implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns));
            $stmt = $this->db->prepare(
                'INSERT INTO ' . $this->definition['table'] . ' (' . $names . ') VALUES (' . $placeholders . ')'
            );
        } else {
            $assignments = implode(', ', array_map(
                static fn(string $column): string => $column . ' = :' . $column,
                $columns
            ));
            $stmt = $this->db->prepare(
                'UPDATE ' . $this->definition['table'] . ' SET ' . $assignments
                . ' WHERE ' . $this->definition['key'] . ' = :record_id'
            );
            $safeValues['record_id'] = $id;
        }

        $params = [];
        foreach ($safeValues as $key => $value) {
            $params[':' . $key] = $value;
        }
        $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM ' . $this->definition['table'] . ' WHERE ' . $this->definition['key'] . ' = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function referenceExists(string $field, int $id, ?int $ownerId = null): bool
    {
        $queries = [
            'photographer_id' => 'SELECT photographer_id FROM photographers WHERE photographer_id = :id',
            'booking_id' => 'SELECT booking_id FROM bookings WHERE booking_id = :id',
            'user_id' => 'SELECT user_id FROM users WHERE user_id = :id',
        ];
        if (!isset($queries[$field])) {
            return false;
        }
        if ($field === 'booking_id' && $ownerId !== null) {
            $queries[$field] .= ' AND user_id = :owner_id';
        }
        $stmt = $this->db->prepare($queries[$field]);
        $params = [':id' => $id];
        if ($field === 'booking_id' && $ownerId !== null) {
            $params[':owner_id'] = $ownerId;
        }
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function options(string $name, ?int $ownerId = null): array
    {
        if ($name === 'photographers') {
            return $this->db->query('SELECT photographer_id AS id, full_name AS label FROM photographers ORDER BY full_name')->fetchAll();
        }
        if ($name === 'bookings') {
            $sql = 'SELECT b.booking_id AS id, CONCAT(b.client_name, " — ", DATE_FORMAT(b.event_date, "%b %e, %Y"), " · ", p.full_name) AS label
                    FROM bookings b JOIN photographers p ON p.photographer_id = b.photographer_id';
            if ($ownerId !== null) {
                $sql .= ' WHERE b.user_id = :owner_id';
            }
            $sql .= ' ORDER BY b.event_date DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ownerId === null ? [] : [':owner_id' => $ownerId]);
            return $stmt->fetchAll();
        }
        if ($name === 'users') {
            return $this->db->query(
                'SELECT user_id AS id, CONCAT(username, " (", email, ")") AS label FROM users ORDER BY username'
            )->fetchAll();
        }
        throw new \InvalidArgumentException('Unknown option list.');
    }

    public function searchPhotographers(string $search): array
    {
        $stmt = $this->db->prepare(
            'SELECT photographer_id, full_name, phone, specialty, hourly_rate
             FROM photographers
             WHERE full_name LIKE :name_search OR specialty LIKE :specialty_search
             ORDER BY full_name'
        );
        $term = '%' . $search . '%';
        $stmt->execute([':name_search' => $term, ':specialty_search' => $term]);
        return $stmt->fetchAll();
    }
}
