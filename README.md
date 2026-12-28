# Pair 5 starter

The main branch uses the Pair 5 development snapshot `419cd414`. Released versions keep their own framework requirement.

**Build blazing-fast PHP apps with coding agents**

A small, runnable Pair 5 preview for PHP 8.4.1+ and Composer 2. Install PHP
curl, intl, json, mbstring, PDO and pdo_mysql. The demo uses synthetic
customers and needs no running database or frontend build.

```sh
composer create-project viames/pair-starter my-app 5.0.0-alpha.2
cd my-app
php pair serve
```

Open [the welcome page](http://127.0.0.1:8080/) and follow
[GET /api/health](http://127.0.0.1:8080/api/health). Expect `{"ok":true}`.
Stop with Ctrl+C. Use `php pair serve 8090` for a different port.
Run `composer test` to exercise each route with a short-lived local key.

If the starter is still being indexed, use Composer with its public Git repository.

```sh
composer create-project --repository='{"type":"vcs","url":"https://github.com/viames/pair-starter"}' viames/pair-starter my-app 5.0.0-alpha.2
```

## Try the customers API

Start the local server with a random key in its process environment. Keep
the key out of URLs, source files and shared transcripts.

```sh
export PAIR_DEMO_KEY="$(php -r 'echo bin2hex(random_bytes(32));')"
php pair serve &
server=$!
# Once the server is listening, run these checks in this shell.
curl -i http://127.0.0.1:8080/api/customers
curl -H "X-Api-Key: $PAIR_DEMO_KEY" 'http://127.0.0.1:8080/api/customers?page=2'
kill "$server"
unset PAIR_DEMO_KEY
```

The anonymous request returns HTTP 401. Page two returns HTTP 200 with
`{"data":[{"id":3,"name":"Kai"}],"page":2,"total":3}`. The sample key is
disabled by default. Missing or short server keys always deny access.
The [controller](modules/api/controller.php) keeps Pair's throttle and checks
the key in middleware before pagination. See [OpenAPI](openapi.json) and
[the HTTP tests](tests/http.php) for the contract.

## Agent exercise

Use [Pair skills](https://github.com/viames/pair-plugin) with Claude Code or Codex.
Create separate directories from a clean starter for a repeatable exercise.

```sh
php examples/exercise.php ../try-claude
php examples/exercise.php ../try-codex
(cd ../try-claude && composer install)
(cd ../try-codex && composer install)
```

Open one directory in each agent. Initially the health endpoint works and
`composer test` reports HTTP 501 for customers. Use this same prompt in both.

> Build a read-only authenticated GET /api/customers endpoint with Pair 5.
> Keep the health route and throttle. Require X-Api-Key in middleware with
> a constant-time comparison against the PAIR_DEMO_KEY process variable.
> Deny missing keys or server keys shorter than 32 bytes. Return sample
> customers Ada, Lin and Kai with IDs 1–3. Validate page (1–999999, default
> 1) and limit (1–10, default 2). Reject unknown or malformed parameters.
> Document the operation in OpenAPI 3. Add tests for edge cases, keep all
> existing assertions, run composer test and show the changed files.

Compare the result with the working reference above. For timing comparisons,
use the same PHP version, permissions and starting files. Record model, effort,
elapsed time until the tests pass, manual interventions and token counts reported
by each tool. Preserve failures and label unavailable token counts separately.
The reference is a hand-checked implementation. No agent speedup is claimed.

## Boundaries

This project runs on loopback with the PHP development server. The front
controller explicitly allows only the demo routes. Before adding an application,
replace the synthetic data and demo guard with your authorization policy,
configure routing, storage, HTTPS and a production HTTP server. Keep credentials
and logs outside `public/`. The [full starter for stable Pair 4](https://github.com/viames/pair_boilerplate)
remains available separately.

[Framework](https://github.com/viames/pair/tree/v5) · [Benchmark](https://viames.github.io/pair/docs/benchmarks/pair-5/) · [Security](https://github.com/viames/pair/security/policy)
