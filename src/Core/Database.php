<?php
namespace App\Core;


use PDO;


class Database
{
private static ?PDO $pdo = null;


public static function conn(): PDO
{
if (!self::$pdo) {
$config = require __DIR__ . '/../Config/config.php';
$db = $config['db'];
self::$pdo = new PDO($db['dsn'], $db['user'], $db['pass'], $db['options']);
}
return self::$pdo;
}
}