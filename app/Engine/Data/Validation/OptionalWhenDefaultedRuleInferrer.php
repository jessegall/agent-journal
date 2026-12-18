<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use App\Engine\Options\Option;
use Override;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * A field with a default value can be left out, and its default is taken; an Option can be left out too, as none. Both are
 * checked only when they are sent.
 */
final class OptionalWhenDefaultedRuleInferrer implements RuleInferrer
{
    /**
     * Makes such a field optional: no longer required, checked only when it is sent.
     */
    #[Override]
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        if ($this->isOptional($property)) {
            $rules->removeType(Required::class);

            $rules->prepend(new Sometimes());
        }

        return $rules;
    }

    /**
     * Whether the field declares a default value or holds an Option.
     */
    private function isOptional(DataProperty $property): bool
    {
        return $property->hasDefaultValue || $property->type->type->acceptsType(Option::class);
    }
}
