<?php

namespace App\Controllers;

use Core\Controller;
use Core\Response;
use App\Models\User;

class UserController extends Controller
{
    /**
     * GET /users
     * GET /users?page=1&per_page=15
     */
    public function index(): string
    {
        $request = $this->request();
        $page    = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 15);

        if ($page > 1 || $request->has('per_page')) {
            return $this->paginated(User::paginate($page, $perPage), 'Users retrieved successfully');
        }

        return $this->success(User::all(), 'Users retrieved successfully');
    }

    /**
     * GET /users/{id}
     */
    public function show(string $id): string
    {
        $user = User::find((int) $id);

        if (!$user) {
            return $this->error('User not found', 404);
        }

        return $this->success($user);
    }

    /**
     * POST /users
     */
    public function store(): string
    {
        $data   = $this->request()->all();
        $errors = $this->validate($data, [
            'name'  => 'required|max:100',
            'email' => 'required|email|max:150',
        ]);

        if (!empty($errors)) {
            return $this->error('Validation failed', 422, $errors);
        }

        $id   = User::create([
            'name'  => $data['name'],
            'email' => $data['email'],
        ]);
        $user = User::find($id);

        return $this->success($user, 'User created successfully', 201);
    }

    /**
     * PUT /users/{id}
     */
    public function update(string $id): string
    {
        $user = User::find((int) $id);

        if (!$user) {
            return $this->error('User not found', 404);
        }

        $data   = $this->request()->all();
        $errors = $this->validate($data, [
            'name'  => 'max:100',
            'email' => 'email|max:150',
        ]);

        if (!empty($errors)) {
            return $this->error('Validation failed', 422, $errors);
        }

        $updateData = array_filter([
            'name'  => $data['name']  ?? null,
            'email' => $data['email'] ?? null,
        ], fn($v) => $v !== null);

        if (empty($updateData)) {
            return $this->error('No fields provided to update', 400);
        }

        User::update((int) $id, $updateData);
        $updated = User::find((int) $id);

        return $this->success($updated, 'User updated successfully');
    }

    /**
     * DELETE /users/{id}
     */
    public function destroy(string $id): string
    {
        $user = User::find((int) $id);

        if (!$user) {
            return $this->error('User not found', 404);
        }

        User::delete((int) $id);

        return $this->success(null, 'User deleted successfully');
    }
}
