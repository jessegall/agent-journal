<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a list whose items, compared by their own compare method, are not each strictly after the one before: an item
 * out of order, or two items that compare equal.
 *
 * @deprecated
 */
final readonly class StrictlyOrderedRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isValueArray($value)) {
            return;
        }

        $items = array_values($value);

        foreach (array_keys($items) as $index) {
            if ($this->hasUnorderedItem($index, $items)) {
                $fail('The :attribute must be in order, each item once.');

                return;
            }
        }
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $value */
    private function isValueArray(mixed $value): bool
    {
        return is_array($value);
    }

    /** @param  array<array-key, mixed>  $items */
    private function hasUnorderedItem(int $index, array $items): bool
    {
        return $index > 0 && $items[$index - 1]->compare($items[$index]) >= 0;
    }
}
