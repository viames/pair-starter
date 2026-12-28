<?php

declare(strict_types=1);

/** Assert a real HTTP response without leaking the demo credential. */
function check(string $path, int $status, string $key = '', string $method = 'GET', string $extra = ''): mixed {
	global $origin;
	$options = ['method' => $method, 'timeout' => 3, 'ignore_errors' => true, 'follow_location' => 0,
		'header' => ($key ? "X-Api-Key: $key\r\n" : '') . $extra];
	$body = file_get_contents($origin . $path, false, stream_context_create(['http' => $options]));
	$headers = http_get_last_response_headers();
	if (false === $body or !str_contains($headers[0] ?? '', " $status ")) {
		throw new RuntimeException("$method $path expected $status, got " . ($headers[0] ?? 'no response'));
	}
	if ('/' === $path) {
		if (!str_contains($body, '/api/health')) {
			throw new RuntimeException('Missing health link');
		}
		return $body;
	}
	if (!str_contains(strtolower(implode("\n", $headers)), 'content-type: application/json')) {
		throw new RuntimeException('Expected JSON for ' . $path);
	}
	return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
}

chdir(dirname(__DIR__));
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
$port = explode(':', $address)[1];
$origin = 'http://' . $address;
fclose($socket);
$key = bin2hex(random_bytes(32));
$server = proc_open([PHP_BINARY, 'pair', 'serve', $port], [STDIN, STDOUT, STDERR], $pipes, null, ['PAIR_DEMO_KEY' => $key] + getenv());
try {
	for ($i = 0; $i < 100; $i++) {
		if ($connection = @stream_socket_client('tcp://' . $address, $code, $error, .1)) {
			fclose($connection);
			break;
		}
		usleep(20000);
	}
	check('/', 200);
	if (['ok' => true] !== check('/api/health', 200)) {
		throw new RuntimeException('Unexpected health response');
	}
	check('/api/customers', 401);
	check('/api/customers?page=0', 401, 'wrong');
	check('/api/customers?limit=11', 422, $key);
	check('/api/customers?page[]=1', 422, $key);
	check('/api/customers?admin=true', 422, $key);
	check('/api/customers', 405, $key, 'POST');
	check('/api/customers?sid=demo', 401, $key);
	check('/api/health', 401, '', 'GET', 'Authorization: Bearer demo');
	check('/api/auth/login', 404);
	check('/.env', 404);
	$first = check('/api/customers', 200, $key);
	$second = check('/api/customers?page=2', 200, $key);
	if ([1, 2] !== array_column($first['data'], 'id') or $second !== ['data' => [['id' => 3, 'name' => 'Kai']], 'page' => 2, 'total' => 3]) {
		throw new RuntimeException('Wrong page or unexpected customer fields');
	}
	$spec = json_decode(file_get_contents('openapi.json'), true, flags: JSON_THROW_ON_ERROR);
	$operation = $spec['paths']['/api/customers']['get'];
	if (!isset($operation['security'][0]['demoKey'], $operation['responses'][401], $operation['responses'][422])
		or $operation['parameters'][1]['schema']['maximum'] !== 10) {
		throw new RuntimeException('Check the OpenAPI contract');
	}
	echo "PASS: welcome, health, customer key, paging, methods, route isolation and OpenAPI\n";
} finally {
	proc_terminate($server);
	proc_close($server);
}
