<?php

declare(strict_types=1);

namespace App\Data\Attributes\Rules;

use App\Data\Validation\Rules\UlidListRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a value be a list of ULIDs.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class UlidList extends CustomValidationAttribute
{
    public function getRules(ValidationPath $path): object
    {
        return new UlidListRule();
    }
}
