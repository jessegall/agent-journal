<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use Override;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * A field with a default value may be left out, and its default is taken: it is checked only when it is sent.
 */
final class OptionalWhenDefaultedRuleInferrer implements RuleInferrer
{
    /**
     * Makes a field with a default value optional: no longer required, checked only when it is sent.
     */
    #[Override]
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        if ($this->hasDefaultValue($property)) {
            $rules->removeType(Required::class);
            $rules->prepend(new Sometimes());
        }

        return $rules;
    }

    /**
     * Whether the field declares a default value.
     */
    private function hasDefaultValue(DataProperty $property): bool
    {
        return (bool) ($property->hasDefaultValue);
    }
}
