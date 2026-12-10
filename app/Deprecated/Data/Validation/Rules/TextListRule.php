<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a value that is not a list of texts, or holds an empty text or one past the character limit.
 *
 * @deprecated
 */
final readonly class TextListRule implements ValidationRule
{
    public function __construct(private int|null $characterLimit = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isAllowedTextList($value)) {
            return;
        }

        $fail('The :attribute must be a list of texts that are not empty and not too long.');
    }

    private function isAllowedText(mixed $item): bool
    {
        if ($this->isInvalidText($item)) {
            return false;
        }

        return $this->characterLimit === null || mb_strlen($item) <= $this->characterLimit;
    }

    /** @phpstan-assert-if-true =array<array-key, mixed> $value */
    private function isAllowedTextList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, $this->isAllowedText(...));
    }

    /** @phpstan-assert-if-false =string $item */
    private function isInvalidText(mixed $item): bool
    {
        return ! is_string($item) || $item === '';
    }
}
