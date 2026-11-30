<?php
declare(strict_types=1);

namespace App\Services;

final class Validator
{
    public static function entity(string $entity, array $input, bool $isUpdate = false): array
    {
        $definition = EntityCatalog::get($entity);
        $values = [];
        $errors = [];

        foreach ($definition['fields'] as $name => $field) {
            $value = trim((string) ($input[$name] ?? ''));
            if ($name === 'password' && $isUpdate && $value === '') {
                $values[$name] = '';
                continue;
            }
            if (($field['required'] ?? false) && $value === '') {
                $errors[$name] = $field['label'] . ' is required.';
                continue;
            }
            if ($value === '') {
                $values[$name] = $value;
                continue;
            }
            if (isset($field['max']) && strlen($value) > $field['max']) {
                $errors[$name] = $field['label'] . ' is too long.';
                continue;
            }

            if ($name === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$name] = 'Enter a valid email address.';
            } elseif ($name === 'password' && strlen($value) < 10) {
                $errors[$name] = 'Password must be at least 10 characters.';
            } elseif (in_array($name, ['phone', 'client_phone'], true)
                && !preg_match('/^[0-9+().\-\s]{7,30}$/', $value)) {
                $errors[$name] = 'Enter a valid phone number.';
            } elseif (in_array($name, ['hourly_rate', 'duration', 'amount'], true)) {
                if (!is_numeric($value)) {
                    $errors[$name] = $field['label'] . ' must be a number.';
                } else {
                    $number = (float) $value;
                    if ($number < (float) ($field['min'] ?? 0)
                        || (isset($field['max']) && $number > (float) $field['max'])) {
                        $errors[$name] = $field['label'] . ' is outside the allowed range.';
                    } else {
                        $values[$name] = $value;
                    }
                }
            } elseif ($name === 'event_date') {
                $date = \DateTime::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) {
                    $errors[$name] = 'Enter a valid event date.';
                }
            } elseif ($name === 'photo_url') {
                if (!filter_var($value, FILTER_VALIDATE_URL)
                    || !in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                    $errors[$name] = 'Enter a valid HTTP or HTTPS photo URL.';
                }
            } elseif (in_array($name, ['photographer_id', 'booking_id', 'user_id'], true)) {
                if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 1) {
                    $errors[$name] = 'Choose a valid ' . strtolower($field['label']) . '.';
                }
            } elseif (isset($field['values']) && !in_array($value, $field['values'], true)) {
                $errors[$name] = 'Choose a valid ' . strtolower($field['label']) . '.';
            } elseif ($name === 'username' && !preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $value)) {
                $errors[$name] = 'Use 3–60 letters, numbers, dots, underscores or hyphens.';
            }

            $values[$name] = $value;
        }

        return [$values, $errors];
    }
}
