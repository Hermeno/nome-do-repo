<?php
return [
'db' => [
'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=mvcdatabase;charset=utf8mb4',
'user' => 'root',
'pass' => '', // padrão do Laragon
'options' => [
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
],
],
'app' => [
'base_url' => 'http://api.local',
'cors' => [
'allowed_origins' => ['*'],
'allowed_methods' => ['GET','POST','PUT','PATCH','DELETE','OPTIONS'],
'allowed_headers' => ['Content-Type','Authorization'],
],
'security' => [
'jwt_secret' => 'mude-esta-chave-super-secreta',
'jwt_issuer' => 'api.local',
'jwt_ttl_minutes' => 60 * 24, // 24h
'reset_token_ttl_minutes' => 30,
'password_algo' => PASSWORD_BCRYPT
],
],
];