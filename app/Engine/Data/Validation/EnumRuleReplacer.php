<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use BackedEnum;
use Override;
use Spatie\LaravelData\Attributes\Validation\Enum;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Checks each property that holds an enum with the short rule.
 */
final class EnumRuleReplacer implements RuleInferrer
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        /**
         * @var class-string<BackedEnum>|null $type
         */
        $type = $property->type->type->findAcceptedTypeForBaseType(BackedEnum::class);

        if ($type !== null) {
            $rules->add(new Enum($type, new ShortEnumRule($type)));
        }

        return $rules;
    }
}
