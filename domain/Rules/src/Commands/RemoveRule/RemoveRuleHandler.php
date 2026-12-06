<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\RemoveRule;

use App\Support\Resolver\Attributes\Locked;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

/**
 * Removes the rule under its row lock and notifies listeners once that has committed.
 */
final readonly class RemoveRuleHandler extends RuleCommandHandler
{
    public function __construct(#[Locked]
        private RuleResolver $ruleResolver) {}

    public function handle(RemoveRuleCommand $command): void
    {
        $rule = $this->ruleResolver->oneById($command->ruleId)->resolve();
        $rule->remove();
    }
}
