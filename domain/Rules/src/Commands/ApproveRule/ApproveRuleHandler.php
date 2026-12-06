<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ApproveRule;

use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Approves the rule once, under its row lock, and notifies listeners once that has committed.
 */
final readonly class ApproveRuleHandler extends RuleCommandHandler
{
    public function handle(ApproveRuleCommand $command): void
    {
        $rule = RuleResolver::byId($command->ruleId)->locked()->one()->resolve();
        $rule->approveBy($command->dispatchedBy(), $command->owner());
    }
}
