<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Attributes\Rules;

use App\Deprecated\Data\Validation\Rules\SelectedFromRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a value be the named field of one item of the sibling list.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class SelectedFrom extends CustomValidationAttribute
{
    public function __construct(public readonly string $list, public readonly string $field) {}

    public function getRules(ValidationPath $path): object
    {
        return new SelectedFromRule($this->list, $this->field);
    }
}
