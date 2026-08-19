# auth-rbac — PHP Role-Based Access Control (Subtask 2)

Core PHP + MySQL RBAC system with two roles: `internal_bd` and `external_client`.
Database name: **`auth_rbac`** (see note below on the hyphen).

## Folder structure

```
auth-rbac/
├── config/
│   └── db.php                 # PDO connection
├── includes/
│   └── jwt.php                # minimal dependency-free HS256 JWT encode/decode
├── middleware/
│   ├── auth_middleware.php    # authentication ("who are you?")
│   └── role_middleware.php    # authorization ("what can you access?")
├── auth/
│   ├── login.php              # session login (web)
│   ├── logout.php
│   └── api_login.php          # returns a JWT (for API testing)
├── internal/
│   └── dashboard.php          # protected: internal_bd only
├── client/
│   └── dashboard.php          # protected: external_client only
├── api/
│   └── internal-data.php      # example JWT-protected API route
└── database/
    ├── schema.sql             # CREATE DATABASE + users table
    └── seed.php                # creates the 2 test users (run once in browser)
```

## Why database name is `auth_rbac`, not `auth-rbac`

MySQL allows hyphens in identifiers only if you wrap them in backticks
(`` `auth-rbac` ``) *everywhere* — every query, every tool, every backup
script. That's fragile and non-standard, so this project uses the
underscore form `auth_rbac`. If you specifically need the literal
hyphenated name, open `database/schema.sql` and `config/db.php` and swap
`auth_rbac` for `` `auth-rbac` `` (with backticks) in both places — nothing
else in the code needs to change.

## Authentication middleware (`middleware/auth_middleware.php`)

Answers **"Who are you?"** only — it does not decide what you can access.

- For a normal browser page: checks `$_SESSION['user_id']`. If missing → redirect to `login.php`.
- For an API request (an `Authorization: Bearer <token>` header, or `Accept: application/json`): validates the JWT signature and expiry. If missing/invalid → `401 Unauthorized` JSON.
- On success, it **re-fetches the user's role from the database** (never trusts the session or the JWT claim blindly) and exposes it as `$GLOBALS['auth_user']`.

## Role middleware (`middleware/role_middleware.php`)

Answers **"What are you allowed to access?"** — always runs `requireAuth()` first.

```php
$user = requireRole('internal_bd');
$user = requireRole('external_client');
$user = requireRole(['internal_bd', 'external_client']); // multiple roles allowed
```

If the authenticated user's server-side role isn't in the allowed list → `403 Forbidden`.
The role is never taken from a form field, query string, cookie, or JSON body — only
from the fresh DB row `auth_middleware.php` just loaded.

## `internal_bd`

Internal BD team role. Can access `/internal/dashboard.php` and the example
`/api/internal-data.php`. Cannot access `/client/dashboard.php` (per the spec:
"DENY or restrict" — this implementation denies it, matching the strict
least-privilege interpretation).

## `external_client`

External client role. Can access `/client/dashboard.php` only. Denied from
`/internal/dashboard.php` and internal API routes.

## 401 vs 403

- **401 Unauthorized** — the system doesn't know who you are (no session / no valid token).
- **403 Forbidden** — the system knows exactly who you are, but your role doesn't permit this resource.

## Setup on XAMPP / localhost

1. Copy the `auth-rbac` folder into `htdocs/` (path becomes `htdocs/auth-rbac/`).
2. Start Apache + MySQL in the XAMPP control panel.
3. Import the schema:
   - phpMyAdmin → Import → `database/schema.sql`, **or**
   - CLI: `mysql -u root -p < database/schema.sql`
4. In your browser, visit `http://localhost/auth-rbac/database/seed.php` once — this creates the two test users with properly bcrypt-hashed passwords.
5. Visit `http://localhost/auth-rbac/auth/login.php` to log in via session.

## Testing

| # | Scenario | Steps | Expected |
|---|----------|-------|----------|
| 1 | Internal user | Login `internal@example.com` / `password123` | Redirected to internal dashboard, "ALLOW" |
| 2 | External client | Login `client@example.com` / `password123` | Redirected to client dashboard, "ALLOW" |
| 3 | Client → internal page | While logged in as client, visit `/internal/dashboard.php` | `403 Forbidden` |
| 4 | Unauthenticated | Log out, visit `/internal/dashboard.php` directly | Redirect to login (web) |
| 5 | Valid JWT, wrong role | See below | `403 Forbidden` |

**Test 5 (JWT/API):**

```bash
# 1. Get a token for the client (external_client) user
curl -X POST http://localhost/auth-rbac/auth/api_login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"client@example.com","password":"password123"}'
# -> {"token":"<JWT>","role":"external_client"}

# 2. Use that token against the internal-only API route
curl -H "Authorization: Bearer <JWT>" -H "Accept: application/json" \
  http://localhost/auth-rbac/api/internal-data.php
# -> HTTP 403 Forbidden

# 3. No token at all
curl -H "Accept: application/json" http://localhost/auth-rbac/api/internal-data.php
# -> HTTP 401 Unauthorized
```

## Security notes

- Passwords hashed with `password_hash()` / verified with `password_verify()` (bcrypt).
- All DB queries use PDO prepared statements.
- Authentication always runs before authorization (`requireRole()` calls `requireAuth()` internally).
- Role is always re-read from the database server-side — never trusted from client input.
- `includes/jwt.php` is a minimal educational HS256 implementation for local testing.
  For anything beyond localhost/practice, swap it for a maintained library
  (e.g. `firebase/php-jwt` via Composer) and move `JWT_SECRET` into an
  environment variable instead of hardcoding it.
