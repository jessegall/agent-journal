<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation;

use App\Deprecated\Data\Attributes\Rules\TextOrArray;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Leaves out the text and the array rule a field marked TextOrArray would get from its two types, so its own rule
 * accepts either one.
 *
 * @deprecated
 */
final class TextOrArrayRuleBuilder implements RuleInferrer
{
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        if ($property->attributes->has(TextOrArray::class)) {
            $rules->removeType(StringType::class, ArrayType::class);
        }

        return $rules;
    }
}
