<?php
namespace App\Controllers;

use App\Core\Database;
use App\Models\User;
use App\Models\PasswordReset;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthController
{
    private static string $jwtKey = "SECRETO_AQUI"; // troque por algo forte

    public static function register(array $data)
    {
        $pdo = Database::conn();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e");
        $stmt->execute([':e' => $data['email']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            return ['error' => 'Email já cadastrado'];
        }

        $userId = User::uuid();
        $hash = password_hash($data['password'], PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO users (id, name, email, password) VALUES (:i,:n,:e,:p)");
        $stmt->execute([
            ':i' => $userId,
            ':n' => $data['name'],
            ':e' => $data['email'],
            ':p' => $hash
        ]);

        return ['message' => 'Usuário registrado com sucesso'];
    }



    

    public static function login(array $data)
    {
        $pdo = Database::conn();

        $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = :e");
        $stmt->execute([':e' => $data['email']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($data['password'], $user['password_hash'])) {
            http_response_code(401);
            return ['error' => 'Credenciais inválidas'];
        }

        $payload = [
            'sub' => $user['id'],
            'email' => $data['email'],
            'iat' => time(),
            'exp' => time() + (60 * 60) // expira em 1h
        ];

        $jwt = JWT::encode($payload, self::$jwtKey, 'HS256');

        return ['token' => $jwt];
    }






    public static function requestPasswordReset(string $email)
    {
        $pdo = Database::conn();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e");
        $stmt->execute([':e' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            return ['error' => 'Usuário não encontrado'];
        }

        $plainToken = bin2hex(random_bytes(16));
        $reset = PasswordReset::create($user['id'], $plainToken, 30); // expira em 30 min

        // Aqui você mandaria $plainToken por email
        return ['reset_token' => $plainToken, 'expires_at' => $reset['expires_at']];
    }




    public static function resetPassword(string $email, string $token, string $newPassword)
    {
        $pdo = Database::conn();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e");
        $stmt->execute([':e' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            return ['error' => 'Usuário não encontrado'];
        }

        if (!PasswordReset::verify($user['id'], $token)) {
            http_response_code(400);
            return ['error' => 'Token inválido ou expirado'];
        }

        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = :p WHERE id = :i");
        $stmt->execute([':p' => $hash, ':i' => $user['id']]);

        PasswordReset::deleteByUser($user['id']);

        return ['message' => 'Senha alterada com sucesso'];
    }


    // list all users
    public static function all()
    {
        $pdo = Database::conn();
        $stmt = $pdo->query("SELECT id, name, email, created_at FROM users");
        $users = $stmt->fetchAll();
        return ['users' => $users];
    }

    // list user by id
    public static function getUserById(string $id)
    {
        $pdo = Database::conn();
        $stmt = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE id = :i");
        $stmt->execute([':i' => $id]);
        $user = $stmt->fetch();
        if (!$user) {
            http_response_code(404);
            return ['error' => 'Usuário não encontrado'];
        }
        return ['user' => $user];
    }

    //   me
    public static function me()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            $token = $matches[1];
            try {
                $decoded = JWT::decode($token, new Key(self::$jwtKey, 'HS256'));
                return self::getUserById($decoded->sub);
            } catch (\Exception $e) {
                http_response_code(401);
                return ['error' => 'Token inválido'];
            }
        } else {
            http_response_code(401);
            return ['error' => 'Token não fornecido'];
        }
    }





}