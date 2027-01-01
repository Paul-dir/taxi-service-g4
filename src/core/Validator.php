<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Validator.php
 */

namespace App\Core;

/**
 * Reusable Input Validator returning clear field-level error messages.
 */
class Validator
{
    private array $errors = [];

    public function required(array $data, array $fields): self
    {
        foreach ($fields as $field) {
            $val = $data[$field] ?? null;
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $this->errors[$field] = sprintf('%s is required.', $field);
            }
        }
        return $this;
    }

    public function email(array $data, string $field): self
    {
        $val = (string) ($data[$field] ?? '');
        if ($val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Invalid email address format.';
        }
        return $this;
    }

    public function minLength(array $data, string $field, int $min): self
    {
        $val = (string) ($data[$field] ?? '');
        if ($val !== '' && mb_strlen($val) < $min) {
            $this->errors[$field] = sprintf('%s must be at least %d characters.', $field, $min);
        }
        return $this;
    }

    public function numericRange(array $data, string $field, float $min, ?float $max = null): self
    {
        if (!isset($data[$field]) || $data[$field] === '') {
            return $this;
        }
        if (!is_numeric($data[$field])) {
            $this->errors[$field] = sprintf('%s must be numeric.', $field);
            return $this;
        }
        $num = (float) $data[$field];
        if ($num < $min || ($max !== null && $num > $max)) {
            $this->errors[$field] = $max !== null
                ? sprintf('%s must be between %s and %s.', $field, $min, $max)
                : sprintf('%s must be at least %s.', $field, $min);
        }
        return $this;
    }

    public function inArray(array $data, string $field, array $allowed): self
    {
        if (!isset($data[$field]) || $data[$field] === '') {
            return $this;
        }
        if (!in_array((string) $data[$field], $allowed, true)) {
            $this->errors[$field] = sprintf('%s must be one of: %s.', $field, implode(', ', $allowed));
        }
        return $this;
    }

    public function dateTime(array $data, string $field): self
    {
        $val = trim((string) ($data[$field] ?? ''));
        if ($val === '') {
            return $this;
        }
        $ts = strtotime($val);
        if ($ts === false) {
            $this->errors[$field] = sprintf('%s must be a valid date/time (e.g. 2026-12-25 09:00:00).', $field);
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
