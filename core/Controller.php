<?php

namespace Core;

abstract class Controller
{
    protected function json(array $data, int $status = 200): string
    {
        return Response::json($data, $status);
    }

    protected function success(mixed $data = null, string $message = 'Success', int $status = 200): string
    {
        return Response::success($data, $message, $status);
    }

    protected function error(string $message = 'Error', int $status = 400, mixed $errors = null): string
    {
        return Response::error($message, $status, $errors);
    }

    protected function paginated(array $paginatedData, string $message = 'Success'): string
    {
        return Response::paginated($paginatedData, $message);
    }

    protected function request(): Request
    {
        return Application::getInstance()->request;
    }

    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);

            foreach ($fieldRules as $rule) {
                if ($rule === 'required' && (empty($data[$field]) && $data[$field] !== '0')) {
                    $errors[$field][] = "The {$field} field is required.";
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (isset($data[$field]) && strlen($data[$field]) < $min) {
                        $errors[$field][] = "The {$field} must be at least {$min} characters.";
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (isset($data[$field]) && strlen($data[$field]) > $max) {
                        $errors[$field][] = "The {$field} may not be greater than {$max} characters.";
                    }
                }

                if ($rule === 'email' && isset($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "The {$field} must be a valid email address.";
                }

                if ($rule === 'numeric' && isset($data[$field]) && !is_numeric($data[$field])) {
                    $errors[$field][] = "The {$field} must be a number.";
                }
            }
        }

        return $errors;
    }
}
