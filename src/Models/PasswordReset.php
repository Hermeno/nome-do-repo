<?php
namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;

class PasswordReset
{
    public static function create(string $userId, string $plainToken, int $ttlMinutes): array
    {
        $pdo = Database::conn();
        $hash = password_hash($plainToken, PASSWORD_BCRYPT);
        $expires = (new DateTimeImmutable("+{$ttlMinutes} minutes"))->format('Y-m-d H:i:s');
        $id = User::uuid();

        $sql = 'INSERT INTO password_resets (id, user_id, token_hash, expires_at) VALUES (:id, :u, :t, :e)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':u' => $userId,
            ':t' => $hash,
            ':e' => $expires
        ]);

        return [
            'id' => $id,
            'user_id' => $userId,
            'expires_at' => $expires
        ];
    }

    public static function verify(string $userId, string $plainToken): bool
    {
        $pdo = Database::conn();

        $sql = "SELECT token_hash, expires_at FROM password_resets 
                WHERE user_id = :u 
                ORDER BY created_at DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':u' => $userId]);
        $row = $stmt->fetch();

        if (!$row) return false;

        // Verifica expiração
        if (new DateTimeImmutable() > new DateTimeImmutable($row['expires_at'])) {
            return false;
        }

        return password_verify($plainToken, $row['token_hash']);
    }

    public static function deleteByUser(string $userId): void
    {
        $pdo = Database::conn();
        $sql = "DELETE FROM password_resets WHERE user_id = :u";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':u' => $userId]);
    }
}