<?php

declare(strict_types=1);

// Create a clean task for either coding agent. Never copy a .env, answer, lock, logs or credentials.
if ('cli' !== PHP_SAPI or 2 !== $argc or !mkdir($argv[1], 0700)) {
	fwrite(STDERR, "Run php examples/exercise.php ../NEW_DIRECTORY from the starter root.\n");
	exit(1);
}
$target = realpath($argv[1]);
chdir(dirname(__DIR__));
foreach (['public', 'tests', 'views', 'modules/api'] as $directory) {
	mkdir($target . '/' . $directory, 0700, true);
}
foreach (['composer.json', 'LICENSE', 'pair', '.gitignore', '.env.example', 'views/welcome.html', 'public/index.php', 'tests/http.php'] as $file) {
	if (!copy($file, $target . '/' . $file)) {
		throw new RuntimeException('Cannot copy the exercise files.');
	}
}
$spec = json_decode(file_get_contents('openapi.json'), true, flags: JSON_THROW_ON_ERROR);
unset($spec['paths']['/api/customers'], $spec['components']);
file_put_contents($target . '/openapi.json', json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

// Start from a working health action. Until implemented, customer requests have no access.
file_put_contents($target . '/modules/api/controller.php', <<<'PHP'
<?php

declare(strict_types=1);

use Pair\Http\JsonResponse;

/** Initial controller for the agent exercise. */
final class ApiController extends Pair\Api\ApiController {

	/** Neither action uses a database session. */
	public function allowsUnauthenticatedAction(string $routerAction, string $methodName): bool {
		return in_array($routerAction, ['health', 'customers'], true);
	}

	/** Public health check. */
	public function healthAction(): JsonResponse {
		return $this->jsonResponse(['ok' => true]);
	}

	/** Deny access until the agent implements the key guard. */
	public function customersAction(): JsonResponse {
		return new JsonResponse(['error' => 'Not implemented'], 501);
	}

}
PHP);
print "Exercise created. Run composer install in the new directory. The customer tests should fail until implemented.\n";
