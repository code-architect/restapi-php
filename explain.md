# How This API Works — Full Flow Explanation

---

## 1. The Entry Point — `public/index.php`

Every HTTP request that reaches the server is funnelled into a **single file**: `public/index.php`.  
This is enforced by two `.htaccess` files (one at the root, one inside `public/`).

```
Browser → Apache → .htaccess rewrite → public/index.php
```

`public/index.php` does four things in order:

1. Loads **Composer's autoloader** → makes all `Core\` and `App\` classes available automatically via PSR-4.
2. Loads **environment variables** from `.env` via `vlucas/phpdotenv`.
3. Sets **CORS and Content-Type headers** globally.
4. Creates a `Core\Application` instance, loads `routes/api.php`, then calls `$app->run()`.

---

## 2. URL Rewriting — `.htaccess`

Two `.htaccess` files work together so you never need `index.php` in the URL.

**Root `.htaccess`** (for `http://localhost/php_restapi/...`):
```
Any request → public/index.php
```

**`public/.htaccess`** (for `http://localhost/php_restapi/public/...`):
```
Any request that is not a real file → index.php
```

Both files use Apache's `mod_rewrite`. Without these, the URL would have to be
`/public/index.php?url=/users` instead of just `/users`.

---

## 3. Application Bootstrap — `core/Application.php`

```
new Application()
  ├── new Request()   ← captures the current HTTP request
  └── new Router()    ← receives the request so it can match it later
```

`Application` stores a static reference to itself (`self::$instance`).  
Any code anywhere in the app can call `Application::getInstance()` to get
the running application — exactly like Laravel's `app()` helper.

---

## 4. Environment Variables — `core/helpers.php` + `.env`

`.env` holds all configuration that changes between environments
(local, staging, production) — database credentials, app name, CORS origin, etc.

The `env()` helper reads from `$_ENV` / `getenv()` and casts the value:

| `.env` value | PHP value     |
|--------------|---------------|
| `true`       | `(bool) true` |
| `false`      | `(bool) false`|
| `null`       | `null`        |
| anything else| `(string)`    |

**Never hard-code credentials.** Always use `env('DB_PASSWORD')`.

---

## 5. Routing — `core/Router.php` + `routes/api.php`

### Registration (routes/api.php)

```php
$app->router->get('/users',       'UserController@index');
$app->router->post('/users',      'UserController@store');
$app->router->get('/users/{id}',  'UserController@show');
```

Each call stores an entry: `[method, uri pattern, action]`.

### Dispatching (Router::dispatch)

When `$app->run()` is called, the router:

1. Reads the HTTP **method** (`GET`, `POST`, …) from the Request.
2. Reads the **URI** (`/users/5`) from the Request.
3. Loops through registered routes and converts `{id}` placeholders into
   named regex capture groups: `(?P<id>[^/]+)`.
4. When a match is found, the captured values become **positional parameters**
   passed to the controller method.
5. If no route matches → returns a `404 Route not found` JSON response.

### Action formats

| Format                    | Example                        |
|---------------------------|--------------------------------|
| Controller string         | `'UserController@show'`        |
| Closure                   | `function() { return ...; }`   |

For controller strings, the router resolves the fully-qualified class name
`App\Controllers\UserController`, instantiates it, and calls `show($id)`.

---

## 6. Request — `core/Request.php`

Wraps PHP superglobals into a clean object:

| Method                    | What it returns                              |
|---------------------------|----------------------------------------------|
| `method()`                | `GET`, `POST`, `PUT`, …                      |
| `uri()`                   | `/users/5` (strips script name prefix)       |
| `input('name')`           | Value from JSON body or `$_POST`             |
| `query('page')`           | Value from `$_GET`                           |
| `all()`                   | Merged `$_GET` + body                        |
| `has('email')`            | Whether the key exists in body or query      |
| `header('Authorization')` | A specific HTTP request header               |
| `bearerToken()`           | Strips `Bearer ` prefix from Authorization  |
| `ip()`                    | Client IP (respects proxy headers)           |

**JSON body parsing**: if the `Content-Type` is `application/json`,
the body is read from `php://input` and decoded — this is required because
`$_POST` does not capture JSON bodies.

---

## 7. Controllers — `core/Controller.php` + `app/Controllers/`

A controller handles one group of related endpoints.  
All controllers extend `Core\Controller`, which provides:

- `$this->request()` → the current Request object
- `$this->success($data, $message, $status)` → standard success JSON
- `$this->error($message, $status, $errors)` → standard error JSON
- `$this->paginated($data, $message)` → paginated JSON
- `$this->validate($data, $rules)` → simple input validation

### Validation rules

Rules are declared as a `field => 'rule1|rule2'` array:

```php
$errors = $this->validate($data, [
    'name'  => 'required|max:100',
    'email' => 'required|email|max:150',
]);

if (!empty($errors)) {
    return $this->error('Validation failed', 422, $errors);
}
```

Supported rules: `required`, `email`, `numeric`, `min:N`, `max:N`.

---

## 8. Models — `core/Model.php` + `app/Models/`

A model represents one database table.  
All models extend `Core\Model` and declare two properties:

```php
class User extends Model
{
    protected static string $table      = 'users';
    protected static string $primaryKey = 'id';
}
```

`Core\Model` provides static methods that generate and execute SQL:

| Method                          | SQL equivalent                              |
|---------------------------------|---------------------------------------------|
| `User::all()`                   | `SELECT * FROM users`                       |
| `User::find(5)`                 | `SELECT * FROM users WHERE id = 5`          |
| `User::where('email', 'a@b.c')`| `SELECT * FROM users WHERE email = ?`       |
| `User::create([...])`           | `INSERT INTO users (...) VALUES (...)`      |
| `User::update(5, [...])`        | `UPDATE users SET ... WHERE id = 5`         |
| `User::delete(5)`               | `DELETE FROM users WHERE id = 5`            |
| `User::paginate(2, 10)`         | `SELECT * ... LIMIT 10 OFFSET 10`           |
| `User::count()`                 | `SELECT COUNT(*) FROM users`                |

All queries use **prepared statements** (PDO `?` placeholders) to prevent SQL injection.

---

## 9. Database — `core/Database.php`

Implements a **singleton** PDO connection:

```
First call  → reads .env → opens PDO connection → stores in static $pdo
Later calls → returns the same $pdo (no new connection opened)
```

PDO is configured with:
- `ERRMODE_EXCEPTION` — query errors throw `PDOException` (caught & returned as JSON).
- `FETCH_ASSOC` — all results are plain associative arrays, no objects.
- `EMULATE_PREPARES = false` — real prepared statements for maximum security.

---

## 10. Response — `core/Response.php`

All responses follow the same JSON envelope so clients always know what to expect:

**Success:**
```json
{
    "success": true,
    "message": "Users retrieved successfully",
    "data": [ ... ]
}
```

**Error:**
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email must be a valid email address."]
    }
}
```

**Paginated:**
```json
{
    "success": true,
    "message": "Success",
    "data": [ ... ],
    "pagination": {
        "total": 100,
        "per_page": 15,
        "current_page": 2,
        "last_page": 7
    }
}
```

---

## 11. PSR-4 Autoloading — `composer.json`

```json
"autoload": {
    "psr-4": {
        "App\\":  "app/",
        "Core\\": "core/"
    },
    "files": [ "core/helpers.php" ]
}
```

| Class name                    | File path                           |
|-------------------------------|-------------------------------------|
| `Core\Router`                 | `core/Router.php`                   |
| `Core\Model`                  | `core/Model.php`                    |
| `App\Controllers\UserController` | `app/Controllers/UserController.php`|
| `App\Models\User`             | `app/Models/User.php`               |

`core/helpers.php` is loaded on every request because it contains plain
functions (`env`, `abort`, `base_path`) that are not classes and cannot be
autoloaded by PSR-4.

After adding any new class, or if you change the autoload section, run:
```bash
composer dump-autoload
```

---

## 12. Full Request Lifecycle — End to End

```
Browser: GET /users/3
         ↓
Apache:  mod_rewrite matches → public/index.php
         ↓
index.php:
  1. composer autoloader registered
  2. .env loaded
  3. CORS headers sent
  4. new Application()
       → new Request()   captures: method=GET, uri=/users/3
       → new Router()
  5. require routes/api.php
       → $app->router->get('/users/{id}', 'UserController@show') registered
  6. $app->run() → Router::dispatch()
       → pattern: #^/users/(?P<id>[^/]+)$#
       → matches! params: ['id' => '3']
       → instantiates UserController
       → calls UserController::show('3')
         ↓
UserController::show('3')
  → User::find(3)
      → Database::connect() returns PDO singleton
      → SELECT * FROM users WHERE id = 3
      → returns ['id'=>3, 'name'=>'Alice', 'email'=>'alice@example.com']
  → $this->success($user)
      → Response::success(...)
          → http_response_code(200)
          → header('Content-Type: application/json')
          → json_encode([...])
          ↓
Browser receives:
{
    "success": true,
    "message": "Success",
    "data": { "id": 3, "name": "Alice", "email": "alice@example.com" }
}
```

---

## 13. Adding a New Resource (Step-by-Step)

Say you want to add a `Post` resource.

**Step 1 — Migration** (`database/migrations/create_posts_table.sql`):
```sql
CREATE TABLE `posts` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`      VARCHAR(200) NOT NULL,
    `body`       TEXT         NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
);
```

**Step 2 — Model** (`app/Models/Post.php`):
```php
namespace App\Models;
use Core\Model;

class Post extends Model
{
    protected static string $table = 'posts';
}
```

**Step 3 — Controller** (`app/Controllers/PostController.php`):
```php
namespace App\Controllers;
use Core\Controller;
use App\Models\Post;

class PostController extends Controller
{
    public function index(): string
    {
        return $this->success(Post::all(), 'Posts retrieved');
    }

    public function show(string $id): string
    {
        $post = Post::find((int) $id);
        return $post ? $this->success($post) : $this->error('Not found', 404);
    }
}
```

**Step 4 — Routes** (`routes/api.php`):
```php
$app->router->get('/posts',      'PostController@index');
$app->router->get('/posts/{id}', 'PostController@show');
```

No further registration is needed — PSR-4 autoloading picks up the new files automatically.

---

## 14. File Reference

| File                              | Role                                         |
|-----------------------------------|----------------------------------------------|
| `public/index.php`                | Single entry point for all requests          |
| `public/.htaccess`                | Rewrites URLs inside public/                 |
| `.htaccess`                       | Rewrites root URLs into public/              |
| `.env` / `.env.example`           | Environment-specific configuration           |
| `composer.json`                   | Dependencies + PSR-4 autoload map            |
| `routes/api.php`                  | All route definitions                        |
| `core/Application.php`            | Bootstraps the app, holds singleton instance |
| `core/Router.php`                 | Route registration and URL dispatching       |
| `core/Request.php`                | HTTP request abstraction                     |
| `core/Response.php`               | JSON response helpers                        |
| `core/Database.php`               | PDO singleton, reads from .env               |
| `core/Model.php`                  | Base model with CRUD + pagination            |
| `core/Controller.php`             | Base controller with helpers + validation    |
| `core/helpers.php`                | Global functions: env(), abort(), paths      |
| `app/Controllers/UserController.php` | Handles /users endpoints                  |
| `app/Models/User.php`             | Maps to the `users` table                    |
| `database/migrations/*.sql`       | Schema definitions                           |
| `database/seeders/*.sql`          | Sample/seed data                             |
