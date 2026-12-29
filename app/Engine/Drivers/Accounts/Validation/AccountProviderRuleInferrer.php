<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Validation;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Override;
use Spatie\LaravelData\Attributes\Validation\Rule;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Checks that a field that holds an account provider is sent the key of one the journal has.
 */
final readonly class AccountProviderRuleInferrer implements RuleInferrer
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        if ($property->type->type->acceptsType(AccountProvider::class)) {
            $rules->add(new Rule(new ListedAccountProvider()));
        }

        return $rules;
    }
}
