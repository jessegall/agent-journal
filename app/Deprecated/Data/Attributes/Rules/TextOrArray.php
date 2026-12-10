<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use App\Deprecated\Data\Validation\Rules\TextOrArrayRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a value be either a text or an array, for a field one sender fills with text and another with an object;
 * the rules its two types would infer, asking it to be both, are left out by TextOrArrayRuleBuilder.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class TextOrArray extends CustomValidationAttribute
{
    public function getRules(ValidationPath $path): object
    {
        return new TextOrArrayRule();
    }
}
