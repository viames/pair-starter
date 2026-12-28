<?php

declare(strict_types=1);

use Pair\Api\Middleware;
use Pair\Api\Request;
use Pair\Http\JsonResponse;

/** A read-only local example with synthetic customers and no database. */
final class ApiController extends Pair\Api\ApiController {

	/** Check the demo key before customer input or data is examined. */
	protected function _init(): void {
		parent::_init();
		if ('customers' === $this->router->getAction()) {
			$this->middleware(new class implements Middleware {
				/** The demo has no default key. Only the server process can enable it. */
				public function handle(Request $request, callable $next): mixed {
					$key = getenv('PAIR_DEMO_KEY');
					if (false === $key or strlen($key) < 32 or !hash_equals($key, $request->header('X-Api-Key') ?? '')) {
						return new JsonResponse(['error' => 'Unauthorized'], 401, ['Cache-Control' => 'no-store']);
					}
					return $next($request);
				}
			});
		}
	}

	/** These two demo actions use no Pair user session. Customers has its own key guard. */
	public function allowsUnauthenticatedAction(string $routerAction, string $methodName): bool {
		return in_array($routerAction, ['health', 'customers'], true);
	}

	/** Check that routing and JSON responses work. */
	public function healthAction(): JsonResponse {
		return $this->jsonResponse(['ok' => true]);
	}

	/** Return only public fields and reject malformed or oversized pages. */
	public function customersAction(): JsonResponse {
		$page = $this->request->query('page', '1');
		$limit = $this->request->query('limit', '2');
		if (!is_string($page) or !preg_match('/^[1-9][0-9]{0,5}$/D', $page)
			or !is_string($limit) or !preg_match('/^(?:[1-9]|10)$/D', $limit)
			or array_diff(array_keys($_GET), ['page', 'limit'])) {
			return new JsonResponse(['error' => 'Invalid pagination'], 422);
		}

		$customers = [['id' => 1, 'name' => 'Ada'], ['id' => 2, 'name' => 'Lin'], ['id' => 3, 'name' => 'Kai']];
		return new JsonResponse([
			'data' => array_slice($customers, ((int)$page - 1) * (int)$limit, (int)$limit),
			'page' => (int)$page,
			'total' => count($customers)
		], 200, ['Cache-Control' => 'no-store']);
	}

}
