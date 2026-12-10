<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a text longer than the byte limit, counted in bytes rather than characters.
 *
 * @deprecated
 */
final readonly class MaxBytesRule implements ValidationRule
{
    public function __construct(private int $byteLimit) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->needsNoSizeValidation($value)) {
            return;
        }

        $fail("The :attribute may hold at most {$this->byteLimit} bytes.");
    }

    /** @phpstan-assert-if-false =string $value */
    private function needsNoSizeValidation(mixed $value): bool
    {
        return ! is_string($value) || strlen($value) <= $this->byteLimit;
    }
}
