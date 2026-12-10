<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use App\Deprecated\Data\Validation\Rules\TextListRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a value be a list of texts, none empty, each at most the character limit when one is given.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class TextList extends CustomValidationAttribute
{
    public function __construct(public readonly int|null $characterLimit = null) {}

    public function getRules(ValidationPath $path): object
    {
        return new TextListRule($this->characterLimit);
    }
}
