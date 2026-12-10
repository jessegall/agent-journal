<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Fails a value that is not a list of ULIDs.
 *
 * @deprecated
 */
final readonly class UlidListRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isUlidList($value)) {
            return;
        }

        $fail('The :attribute must be a list of ULIDs.');
    }

    private static function isUlid(mixed $item): bool
    {
        return is_string($item) && Str::isUlid($item);
    }

    /** @phpstan-assert-if-true =array<array-key, mixed> $value */
    private function isUlidList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, self::isUlid(...));
    }
}
