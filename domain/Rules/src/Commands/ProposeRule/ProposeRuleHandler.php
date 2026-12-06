<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ProposeRule;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;

final readonly class ProposeRuleHandler extends RuleCommandHandler
{
    public function __construct(#[Resolver]
        private RuleResolver $ruleResolver) {}

    /**
     * @throws RuleMissing when the rule it would replace does not exist
     */
    public function handle(ProposeRuleCommand $command): string
    {
        if ($command->replacesRuleId !== null) {
            $missing = RuleMissing::withId($command->replacesRuleId);
            $this->ruleResolver->ofId($command->replacesRuleId)->refusing($missing)->one()->resolve();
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
