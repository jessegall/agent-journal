<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Marks a list or map whose every value is a whole number from the lowest to the highest, such as the weight given to
 * each memory.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class IntegerValuesBetween extends CustomValidationAttribute
{
    public function __construct(public readonly int $lowest, public readonly int $highest) {}

    /**
     * The rules that check the property is an array and every value of it lies in the range.
     *
     * @return list<string|ValidationRule>
     */
    public function getRules(ValidationPath $path): array
    {
        $lowest = $this->lowest;
        $highest = $this->highest;

        return [
            'array',
            new class($lowest, $highest) implements ValidationRule
            {
                public function __construct(private readonly int $lowest, private readonly int $highest) {}

                /**
                 * Fails the property when one of its values is no whole number in the range.
                 */
                public function validate(string $attribute, mixed $value, Closure $fail): void
                {
                    foreach ((array) $value as $each) {
                        $isInRange = is_int($each) && $each >= $this->lowest && $each <= $this->highest;

                        if (! $isInRange) {
                            $fail("Every value of :attribute is a whole number from {$this->lowest} to {$this->highest}.");

                            return;
                        }
                    }
                }
            },
        ];
    }
}
