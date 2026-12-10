<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use App\Deprecated\Data\Validation\Rules\AtLeastSumOfRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a number be at least the sum of the named field over the items of the sibling list.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class AtLeastSumOf extends CustomValidationAttribute
{
    public function __construct(public readonly string $list, public readonly string $field) {}

    public function getRules(ValidationPath $path): object
    {
        return new AtLeastSumOfRule($this->list, $this->field);
    }
}
