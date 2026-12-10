<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a list that holds one item twice: two equal items, or two items with the same value of the named field.
 *
 * @deprecated
 */
final readonly class DistinctListRule implements ValidationRule
{
    public function __construct(private string|null $field = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isValueArray($value)) {
            return;
        }

        $values = array_values($value);
        $compared = array_map($this->comparedValueOf(...), $values);

        if ($this->hasDuplicate($compared)) {
            $fail('The :attribute holds the same item twice.');
        }
    }

    private function comparedValueOf(mixed $item): mixed
    {
        if ($this->field === null) {
            return $item;
        }

        return data_get($item, $this->field);
    }

    /** @param list<mixed> $compared */
    private function hasDuplicate(array $compared): bool
    {
        foreach ($compared as $index => $item) {
            $precedingValues = array_slice($compared, 0, $index);

            if ($this->isDuplicateItem($item, $precedingValues)) {
                return true;
            }
        }

        return false;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $value */
    private function isValueArray(mixed $value): bool
    {
        return is_array($value);
    }

    /** @param  array<array-key, mixed>  $precedingValues */
    private function isDuplicateItem(mixed $item, array $precedingValues): bool
    {
        return in_array($item, $precedingValues);
    }
}
