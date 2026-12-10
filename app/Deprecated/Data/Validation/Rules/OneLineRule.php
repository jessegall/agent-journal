<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a text with a line break between two words; leading and trailing blanks and line breaks pass.
 *
 * @deprecated
 */
final readonly class OneLineRule implements ValidationRule
{
    private const string BREAK_INSIDE_TEXT = '/\S[^\S\r\n]*[\r\n]\s*\S/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->needsNoLineValidation($value)) {
            return;
        }

        $fail('The :attribute must be one line; remove its line breaks.');
    }

    /** @phpstan-assert-if-false =string $value */
    private function needsNoLineValidation(mixed $value): bool
    {
        return ! is_string($value) || preg_match(self::BREAK_INSIDE_TEXT, $value) !== 1;
    }
}
