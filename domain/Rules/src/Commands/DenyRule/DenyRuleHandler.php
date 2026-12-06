<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DenyRule;

use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Denies the rule once, under its row lock, and notifies listeners once that has committed.
 */
final readonly class DenyRuleHandler extends RuleCommandHandler
{
    public function handle(DenyRuleCommand $command): void
    {
        $rule = RuleResolver::byId($command->ruleId)->locked()->one()->resolve();
        $rule->deny();
    }
}
