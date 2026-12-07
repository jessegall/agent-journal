<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\ProposeRule;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Rules\Commands\Support\RuleCommandHandler;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use PhpOption\Option;

final readonly class ProposeRuleHandler extends RuleCommandHandler
{
    /**
     * @param  RuleResolver<Option<Rule>>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('replacedRuleId')]
        private RuleResolver $rule,

    ) {}

    /**
     * @throws RuleMissing when the rule it would replace does not exist
     */
    public function handle(ProposeRuleCommand $command): Rule
    {
        $replacesRuleId = $command->replacesRuleId;

        if ($this->hasMissingPreviousRule($replacesRuleId)) {
            throw RuleMissing::withId($replacesRuleId);
        }

        return Rule::create(
            $command->text,
            $command->reason,
            $replacesRuleId,
            $command->actor(),
            $command->owner(),
        );
    }

    /** @phpstan-assert-if-true =string $ruleId */
    private function hasMissingPreviousRule(string|null $ruleId = null): bool
    {
        return $ruleId !== null && ! $this->rule->exists();
    }
}
