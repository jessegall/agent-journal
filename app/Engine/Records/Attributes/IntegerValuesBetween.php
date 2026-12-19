<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Marks a list or map whose every value is a whole number from the lowest to the highest, such as the weight given to
 * each memory.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class IntegerValuesBetween extends CustomValidationAttribute implements ValidationRule
{
    public function __construct(public readonly int $lowest, public readonly int $highest) {}

    /**
     * The rules that check the property is an array and every value of it lies in the range.
     *
     * @param  ValidationPath  $path
     * @return list<string|ValidationRule>
     */
    #[Override]
    public function getRules(ValidationPath $path): array
    {
        return ['array', $this];
    }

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
