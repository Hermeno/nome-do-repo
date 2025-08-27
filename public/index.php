<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;

require __DIR__ . '/../vendor/autoload.php';

$router = new Router();
$router->post('/seed-users', function() {
	$users = [
		['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'password1'],
		['name' => 'Bob', 'email' => 'bob@example.com', 'password' => 'password2'],
		['name' => 'Carol', 'email' => 'carol@example.com', 'password' => 'password3'],
		['name' => 'David', 'email' => 'david@example.com', 'password' => 'password4'],
	];
	$created = [];
	foreach ($users as $u) {
		$created[] = App\Models\User::create($u['name'], $u['email'], $u['password']);
	}
	echo json_encode(['seeded' => $created]);
});



$router->get('/', function() {
	echo json_encode([
		'message' => 'Welcome to the MVC API!'
	]);
});

$router->post('/register', [AuthController::class, 'register']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/me', [AuthController::class, 'me']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->post('/request-reset', [AuthController::class, 'requestReset']);
$router->post('/reset', [AuthController::class, 'resetPassword']);
$router->get('/users', [AuthController::class, 'all']);
$router->get('/user/{id}', [AuthController::class, 'getUserById']);



$router->dispatch();