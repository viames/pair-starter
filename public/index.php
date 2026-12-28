<?php

declare(strict_types=1);

use Pair\Core\Application;
use Pair\Http\JsonResponse;
use Pair\Http\TextResponse;

require dirname(__DIR__) . '/vendor/autoload.php';

// This disposable local demo has no accounts, sessions or database.
// Expose only the sample routes. Never fall through to the filesystem or another action.
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (!in_array($path, ['/', '/api/health', '/api/customers'], true)) {
	(new JsonResponse(['error' => 'Not found'], 404))->send();
	return;
}
if ('GET' !== $_SERVER['REQUEST_METHOD']) {
	(new JsonResponse(['error' => 'Method not allowed'], 405, ['Allow' => 'GET']))->send();
	return;
}
if ('/' === $path) {
	(new TextResponse(file_get_contents(__DIR__ . '/../views/welcome.html'), 200, 'text/html; charset=utf-8'))->send();
	return;
}

// Reject unrelated auth schemes before Pair can look up a database session.
if (isset($_SERVER['HTTP_AUTHORIZATION']) or isset($_SERVER['HTTP_X_PAIR_SESSION']) or isset($_GET['sid'])) {
	(new JsonResponse(['error' => 'Unsupported credentials'], 401))->send();
	return;
}
$_SERVER['SCRIPT_NAME'] = '/public/index.php';
Application::getInstance()->run();
