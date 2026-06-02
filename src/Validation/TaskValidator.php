<?php

declare(strict_types=1);

namespace App\Validation;

use Respect\Validation\Exceptions\NestedValidationException;
use Respect\Validation\Validator as v;

final class TaskValidator
{
    private const STATUSES = ['new', 'in_progress', 'done', 'cancelled'];

    /**
     * @return array<string, string>
     */
    public static function validateCreate(array $data): array
    {
        $errors = [];

        try {
            v::key('title', v::stringType()->notEmpty()->length(1, 255))
                ->key('requester', v::stringType()->notEmpty()->length(1, 255))
                ->key('description', v::optional(v::stringType()), false)
                ->key('assignee_id', v::optional(v::intVal()->min(1)), false)
                ->assert($data);
        } catch (NestedValidationException $e) {
            foreach ($e->getMessages() as $field => $message) {
                $errors[$field] = $message;
            }
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    public static function validateUpdate(array $data): array
    {
        if ($data === []) {
            return ['body' => 'At least one field (status or assignee_id) is required'];
        }

        $errors = [];

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], self::STATUSES, true)) {
                $errors['status'] = 'Must be one of: ' . implode(', ', self::STATUSES);
            }
        }

        if (array_key_exists('assignee_id', $data)) {
            if ($data['assignee_id'] !== null && (!is_int($data['assignee_id']) || $data['assignee_id'] < 1)) {
                $errors['assignee_id'] = 'Must be a positive integer or null';
            }
        }

        return $errors;
    }

    public static function isValidStatus(?string $status): bool
    {
        return $status === null || in_array($status, self::STATUSES, true);
    }
}
