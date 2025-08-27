<?php
namespace App\Middleware;


use App\Core\JWTService;


class AuthMiddleware
{
public static function user(): ?array
{
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!str_starts_with($auth, 'Bearer ')) return null;
$token = trim(substr($auth, 7));
$jwt = new JWTService();
$claims = $jwt->decode($token);
return $claims ?: null; // ['sub' => userId, 'email' => email, ...]
}
}