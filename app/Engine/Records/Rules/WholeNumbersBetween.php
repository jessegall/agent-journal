<?php

declare(strict_types=1);

namespace App\Engine\Records\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

/**
 * Refuses a list holding anything but whole numbers from the lowest to the highest.
 */
final readonly class WholeNumbersBetween implements ValidationRule
{
    public function __construct(private int $lowest, private int $highest) {}

    /**
     * Fails the property when one of its values is no whole number in the range.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ((array) $value as $each) {
            if (! $this->isInRange($each)) {
                $fail(__('core.engine.records.rules.whole_numbers_between.validate', [
                    'lowest' => $this->lowest,
                    'highest' => $this->highest,
                ]));

                return;
            }
        }
    }

    /**
     * Whether the value is a whole number from the lowest to the highest.
     */
    private function isInRange(mixed $each): bool
    {
        return is_int($each) && $each >= $this->lowest && $each <= $this->highest;
    }
}
