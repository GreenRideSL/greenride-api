# GreenRide API

GreenRide is a university project using a Laravel REST API, MySQL, and a future Flutter client. Steps 1 and 2 establish the API foundation and Sanctum Bearer-token authentication. The application API base path is `/api/v1`.

## Current foundation

- Laravel 13 and PHP 8.3 or later, with MySQL selected in the local environment.
- Laravel Sanctum provides registration, login, authenticated-user retrieval, and current-token logout.
- `GET /api/v1/health` is public and returns HTTP 200 with JSON.
- Requests under `/api/*` receive JSON errors, even without an `Accept` header.
- CORS uses Laravel's existing global middleware.
- No GreenRide domain features are implemented.

The user model now supports Sanctum tokens. Existing factories, seeders, and migrations are retained. The generated `/api/user` route has been removed. The welcome page at `/`, framework health route at `/up`, and Sanctum's package-provided CSRF cookie route remain framework scaffolding; they are not GreenRide API endpoints. The token authentication flow does not use CSRF cookies or browser sessions.

## Project structure and request flow

| Location | Responsibility |
| --- | --- |
| `public/index.php` | HTTP entry point; loads Composer and starts Laravel. The deployed web server's document root must be `public/`. |
| `bootstrap/app.php` | Registers route files, sets `apiPrefix: 'api/v1'`, and configures middleware and exception rendering. |
| `routes/api.php` | Routes under the stateless `api` middleware group. Defines `/health`; Laravel supplies `/api/v1`. |
| `routes/web.php` | Browser page routes with sessions and CSRF protection. A welcome page does not prevent this application from serving an API. |
| `routes/console.php` | Console commands, not HTTP routes. |
| `app/Http/Controllers/` | Request handlers, including `Api/V1/AuthController`. A fixed health response only needs a route closure. |
| `app/Http/Requests/Auth/` | Registration/login authorization and input validation before controller execution. |
| `app/Http/Resources/UserResource.php` | Explicitly selects `id`, `name`, and `email` for user JSON. |
| `app/Models/` | Eloquent models represent database records. Health does not need a model. |
| `config/` | Application settings, including database, CORS, and Sanctum. |
| `.env` | Local environment values and credentials; ignored by Git. |
| `.env.example` | Committed setup template. It does not override an existing `.env`. |
| `database/migrations/` | Versioned schema changes; applied migrations are recorded in the database's `migrations` table. |
| `tests/` | PHPUnit unit and HTTP feature tests. |
| `vendor/` | Composer-managed dependencies; do not edit these to customize application behavior. |

```text
Postman / Flutter
  -> web server (HTTPS terminates here, or at a reverse proxy)
  -> public/index.php
  -> Composer autoloader and bootstrap/app.php
  -> HTTP kernel and global middleware, including CORS
  -> router: api/v1 prefix + /health route
  -> api middleware group
  -> route closure creates a JSON response
  -> response middleware adds applicable headers
  -> client receives HTTP 200 and JSON
```

The API middleware group does not start browser sessions by default. Health has no authentication middleware or database query. A healthy response proves Laravel's HTTP pipeline works; database availability is verified separately.

The version prefix lives in one place so future routes cannot accidentally omit `v1`. Do not repeat `/api/v1` in `routes/api.php`. The route name `api.v1.health` is an internal label for URL generation, not the source of the URL.

## Run locally with Laragon

Start MySQL in Laragon and open the Laragon terminal. If ordinary PowerShell cannot find PHP or Composer, use this machine's installed paths:

```powershell
$env:Path = 'C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64;C:\laragon\bin\composer;' + $env:Path
Set-Location C:\laragon\www\greenride-api
php -v
composer -V
```

This changes PATH for the current shell only. Adjust the PHP folder after upgrading Laragon's PHP.

This existing checkout already has dependencies and the migrated database. Run:

```sh
php artisan config:clear
php artisan route:list --path=api -v
php artisan migrate:status
php artisan test --compact
php artisan serve --host=127.0.0.1 --port=8000
```

`config:clear` discards cached configuration. `route:list` shows URLs and middleware. `migrate:status` reads migration history. `serve` runs the local HTTP server; keep that terminal open.

For a fresh clone only, run `composer install`. If `.env` does not exist, copy `.env.example` to `.env` and run `php artisan key:generate`. Set the actual database credentials, create the database if necessary, then run:

```sh
php artisan config:clear
php artisan migrate
```

`key:generate` creates Laravel's application encryption key, not an API token. `migrate` applies pending schema changes. Do not reset the database or seed users for this step. No Node/Vite build is needed for health JSON.

Sanctum/API support already exists, so `install:api` need not be rerun. Laravel Boost was added as a development dependency because the original `AGENTS.md` required it. `boost.json` records the Codex guidance selection; `AGENTS.md` contains the generated rules. Its setup command was `php artisan boost:install --guidelines --no-interaction`; it is not needed to serve API requests.

## MySQL verification

The existing local `.env` selects `mysql`, host `127.0.0.1`, port `3307`, and database `greenride_db`. Keep your actual `DB_USERNAME` and `DB_PASSWORD` there. The committed `.env.example` is a production-oriented cPanel template; replace its placeholder database values before using it.

`config/database.php` already supports MySQL with `utf8mb4` and strict mode, so its driver configuration needs no changes. Its SQLite fallback remains a framework default; `.env` explicitly selects MySQL. PHPUnit selects in-memory SQLite for isolation.

On a new machine, create the database through your MySQL client if necessary:

```sql
CREATE DATABASE IF NOT EXISTS greenride_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run:

```sh
php artisan config:clear
php artisan migrate:status
php artisan tinker
```

Inside Tinker:

```php
DB::connection()->getDriverName(); // Expected: "mysql"
DB::connection()->getDatabaseName(); // Expected: "greenride_db"
DB::selectOne('SELECT 1 AS connected'); // Expected: connected = 1
exit
```

Successful `migrate:status` confirms a connection and readable migration history. `SELECT 1` confirms query execution. Connection refused usually means MySQL is stopped or the host/port is wrong; access denied means credentials or privileges need correction; unknown database means the database name or existence needs correction.

## Deploy on cPanel

Use PHP 8.3 or newer in cPanel's MultiPHP Manager. Create a MySQL database and user in **MySQL Databases**, grant the user all privileges on that database, and note the cPanel-prefixed names. Set the domain's document root to the Laravel `public/` directory, for example:

```text
/home/CPANEL_USER/greenride-api/public
```

From cPanel Terminal, run these commands from the project directory:

```sh
cp .env.example .env
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Before running Artisan, edit `.env` and set `APP_URL` to the HTTPS domain, keep `APP_DEBUG=false`, and replace `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` with the cPanel values. cPanel MySQL normally uses `DB_HOST=localhost` and `DB_PORT=3306`. Set `CORS_ALLOWED_ORIGINS` to the exact Flutter web origin(s), separated by commas; native Flutter clients do not require CORS. The production template uses file sessions/cache and a synchronous queue so it does not require Redis or a long-running worker on shared hosting.

If an earlier `php artisan migrate` stopped while creating `failed_jobs`, MySQL may have left `jobs`, `job_batches`, and `failed_jobs` behind even though the migration was not recorded. On a new, empty deployment, remove only those partial tables in phpMyAdmin or MySQL, then rerun the migration:

```sql
DROP TABLE IF EXISTS `failed_jobs`, `job_batches`, `jobs`;
```

```sh
php artisan migrate --force
```

Do not run that `DROP TABLE` statement on a database that already contains queue data.

Make `storage/` and `bootstrap/cache/` writable by the PHP process. If the application later serves user-uploaded files, run `php artisan storage:link` if symlinks are enabled by the host. Do not upload `.env` to Git or expose the project root as the document root.

Verify the deployment with:

```text
GET https://your-domain.example/api/v1/health
```

It should return HTTP 200 with `{"success":true,"message":"GreenRide API is running"}`. Do not run `db:seed` on an existing production database unless you explicitly want demo data.

During foundation verification, MySQL reported version 8.4.11 and `SELECT 1` returned 1. All four existing migrations were marked **Ran**:

- `0001_01_01_000000_create_users_table`: starter users, password reset tokens, and sessions.
- `0001_01_01_000001_create_cache_table`: database cache and locks.
- `0001_01_01_000002_create_jobs_table`: queue jobs, batches, and failed jobs.
- `2026_09_06_131059_create_personal_access_tokens_table`: Sanctum token storage for future authentication.

No migrations or database records were changed during Step 1. Step 2 reuses this schema for users and their access tokens.

## Postman health test

- Method: **GET**
- URL: `http://127.0.0.1:8000/api/v1/health`
- Header: `Accept: application/json`
- Authorization: **No Auth**
- Body: **none**

Expected status: **200 OK**. Expected `Content-Type`: **application/json**.

```json
{
  "success": true,
  "message": "GreenRide API is running"
}
```

In the request's **Scripts > Post-response**, add:

```javascript
pm.test('Health returns HTTP 200', function () {
    pm.response.to.have.status(200);
});

pm.test('Health returns the expected JSON', function () {
    pm.expect(pm.response.headers.get('Content-Type')).to.include('application/json');
    pm.expect(pm.response.json()).to.deep.equal({
        success: true,
        message: 'GreenRide API is running'
    });
});
```

Additional checks: `GET /api/v1/missing` returns JSON 404 even without `Accept`; `POST /api/v1/health` returns JSON 405; the removed `/api/user` route returns JSON 404.

## CORS, Flutter, and HTTPS

`config/cors.php` covers `api/*`. Laravel's global `HandleCors` middleware handles CORS headers and OPTIONS preflights. No extra package or manual OPTIONS route is needed.

- `CORS_ALLOWED_ORIGINS=*` retains Laravel's permissive default for development. The same default applies when this setting is absent from the existing `.env`.
- For Flutter web, specify comma-separated frontend origins, such as `CORS_ALLOWED_ORIGINS=http://localhost:5000,http://127.0.0.1:5000`. Origins include scheme, host, and port, without a path or trailing slash. Keep the web development port fixed or update this setting when it changes.
- CORS permits all methods and request headers, including future `Authorization` and `Content-Type` headers. Routing still decides which methods an endpoint accepts.
- Cookie credentials are disabled (`supports_credentials=false`). Stateful SPA authentication middleware is not enabled. Native Flutter bearer tokens use an `Authorization` header; browser session authentication would need a separate design.
- Native Flutter and Postman do not enforce browser CORS. CORS matters for Flutter web and is not authentication or access control.

After changing origins, run `php artisan config:clear`. For a preflight check, send `OPTIONS /api/v1/health` with:

```text
Origin: http://localhost:5000
Access-Control-Request-Method: GET
Access-Control-Request-Headers: authorization,content-type
```

Expect 204 and matching CORS headers. With the wildcard default, `Access-Control-Allow-Origin` is `*`; with an explicit allowed origin, it is that origin. A disallowed origin gets no matching allow-origin header, so the browser blocks access. With one configured origin, Laravel can send that fixed origin even to other callers; the browser still requires it to match the caller's origin.

Artisan's local server uses HTTP. Deployment needs HTTPS with a valid certificate on the web server or reverse proxy, a document root pointing to `public/`, the HTTPS base URL in `APP_URL`, `APP_DEBUG=false`, and actual Flutter web origins. Setting `APP_URL=https://...` alone does not enable TLS. Review trusted proxy settings for the chosen hosting environment. This step does not configure a deployment server or certificate.

A physical phone needs a reachable computer/LAN address; its `localhost` refers to itself. Plan device networking when Flutter is introduced.

## Step 2: token authentication

| Method | URL | Access | Success status |
| --- | --- | --- | --- |
| POST | `/api/v1/auth/register` | Public; throttled | 201 |
| POST | `/api/v1/auth/login` | Public; throttled | 200 |
| GET | `/api/v1/auth/me` | `auth:sanctum` | 200 |
| POST | `/api/v1/auth/logout` | `auth:sanctum` | 200 |

Registration and login share Laravel's built-in limit of 10 requests per minute per IP. A 429 response includes `Retry-After`; wait that many seconds before retrying.

### Registration and login lifecycle

The web server sends requests to `public/index.php`. Laravel loads configuration, boots providers, runs global middleware, and matches the API route. Route middleware applies throttling to registration/login. Laravel then resolves the controller's type-hinted FormRequest, normalizes email to lowercase, authorizes public access, and validates input before invoking the controller.

`RegisterRequest` requires a name, a valid unique email, a password, and matching `password_confirmation`. The password requires at least 12 characters, uppercase/lowercase letters, a number, and a symbol. Passwords cannot contain null bytes or exceed 72 bytes because the current hashing driver is bcrypt. Unicode is permitted, but its characters can use multiple bytes.

The controller creates the user from only `name`, `email`, and `password`. The existing `User` model's `hashed` cast hashes the password when it is assigned; password confirmation is never stored. The controller creates a Sanctum token in the same database transaction. A failure rolls back both operations. `UserResource` selects the public fields and the controller returns the success envelope with HTTP 201.

`LoginRequest` validates email/password shape and bcrypt's input limits. It does not apply the registration strength policy again, so a future policy change does not prevent existing users from logging in. The controller queries by email and uses `Hash::check` against the stored hash. An unknown email and an incorrect password produce the same 401 response. On success, the controller updates the password hash if the configured hashing cost has changed, creates another token, and returns HTTP 200. Other access tokens remain valid.

### How Sanctum identifies the user

`HasApiTokens` gives `User` its `tokens()`, `createToken()`, and `currentAccessToken()` methods. `createToken()` returns a random plaintext token once, while the database stores a SHA-256 hash of its secret. The returned value has the form `id|secret`; the client must send the entire value.

For a protected request, `auth:sanctum` extracts `Authorization: Bearer <token>`, looks up its token row, checks the secret hash and expiration, and loads the related user. `config/sanctum.php` sets `guard` to an empty array, disabling the session fallback so this API uses Bearer tokens. `$request->user()` is the authenticated identity. Sending `user_id` in a body or query string does not select the account.

`me` serializes that user through `UserResource`. `logout` deletes only `currentAccessToken()`. The next request using that token receives 401, while other tokens for the same account remain valid. Tokens retain Sanctum's default of no automatic expiration; logout revokes them. There is no refresh-token endpoint in this step.

### Postman requests

Use `base_url=http://127.0.0.1:8000/api/v1`. All requests should send `Accept: application/json`. Requests with JSON bodies also send `Content-Type: application/json`. Select **No Auth** for registration/login, and **Bearer Token** for me/logout.

**POST `{{base_url}}/auth/register`**, raw JSON:

```json
{
  "name": "GreenRide Student",
  "email": "student@example.com",
  "password": "GreenRide!2026Pass",
  "password_confirmation": "GreenRide!2026Pass"
}
```

Expected HTTP 201:

```json
{
  "success": true,
  "message": "Registration successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "GreenRide Student",
      "email": "student@example.com"
    },
    "access_token": "id|secret",
    "token_type": "Bearer"
  }
}
```

IDs and tokens vary. Copy `data.access_token` into a Postman variable called `register_token`.

**POST `{{base_url}}/auth/login`**, raw JSON:

```json
{
  "email": "student@example.com",
  "password": "GreenRide!2026Pass"
}
```

Expected HTTP 200 with the same `data` structure, a new token, and message `Login successful.` Copy that token into `login_token`.

**GET `{{base_url}}/auth/me`**, no body, Bearer Token `{{login_token}}`:

```json
{
  "success": true,
  "message": "Authenticated user retrieved.",
  "data": {
    "user": {
      "id": 1,
      "name": "GreenRide Student",
      "email": "student@example.com"
    }
  }
}
```

**POST `{{base_url}}/auth/logout`**, no body, Bearer Token `{{login_token}}`:

```json
{
  "success": true,
  "message": "Logged out successfully."
}
```

Manually call `me` again with `login_token`: expect 401. Repeat with `register_token`: expect 200. This verifies that logout revoked only one token. Logout with `register_token` afterward if you want to revoke it too.

### Expected errors

- **422**: invalid request data, duplicate registration email, missing/mismatched confirmation, or an invalid password. Laravel returns `message` and field-specific `errors`; fix the indicated fields.
- **401**, invalid login: `{"success":false,"message":"Invalid email or password."}`.
- **401**, missing/invalid/revoked Bearer token: Laravel returns `{"message":"Unauthenticated."}`. Use a valid complete token.
- **429**: the public authentication request limit was reached. Follow `Retry-After`.
- **500**: an unexpected application/infrastructure error. Read `storage/logs/laravel.log`; a MySQL connection error means verifying the running server and `.env` credentials. Expected validation and authentication errors are not converted into 500 responses.

Success responses extend the foundation's `success`/`message` convention with `data`. Framework errors retain the existing Laravel JSON format, rather than a global custom exception layer. User responses never include passwords, password hashes, remember tokens, or token-table details. Responses containing tokens or user details use `Cache-Control: no-store`.

A manual request without an `Accept` header initially produced `Route [login] not defined` (500). Laravel's authentication middleware attempted its default browser-login redirect before the JSON exception handler could respond. `bootstrap/app.php` now calls `redirectGuestsTo(null)`, allowing the existing API JSON handler to return 401 for missing or revoked tokens even without `Accept`. No browser login route is needed.

### Inspect MySQL

Connect with your MySQL client, select `greenride_db`, and run these read-only queries:

```sql
SELECT id, name, email, created_at, updated_at FROM users;

SELECT id, name, email, CHAR_LENGTH(password) AS password_hash_length,
       LEFT(password, 4) AS password_hash_prefix
FROM users;

SELECT id, tokenable_type, tokenable_id, name, abilities,
       last_used_at, expires_at, created_at,
       CHAR_LENGTH(token) AS token_hash_length
FROM personal_access_tokens;
```

With the current bcrypt driver, a stored password hash is 60 characters and normally starts with `$2y$`. Sanctum's token hash is 64 hexadecimal characters. The plaintext token is not recoverable from that table. `tokenable_id` points to the user ID and `tokenable_type` identifies `App\Models\User`; this is a polymorphic relationship. Calling `me` updates `last_used_at`. Logging out removes the row for the token used on that request, not the user row.

### Commands and existing feature tests

No packages or migrations are needed for Step 2. After pulling these changes, run:

```sh
php artisan config:clear
php artisan route:list --path=api/v1/auth -vv
php artisan migrate:status
php artisan test --compact --testsuite=Feature
php artisan serve --host=127.0.0.1 --port=8000
```

The existing feature suite checks the welcome page; it does not verify authentication. No automated authentication tests were created, as requested. Use the manual Postman sequence above to exercise this step.

## Architecture checkpoints

Be able to explain these distinctions:

1. A **route** maps a method/path to a handler; **middleware** processes requests/responses around the handler; a **controller** can organize more involved handlers later.
2. The API version prefix is applied by `bootstrap/app.php`; `routes/api.php` only declares `/health`.
3. HTTP status, headers, and JSON have different roles. `Accept` requests a response format; `Content-Type` describes the body being sent. Health uses a success envelope; errors currently use Laravel's default JSON error format.
4. Configuration selects infrastructure; migrations define schema; models interact with records. Health success does not imply database availability.
5. FormRequests validate input, the controller coordinates authentication, the model hashes passwords and relates tokens, and the resource controls user output.
6. Authentication identifies a caller; authorization controls permissions; CORS governs browser cross-origin access; HTTPS encrypts transport.
7. Trace AI-generated changes through these files and verify both HTTP behavior and database connectivity.

References: [Laravel API routing](https://github.com/laravel/docs/blob/13.x/routing.md), [Laravel Sanctum](https://github.com/laravel/docs/blob/13.x/sanctum.md), and [MDN CORS](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/CORS).
