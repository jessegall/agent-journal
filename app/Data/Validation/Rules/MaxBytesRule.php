<?php

declare(strict_types=1);

namespace App\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a text longer than the byte limit, counted in bytes rather than characters.
 */
final readonly class MaxBytesRule implements ValidationRule
{
    public function __construct(private int $byteLimit) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) <= $this->byteLimit) {
            return;
        }

        $fail("The :attribute may hold at most {$this->byteLimit} bytes.");
    }
}
