<?php
namespace App\Core;


use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use DateTimeImmutable;


class JWTService
{
private string $secret;
private string $issuer;
private int $ttlMinutes;


public function __construct()
{
$cfg = require __DIR__ . '/../Config/config.php';
$sec = $cfg['app']['security'];
$this->secret = $sec['jwt_secret'];
$this->issuer = $sec['jwt_issuer'];
$this->ttlMinutes = (int)$sec['jwt_ttl_minutes'];
}


public function issue(string $userId, string $email): string
{
$now = new DateTimeImmutable();
$exp = $now->modify('+' . $this->ttlMinutes . ' minutes');


$payload = [
'iss' => $this->issuer,
'iat' => $now->getTimestamp(),
'nbf' => $now->getTimestamp(),
'exp' => $exp->getTimestamp(),
'sub' => $userId,
'email' => $email
];
return JWT::encode($payload, $this->secret, 'HS256');
}


public function decode(string $jwt): array|null
{
try {
$decoded = JWT::decode($jwt, new Key($this->secret, 'HS256'));
return (array)$decoded;
} catch (\Throwable $e) {
return null;
}
}
}