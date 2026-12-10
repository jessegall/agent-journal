<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use App\Deprecated\Data\Validation\Rules\DistinctListRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a list hold each item once, compared whole or by the value of the named field.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class DistinctList extends CustomValidationAttribute
{
    public function __construct(public readonly string|null $field = null) {}

    public function getRules(ValidationPath $path): object
    {
        return new DistinctListRule($this->field);
    }
}
