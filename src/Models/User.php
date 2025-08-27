<?php
namespace App\Models;


use App\Core\Database;
use PDO;


class User
{
    public static function uuid(): string
    {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // versão 4
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variante
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }


    public static function create(string $name, string $email, string $password): array
    {
    $pdo = Database::conn();
    $sql = 'INSERT INTO users (id, name, email, password_hash) VALUES (:id, :n, :e, :h)';
    $stmt = $pdo->prepare($sql);
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $id = self::uuid();
    $stmt->execute([':id'=>$id, ':n'=>$name, ':e'=>$email, ':h'=>$hash]);


    return [
    'id' => $id,
    'name' => $name,
    'email' => $email
    ];
    }


    public static function findByEmail(string $email): ?array
    {
    $pdo = Database::conn();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
    $stmt->execute([':e' => $email]);
    $u = $stmt->fetch();
    return $u ?: null;
    }


    public static function findById(string $id): ?array
    {
    $pdo = Database::conn();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $u = $stmt->fetch();
    return $u ?: null;
    }


public static function updatePassword(string $userId, string $newPassword): void
{
        $pdo = Database::conn();
        $stmt = $pdo->prepare('UPDATE users SET password_hash = :h, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([':h' => password_hash($newPassword, PASSWORD_BCRYPT), ':id' => $userId]);
}


    public static function all(): ?array
    {
        $pdo = Database::conn();
        $stmt = $pdo->query('SELECT id, name, email, created_at, updated_at FROM users');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>