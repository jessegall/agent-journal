<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Attributes\Rules;

use Attribute;
use Domain\Chat\Data\Validation\Rules\UlidListRule;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a value be a list of ULIDs.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class UlidList extends CustomValidationAttribute
{
    public function getRules(ValidationPath $path): object
    {
        return new UlidListRule();
    }
}
