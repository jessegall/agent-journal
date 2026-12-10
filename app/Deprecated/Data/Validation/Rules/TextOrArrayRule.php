<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a value that is neither a text nor an array, for a field a driver sends in either shape.
 *
 * @deprecated
 */
final readonly class TextOrArrayRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isTextOrArray($value)) {
            return;
        }

        $fail('The :attribute must be a text or an array.');
    }

    /** @phpstan-assert-if-false !=string $value */
    private function isTextOrArray(mixed $value): bool
    {
        return is_string($value) || is_array($value);
    }
}
