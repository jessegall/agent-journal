<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DenyRule;

use App\Support\Resolver\Attributes\Lock;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Denies the rule once, under its row lock, and notifies listeners once that has committed.
 *
 * @deprecated
 */
final readonly class DenyRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Rule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private RuleResolver $rule,

    ) {}

    public function handle(DenyRuleCommand $command): void
    {
        $rule = $this->rule->byId($command->ruleId)->resolve();

        $rule->deny();
    }
}
