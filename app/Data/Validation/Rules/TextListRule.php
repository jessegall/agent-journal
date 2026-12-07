<?php

declare(strict_types=1);

namespace App\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a value that is not a list of texts, or holds an empty text or one past the character limit.
 */
final readonly class TextListRule implements ValidationRule
{
    public function __construct(private int|null $characterLimit = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) && array_is_list($value) && array_all($value, $this->isAllowedText(...))) {
            return;
        }

        $fail('The :attribute must be a list of texts that are not empty and not too long.');
    }

    private function isAllowedText(mixed $item): bool
    {
        if (! is_string($item) || $item === '') {
            return false;
        }

        return $this->characterLimit === null || mb_strlen($item) <= $this->characterLimit;
    }
}
