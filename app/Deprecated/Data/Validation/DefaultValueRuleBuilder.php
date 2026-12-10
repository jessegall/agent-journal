<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation;

use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * A field with a default value may be left out, and its default is taken: it is checked only when it is sent.
 *
 * @deprecated
 */
final class DefaultValueRuleBuilder implements RuleInferrer
{
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        if ($this->hasDefaultValue($property)) {
            $rules->removeType(Required::class);
            $rules->prepend(new Sometimes());
        }

        return $rules;
    }

    private function hasDefaultValue(DataProperty $property): bool
    {
        return (bool) ($property->hasDefaultValue);
    }
}
