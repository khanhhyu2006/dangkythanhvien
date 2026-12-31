<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Carbon;

class VietnameseDate
{
    /**
     * Strictly parse a date string in Vietnamese (dd/mm/yyyy) or ISO (yyyy-mm-dd) format.
     */
    public static function parse(?string $value): ?Carbon
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $trimmed);
            } catch (\Throwable) {
                continue;
            }
            $errors = Carbon::getLastErrors();
            if ($date !== false && (! is_array($errors) || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        return null;
    }

    /**
     * Normalize a user-supplied date into ISO Y-m-d for storage.
     */
    public static function toStorage(?string $value): ?string
    {
        return self::parse($value)?->format('Y-m-d');
    }

    /**
     * Format a stored or submitted date into Vietnamese dd/mm/yyyy for display.
     */
    public static function toDisplay(?string $value): string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        return self::parse($trimmed)?->format('d/m/Y') ?? $trimmed;
    }

    /**
     * Laravel validation rule accepting strict dd/mm/yyyy, dd-mm-yyyy, or yyyy-mm-dd dates.
     */
    public static function validationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || self::parse($value) === null) {
                $fail('Mục :attribute phải đúng định dạng ngày/tháng/năm (dd/mm/yyyy).');
            }
        };
    }
}
