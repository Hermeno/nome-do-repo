<?php

namespace App\Core;

use App\Core\Response;


class Router
{
private array $routes = [];


public function __construct()
{
$this->applyCors();
}


private function applyCors(): void
{
$config = require __DIR__ . '/../Config/config.php';
$cors = $config['app']['cors'];
header('Access-Control-Allow-Origin: ' . implode(',', $cors['allowed_origins']));
header('Access-Control-Allow-Methods: ' . implode(',', $cors['allowed_methods']));
header('Access-Control-Allow-Headers: ' . implode(',', $cors['allowed_headers']));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
http_response_code(204);
exit;
}
}


	public function add(string $method, string $path, callable|array $handler): void
	{
		$method = strtoupper($method);
		// Support dynamic parameters: convert /user/{id} to regex
		if (strpos($path, '{') !== false) {
			$regex = preg_replace('#\{[^/]+\}#', '([^/]+)', $path);
			$regex = '#^' . $regex . '$#';
			$this->routes[$method]['__regex'][] = ['regex' => $regex, 'handler' => $handler, 'paramNames' => $this->extractParamNames($path)];
		} else {
			$this->routes[$method][$path] = $handler;
		}
	}

	private function extractParamNames(string $path): array
	{
		preg_match_all('#\{([^/]+)\}#', $path, $matches);
		return $matches[1] ?? [];
	}


public function get(string $p, $h): void { $this->add('GET', $p, $h); }
public function post(string $p, $h): void { $this->add('POST', $p, $h); }
public function put(string $p, $h): void { $this->add('PUT', $p, $h); }
public function patch(string $p, $h): void { $this->add('PATCH', $p, $h); }
public function delete(string $p, $h): void { $this->add('DELETE', $p, $h); }


public function dispatch(): void
{
		$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
		$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

		// Normalize URI: remove base path if present
		$basePath = '/mvc/public';
		if (strpos($uri, $basePath) === 0) {
			$uri = substr($uri, strlen($basePath));
		}
		if ($uri === '' || $uri === false) {
			$uri = '/';
		}

		$handler = $this->routes[$method][$uri] ?? null;
		$params = [];
		// Check regex routes if no direct match
		if (!$handler && isset($this->routes[$method]['__regex'])) {
			foreach ($this->routes[$method]['__regex'] as $route) {
				if (preg_match($route['regex'], $uri, $matches)) {
					array_shift($matches); // remove full match
					$params = $matches;
					$handler = $route['handler'];
					// Map params to names if handler expects associative array
					if (is_array($handler) && count($route['paramNames']) === count($params)) {
						$params = array_combine($route['paramNames'], $params);
					}
					break;
				}
			}
		}
		if (!$handler) {
			Response::error('Rota não encontrada', 404, ['path' => $uri]);
			return;
		}
		if (is_array($handler)) {
			[$class, $action] = $handler;
			$ref = new \ReflectionMethod($class, $action);
			$expectsParams = $ref->getNumberOfParameters() > 0;
			$httpMethodsWithBody = ['POST', 'PUT', 'PATCH'];
			$body = null;
			if (in_array($method, $httpMethodsWithBody) && $expectsParams) {
				$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
				if (stripos($contentType, 'application/json') !== false) {
					$body = json_decode(file_get_contents('php://input'), true) ?? [];
				} else {
					$body = $_POST;
				}
			}
			if ($ref->isStatic()) {
				if (!empty($params) && $body !== null) {
					$result = $class::$action($body, ...(is_array($params) ? array_values($params) : [$params]));
				} elseif ($body !== null) {
					$result = $class::$action($body);
				} elseif (!empty($params)) {
					$result = $class::$action(...(is_array($params) ? array_values($params) : [$params]));
				} else {
					$result = $class::$action();
				}
			} else {
				$obj = new $class();
				if (!empty($params) && $body !== null) {
					$result = $obj->$action($body, ...(is_array($params) ? array_values($params) : [$params]));
				} elseif ($body !== null) {
					$result = $obj->$action($body);
				} elseif (!empty($params)) {
					$result = $obj->$action(...(is_array($params) ? array_values($params) : [$params]));
				} else {
					$result = $obj->$action();
				}
			}
			if (isset($result)) {
				if (is_array($result) || is_object($result)) {
					echo json_encode($result);
				} else {
					echo $result;
				}
			}
			return;
		}
		if (!empty($params)) {
			$handler(...$params);
		} else {
			$handler();
		}
}
}