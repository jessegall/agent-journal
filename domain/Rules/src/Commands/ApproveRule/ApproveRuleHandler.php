<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ApproveRule;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Approves the rule once, under its row lock, and notifies listeners once that has committed.
 */
final readonly class ApproveRuleHandler extends RuleCommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private RuleResolver $ruleResolver) {}

    public function handle(ApproveRuleCommand $command): void
    {
        $rule = $this->ruleResolver->byId($command->ruleId)->one()->resolve();
        $rule->approveBy($command->dispatchedBy(), $command->owner());
    }
}
