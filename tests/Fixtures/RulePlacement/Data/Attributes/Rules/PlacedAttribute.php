<?php

declare(strict_types=1);

namespace Tests\Fixtures\RulePlacement\Data\Attributes\Rules;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;
use Tests\Fixtures\RulePlacement\Data\Validation\Rules\PlacedRule;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class PlacedAttribute extends CustomValidationAttribute
{
    public function getRules(ValidationPath $path): object
    {
        return new PlacedRule();
    }
}
