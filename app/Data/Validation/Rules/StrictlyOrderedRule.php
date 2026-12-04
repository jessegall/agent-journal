<?php

declare(strict_types=1);

namespace App\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a list whose items, compared by their own compare method, are not each strictly after the one before: an item
 * out of order, or two items that compare equal.
 */
final readonly class StrictlyOrderedRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        $items = array_values($value);

        foreach (array_keys($items) as $index) {
            if ($index > 0 && $items[$index - 1]->compare($items[$index]) >= 0) {
                $fail('The :attribute must be in order, each item once.');

                return;
            }
        }
    }
}
