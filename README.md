# PHP REST API

A lightweight, Lumen-inspired PHP REST API framework built from scratch with MVC architecture, PSR-4 autoloading, and a fluent router.

---

## Project Structure

```
php_restapi/
├── app/
│   ├── Controllers/        # HTTP controllers (extend Core\Controller)
│   │   └── UserController.php
│   └── Models/             # Database models (extend Core\Model)
│       └── User.php
├── core/                   # Framework internals
│   ├── Application.php     # Bootstraps the app
│   ├── Controller.php      # Base controller
│   ├── Database.php        # PDO singleton
│   ├── Model.php           # Base model with CRUD helpers
│   ├── Request.php         # HTTP request wrapper
│   ├── Response.php        # JSON response helpers
│   ├── Router.php          # Route registration & dispatching
│   └── helpers.php         # Global helper functions (env, abort, …)
├── database/
│   ├── migrations/         # SQL schema files
│   └── seeders/            # SQL seed data files
├── public/
│   ├── index.php           # Application entry point
│   └── .htaccess           # URL rewriting for Apache
├── routes/
│   └── api.php             # All route definitions
├── .env.example            # Environment variable template
├── .htaccess               # Root-level rewrite to public/
├── composer.json
└── README.md
```

---

## Requirements

- PHP >= 8.1
- Composer
- Apache with `mod_rewrite` enabled (XAMPP works out of the box)
- MySQL / MariaDB

---

## Installation

### 1. Clone / copy the project

Place the project inside your web server root, e.g.:

```
D:\xampp\htdocs\sand_box\my_r_n_d\php_restapi\
```

### 2. Install dependencies

```bash
cd D:\xampp\htdocs\sand_box\my_r_n_d\php_restapi
composer install
```

### 3. Configure environment

```bash
cp .env.example .env
```

Open `.env` and update your database credentials:

```env
APP_NAME="PHP REST API"
APP_URL=http://localhost/sand_box/my_r_n_d/php_restapi/public

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=myapi_test
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Create the database

Open **phpMyAdmin** (or any MySQL client) and run:

```sql
CREATE DATABASE myapi_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then run the migration:

```bash
mysql -u root myapi_test < database/migrations/create_users_table.sql
```

Or paste the contents of [database/migrations/create_users_table.sql](database/migrations/create_users_table.sql) directly in phpMyAdmin.

### 5. (Optional) Seed sample data

```bash
mysql -u root myapi_test < database/seeders/UsersSeeder.sql
```

### 6. Start Apache

Launch **XAMPP Control Panel** and start **Apache** (and **MySQL**).

---

## Usage

The API is available at:

```
http://localhost/sand_box/my_r_n_d/php_restapi/public
```

### Endpoints

| Method   | Endpoint         | Description        |
|----------|------------------|--------------------|
| GET      | `/`              | Health check       |
| GET      | `/users`         | List all users     |
| GET      | `/users/{id}`    | Get a single user  |
| POST     | `/users`         | Create a user      |
| PUT      | `/users/{id}`    | Replace a user     |
| PATCH    | `/users/{id}`    | Update a user      |
| DELETE   | `/users/{id}`    | Delete a user      |

### Pagination

```
GET /users?page=2&per_page=10
```

### Request body (JSON)

```json
{
    "name": "Alice Johnson",
    "email": "alice@example.com"
}
```

### Response envelope

All responses follow a consistent structure:

```json
{
    "success": true,
    "message": "Users retrieved successfully",
    "data": [ ... ]
}
```

Error responses:

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["The email must be a valid email address."]
    }
}
```

---

## Adding New Resources

### 1. Create a model

```php
// app/Models/Post.php
namespace App\Models;
use Core\Model;

class Post extends Model
{
    protected static string $table      = 'posts';
    protected static string $primaryKey = 'id';
}
```

### 2. Create a controller

```php
// app/Controllers/PostController.php
namespace App\Controllers;
use Core\Controller;
use App\Models\Post;

class PostController extends Controller
{
    public function index(): string
    {
        return $this->success(Post::all(), 'Posts retrieved');
    }
}
```

### 3. Register routes

```php
// routes/api.php
$app->router->get('/posts',      'PostController@index');
$app->router->get('/posts/{id}', 'PostController@show');
```

---

## Available Helper Methods

### `Core\Model` (static)

| Method                             | Description                     |
|------------------------------------|---------------------------------|
| `Model::all()`                     | Fetch all rows                  |
| `Model::find($id)`                 | Find by primary key             |
| `Model::where($column, $value)`    | Filter by column                |
| `Model::create($data)`             | Insert and return new ID        |
| `Model::update($id, $data)`        | Update by primary key           |
| `Model::delete($id)`               | Delete by primary key           |
| `Model::paginate($page, $perPage)` | Paginated results               |
| `Model::count()`                   | Total row count                 |

### `Core\Response` (static)

| Method                                      | Status |
|---------------------------------------------|--------|
| `Response::success($data, $message, $code)` | 200    |
| `Response::error($message, $code, $errors)` | 4xx    |
| `Response::json($array, $code)`             | any    |
| `Response::paginated($paginatedData)`       | 200    |
| `Response::noContent()`                     | 204    |

### `Core\Controller` (protected)

| Method                                   | Description                          |
|------------------------------------------|--------------------------------------|
| `$this->request()`                       | Access the current Request object    |
| `$this->validate($data, $rules)`         | Validate input, returns errors array |
| `$this->success($data, $msg, $status)`   | Success JSON response                |
| `$this->error($msg, $status, $errors)`   | Error JSON response                  |
| `$this->paginated($data, $msg)`          | Paginated JSON response              |

### Validation rules

`required`, `email`, `numeric`, `min:N`, `max:N` — combine with `|`:

```php
$this->validate($data, [
    'name'  => 'required|max:100',
    'email' => 'required|email',
]);
```

---

## License

MIT
