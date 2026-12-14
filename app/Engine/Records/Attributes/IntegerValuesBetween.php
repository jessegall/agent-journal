<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Records\Rules\WholeNumbersBetween;
use Attribute;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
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
     * @param  ValidationPath  $path
     * @return list<string|ValidationRule>
     */
    #[Override]
    public function getRules(ValidationPath $path): array
    {
        return [
            'array',
            new WholeNumbersBetween($this->lowest, $this->highest),
        ];
    }
}
