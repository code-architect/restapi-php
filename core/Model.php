<?php

namespace Core;

use PDO;

abstract class Model
{
    protected static string $table      = '';
    protected static string $primaryKey = 'id';

    protected static function db(): PDO
    {
        return Database::connect();
    }

    public static function all(): array
    {
        $table = static::$table;
        $stmt  = static::db()->query("SELECT * FROM `{$table}`");
        return $stmt->fetchAll();
    }

    public static function find(int|string $id): ?array
    {
        $table = static::$table;
        $pk    = static::$primaryKey;
        $stmt  = static::db()->prepare("SELECT * FROM `{$table}` WHERE `{$pk}` = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function where(string $column, mixed $value): array
    {
        $table = static::$table;
        $stmt  = static::db()->prepare("SELECT * FROM `{$table}` WHERE `{$column}` = ?");
        $stmt->execute([$value]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int|string
    {
        $table        = static::$table;
        $columns      = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $stmt         = static::db()->prepare("INSERT INTO `{$table}` ({$columns}) VALUES ({$placeholders})");
        $stmt->execute(array_values($data));
        return static::db()->lastInsertId();
    }

    public static function update(int|string $id, array $data): int
    {
        $table = static::$table;
        $pk    = static::$primaryKey;
        $set   = implode(', ', array_map(fn($c) => "`{$c}` = ?", array_keys($data)));
        $stmt  = static::db()->prepare("UPDATE `{$table}` SET {$set} WHERE `{$pk}` = ?");
        $stmt->execute([...array_values($data), $id]);
        return $stmt->rowCount();
    }

    public static function delete(int|string $id): int
    {
        $table = static::$table;
        $pk    = static::$primaryKey;
        $stmt  = static::db()->prepare("DELETE FROM `{$table}` WHERE `{$pk}` = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public static function paginate(int $page = 1, int $perPage = 15): array
    {
        $table  = static::$table;
        $offset = ($page - 1) * $perPage;

        $stmt = static::db()->prepare("SELECT * FROM `{$table}` LIMIT ? OFFSET ?");
        $stmt->execute([$perPage, $offset]);
        $data = $stmt->fetchAll();

        $total = (int) static::db()->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();

        return [
            'data'         => $data,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $perPage),
        ];
    }

    public static function count(): int
    {
        $table = static::$table;
        return (int) static::db()->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }
}
