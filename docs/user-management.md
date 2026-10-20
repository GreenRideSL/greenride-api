# User management

The existing Flutter User Management, Add User and Edit User screens use these
authenticated, administrator-only endpoints under `/api/v1`:

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/users` | Paginated users; optional `q`, `role`, `page`, `per_page` |
| POST | `/users` | Create a Rider or Provider |
| PATCH | `/users/{id}` | Update name, email and optional photo; role is immutable |
| DELETE | `/users/{id}` | Delete account data and tokens; self-deletion is forbidden |

Create requires name, unique email, role, password and password_confirmation.
Passwords follow the existing registration rules: 12 characters minimum,
uppercase, lowercase, numbers, symbols and a 72-byte maximum. Photo updates use
multipart POST with `_method=PATCH` for PHP upload compatibility.

Photos must be square (1:1), JPEG/PNG/WebP, up to 10 MB and 4096 pixels per side.
The server strips metadata, flattens transparency onto white, and saves a JPEG
of at most 200 KiB, reducing quality/dimensions as necessary. Smaller photos are
not padded. PHP GD is required. Replaced/deleted photos are removed from storage.

For deployment, run `php artisan migrate --force` and `php artisan storage:link`.
Ensure `APP_URL` matches the public backend origin, GD is enabled, and
`storage/app/public` is writable and persists across deployments.

For local Chrome development, start the API from this directory in PowerShell:

```powershell
$env:APP_URL = 'http://127.0.0.1:8000'
php artisan serve --host=127.0.0.1 --port=8000
```

Select `GreenRide - Chrome (local API)` in the Flutter project's VS Code launch
configurations. Existing hosted launch targets remain available. Sign in with
an administrator account from the local database. Hosted use requires deploying
the updated backend and its migration before launching the updated app.
