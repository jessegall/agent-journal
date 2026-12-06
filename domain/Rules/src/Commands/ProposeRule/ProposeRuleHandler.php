<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ProposeRule;

use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(Rule::class, [
    new IdScope(new EntryValue('command.replacedRuleId')),
])]

// ----------[ Class ]----------

final readonly class ProposeRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Option<Rule>>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION)]
        private RuleResolver $rule,

    ) {}

    /**
     * @throws RuleMissing when the rule it would replace does not exist
     */
    public function handle(ProposeRuleCommand $command): string
    {
        if ($command->replacesRuleId !== null && ! $this->rule->exists()) {
            throw RuleMissing::withId($command->replacesRuleId);
        }

        return Rule::create(
            $command->text,
            $command->reason,
            $command->replacesRuleId,
            $command->dispatchedBy(),
            $command->owner(),
        )->getKey();
    }
}
