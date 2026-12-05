<?php

declare(strict_types=1);

namespace Tests\Fixtures\RuleLocation\Support;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;
use Tests\Fixtures\RuleLocation\Data\Validation\Rules\PlacedRule;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class LooseAttribute extends CustomValidationAttribute
{
    public function getRules(ValidationPath $path): object
    {
        return new PlacedRule();
    }
}
