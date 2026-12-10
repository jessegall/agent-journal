<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ApproveRule;

use App\Support\Resolver\Attributes\Lock;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Approves the rule once, under its row lock, and notifies listeners once that has committed.
 *
 * @deprecated
 */
final readonly class ApproveRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Rule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private RuleResolver $rule,

    ) {}

    public function handle(ApproveRuleCommand $command): void
    {
        $rule = $this->rule->byId($command->ruleId)->resolve();

        $rule->approve($command->owner());
    }
}
