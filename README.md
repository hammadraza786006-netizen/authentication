# PHP Auth + RBAC — Subtask 1: Session & JWT Authentication

Core PHP + MySQL (no framework). Implements **two** independent authentication
methods against the same `users` table:

1. **Session-based auth** — for normal browser pages (register/login/dashboard).
2. **JWT auth** — for API clients, using `firebase/php-jwt`.

```
php-auth-rbac/
├── .env.example        <- copy to .env and fill in secrets
├── composer.json
├── config/
│   ├── config.php       (loads .env, defines constants)
│   └── database.php     (PDO connection)
├── database/
│   └── schema.sql        (creates DB + users table + sample users)
├── auth/
│   ├── session_auth.php  (loginUser, logoutUser, isLoggedIn, getCurrentUser, requireLogin)
│   └── jwt_auth.php      (generateJwt, validateJwt)
├── middleware/
│   └── jwt_middleware.php (reads Authorization header, enforces 401)
├── public/                <- put this as your web root / DocumentRoot
│   ├── index.php
│   ├── register.php
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php      (protected page)
│   └── css/style.css
└── api/
    ├── login.php           (POST -> returns JWT)
    ├── register.php        (POST -> creates a user, optional)
    └── protected.php       (GET, requires Bearer token)
```

---

## 1. Setup on XAMPP (localhost)

1. **Copy the project** into your XAMPP `htdocs` folder, e.g.:
   ```
   C:\xampp\htdocs\php-auth-rbac\      (Windows)
   /Applications/XAMPP/htdocs/php-auth-rbac/   (Mac)
   ```

2. **Start Apache and MySQL** from the XAMPP Control Panel.

3. **Create the database.**
   - Open `http://localhost/phpmyadmin`
   - Click **Import**, choose `database/schema.sql`, click **Go**.
   - This creates the `php_auth_rbac` database, the `users` table, and
     2 sample users (see below).
   - *(Or via CLI: `mysql -u root -p < database/schema.sql`)*

4. **Install the JWT library with Composer.**
   Open a terminal in the project folder and run:
   ```bash
   composer install
   ```
   This downloads `firebase/php-jwt` into a `vendor/` folder and creates
   `vendor/autoload.php`, which `auth/jwt_auth.php` requires. If you don't
   have Composer yet: https://getcomposer.org/download/

5. **Create your `.env` file.**
   ```bash
   cp .env.example .env
   ```
   Then edit `.env`:
   - `DB_USER` / `DB_PASS` — your MySQL credentials (XAMPP default is
     user `root`, empty password).
   - `JWT_SECRET` — replace with a long random string, e.g. generate one:
     ```bash
     php -r "echo bin2hex(random_bytes(32));"
     ```

6. **Browse to the app:**
   ```
   http://localhost/php-auth-rbac/public/
   ```
   You'll land on the login page.

### Sample accounts (from schema.sql)
| Email | Password | Role |
|---|---|---|
| internal@example.com | password123 | internal_bd |
| client@example.com | password123 | external_client |

---

## 2. Exactly which files you need to configure

| File | What to change |
|---|---|
| `.env` (create from `.env.example`) | `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `JWT_SECRET` |
| `database/schema.sql` | Only if you want different/no sample users |
| Nothing else needs editing | All PHP files read config through `config/config.php` |

You should **never** need to hard-code a secret directly inside `login.php`,
`api/login.php`, `jwt_middleware.php`, etc. — they all pull from the
constants defined in `config/config.php`, which itself reads `.env`.

---

## 3. How Session Authentication works

1. `login.php` collects email + password and calls `loginUser($pdo, $email, $password)`.
2. Inside `loginUser()`:
   - The user row is fetched by email via a **PDO prepared statement**
     (`WHERE email = :email` — never string-concatenated, so it's safe
     from SQL injection).
   - `password_verify($password, $user['password'])` checks the submitted
     password against the bcrypt hash stored in the DB. Plain-text
     passwords are never stored — `password_hash()` is used at
     registration time.
   - On success, `session_regenerate_id(true)` issues a fresh session ID
     (prevents session fixation), and `$_SESSION['user_id']`,
     `$_SESSION['email']`, `$_SESSION['role']` are set.
3. PHP stores the session data server-side and gives the browser a
   cookie (`PHPSESSID`) referencing it. That cookie is `httponly`, so
   client-side JavaScript can't read it.
4. Any page that must be "protected" (like `dashboard.php`) calls
   `requireLogin()` at the very top. That function checks
   `isset($_SESSION['user_id'])`; if false, it redirects to
   `login.php` and calls `exit` so nothing further on the page runs.
5. `logout.php` calls `logoutUser()`, which empties `$_SESSION`,
   expires the session cookie, and calls `session_destroy()`.

**In short:** the server remembers who you are (in the session store),
and the browser just carries a pointer (the session cookie) to that
memory. This is why it's called "stateful" authentication.

---

## 4. How JWT Authentication works

1. A client sends `POST /api/login.php` with `{ "email", "password" }`.
2. The server verifies the credentials exactly like session login
   (`password_verify` against the DB row).
3. On success, `generateJwt($user)` builds a payload:
   ```json
   {
     "iat": 1737000000,
     "exp": 1737003600,
     "sub": 1,
     "data": { "id": 1, "email": "internal@example.com", "role": "internal_bd" }
   }
   ```
   and signs it with `JWT_SECRET` using HMAC-SHA256 (`HS256`) via
   `Firebase\JWT\JWT::encode()`. The result is a compact string like
   `xxxxx.yyyyy.zzzzz` (header.payload.signature) returned as
   `{ "success": true, "token": "..." }`.
4. The client stores that token (e.g. in memory or `localStorage` on
   its side) and sends it on every subsequent request in the header:
   ```
   Authorization: Bearer xxxxx.yyyyy.zzzzz
   ```
5. `middleware/jwt_middleware.php`'s `authenticateRequest()` runs on
   protected endpoints (e.g. `api/protected.php`):
   - Reads the `Authorization` header.
   - Extracts the token after `Bearer `.
   - Calls `JWT::decode()`, which re-computes the signature using the
     server's secret and compares it to the one in the token (rejects
     tampering), and checks `exp` against the current time (rejects
     expired tokens).
   - On any failure it immediately responds `401 Unauthorized` with a
     JSON error and stops the script (`exit`).
   - On success, it returns the decoded user data so the endpoint
     knows who's calling.

**In short:** the server doesn't store anything about "logged in"
clients. The token itself is the proof — anyone holding a valid,
unexpired, correctly-signed token is treated as authenticated. This is
why it's called "stateless" authentication.

---

## 5. Session vs. JWT — key differences

| | Session | JWT |
|---|---|---|
| Where is auth state stored? | Server-side (PHP session store) | Client-side (inside the token itself) |
| What does the browser hold? | A small opaque cookie (`PHPSESSID`) | The full token (usually in a header) |
| Statefulness | Stateful — server must remember sessions | Stateless — server verifies signature only |
| Typical use case | Server-rendered web pages | APIs, mobile apps, SPAs, microservices |
| Revoking access immediately | Easy — delete the session server-side | Hard — token is valid until it expires (needs a blocklist for instant revoke) |
| Scaling across multiple servers | Needs shared session storage (DB/Redis) | Naturally stateless, easy to scale |
| Expiration | Session lifetime / inactivity timeout | `exp` claim baked into the token |

Both methods verify the *same* `users` table and the *same*
`password_hash()`/`password_verify()` logic — they only differ in how
the "you're logged in" fact is remembered between requests.

---

## 6. Testing checklist

You can test with a browser for the session flow, and `curl` /
Postman for the JWT flow.

**Test 1 — Valid session login**
```
Visit /public/login.php
email: internal@example.com
password: password123
-> redirected to dashboard.php, shows your name/email/role
```

**Test 2 — Wrong password rejected**
```
Same email, wrong password -> "Invalid email or password." shown, no redirect.
```

**Test 3 — Logged-out user blocked from protected page**
```
Open /public/dashboard.php in a private/incognito window (no session cookie)
-> redirected to login.php
```

**Test 4 — API login returns JWT**
```bash
curl -X POST http://localhost/php-auth-rbac/api/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"internal@example.com","password":"password123"}'
```
Expected:
```json
{"success":true,"token":"eyJ0eXAiOi..."}
```

**Test 5 — Valid JWT accesses protected API**
```bash
curl http://localhost/php-auth-rbac/api/protected.php \
  -H "Authorization: Bearer <paste token from Test 4>"
```
Expected:
```json
{"success":true,"message":"You accessed a protected endpoint!","user":{...}}
```

**Test 6 — Missing JWT -> 401**
```bash
curl -i http://localhost/php-auth-rbac/api/protected.php
```
Expected: HTTP status `401 Unauthorized`, JSON `{"success":false,"error":"Missing bearer token..."}`.

**Test 7 — Invalid/expired JWT -> 401**
```bash
curl -i http://localhost/php-auth-rbac/api/protected.php \
  -H "Authorization: Bearer this.is.not.valid"
```
Expected: HTTP status `401 Unauthorized`.
To test expiry specifically, temporarily set `JWT_EXPIRY_SECONDS=1` in
`.env`, get a token, wait 2 seconds, then call `api/protected.php`.

---

## 7. Notes on security choices

- Passwords are hashed with `password_hash()` (bcrypt by default) and
  checked with `password_verify()` — never compared or stored as
  plain text.
- All SQL queries use **PDO prepared statements** with bound
  parameters — no string concatenation of user input into SQL.
- `PDO::ATTR_EMULATE_PREPARES => false` forces *real* prepared
  statements at the MySQL protocol level.
- Session cookie is `httponly` (blocks JS access) and `samesite=Lax`.
- `session_regenerate_id(true)` on login prevents session fixation.
- The JWT secret lives only in `.env` → `config/config.php`; no file
  hard-codes it directly.
- Login error messages are intentionally generic ("Invalid email or
  password") for both session and JWT login, so an attacker can't use
  the error to figure out which emails are registered.
