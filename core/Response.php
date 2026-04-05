<?php

namespace Core;

class Response
{
    public static function json(array $data, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json');
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public static function success(mixed $data = null, string $message = 'Success', int $status = 200): string
    {
        return self::json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    public static function error(string $message = 'Error', int $status = 400, mixed $errors = null): string
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return self::json($payload, $status);
    }

    public static function noContent(): string
    {
        http_response_code(204);
        return '';
    }

    public static function paginated(array $paginatedData, string $message = 'Success'): string
    {
        return self::json([
            'success'      => true,
            'message'      => $message,
            'data'         => $paginatedData['data'],
            'pagination'   => [
                'total'        => $paginatedData['total'],
                'per_page'     => $paginatedData['per_page'],
                'current_page' => $paginatedData['current_page'],
                'last_page'    => $paginatedData['last_page'],
            ],
        ]);
    }
}
