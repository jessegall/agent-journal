<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ApproveRule;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Rule::class, [
    new IdScope(new EntryValue('command.ruleId')),
])]

// ----------[ Class ]----------

/**
 * Approves the rule once, under its row lock, and notifies listeners once that has committed.
 */
final readonly class ApproveRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Rule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private RuleResolver $rule,

    ) {}

    public function handle(ApproveRuleCommand $command): void
    {
        $rule = $this->rule->resolve();
        $rule->approveBy($command->dispatchedBy(), $command->owner());
    }
}
