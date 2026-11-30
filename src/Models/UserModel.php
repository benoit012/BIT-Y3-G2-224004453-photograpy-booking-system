<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class UserModel
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT user_id, username, email, role, created_at FROM users ORDER BY user_id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, role, created_at FROM users WHERE user_id = :id'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function authenticate(string $identity): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, password_hash, role FROM users
             WHERE username = :username OR email = :email LIMIT 1'
        );
        $stmt->execute([':username' => $identity, ':email' => $identity]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function passwordHash(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash === false ? null : (string) $hash;
    }

    public function updateLoginInfo(int $id, array $values): void
    {
        if ($values['password'] !== '') {
            $stmt = $this->db->prepare(
                'UPDATE users SET username = :username, email = :email, password_hash = :password_hash
                 WHERE user_id = :id'
            );
            $stmt->execute([
                ':username' => $values['username'],
                ':email' => $values['email'],
                ':password_hash' => password_hash($values['password'], PASSWORD_DEFAULT),
                ':id' => $id,
            ]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, email = :email WHERE user_id = :id'
        );
        $stmt->execute([
            ':username' => $values['username'],
            ':email' => $values['email'],
            ':id' => $id,
        ]);
    }

    public function usernameOrEmailTaken(string $username, string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT user_id FROM users WHERE (username = :username OR email = :email)';
        $params = [':username' => $username, ':email' => $email];
        if ($exceptId !== null) {
            $sql .= ' AND user_id <> :id';
            $params[':id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function save(array $values, ?int $id = null): void
    {
        if ($id === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :password_hash, :role)'
            );
            $stmt->execute([
                ':username' => $values['username'],
                ':email' => $values['email'],
                ':password_hash' => password_hash($values['password'], PASSWORD_DEFAULT),
                ':role' => $values['role'],
            ]);
            return;
        }

        if ($values['password'] !== '') {
            $stmt = $this->db->prepare(
                'UPDATE users SET username = :username, email = :email,
                 password_hash = :password_hash, role = :role WHERE user_id = :id'
            );
            $stmt->execute([
                ':username' => $values['username'],
                ':email' => $values['email'],
                ':password_hash' => password_hash($values['password'], PASSWORD_DEFAULT),
                ':role' => $values['role'],
                ':id' => $id,
            ]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, email = :email, role = :role WHERE user_id = :id'
        );
        $stmt->execute([
            ':username' => $values['username'],
            ':email' => $values['email'],
            ':role' => $values['role'],
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function adminCount(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }
}
