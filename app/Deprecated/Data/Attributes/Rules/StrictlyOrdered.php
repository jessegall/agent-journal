<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use App\Deprecated\Data\Validation\Rules\StrictlyOrderedRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a list be in the order its items' compare method gives, with no two items equal.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class StrictlyOrdered extends CustomValidationAttribute
{
    public function getRules(ValidationPath $path): object
    {
        return new StrictlyOrderedRule();
    }
}
