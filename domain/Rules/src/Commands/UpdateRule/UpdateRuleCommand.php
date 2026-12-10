<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\UpdateRule;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Rules\Commands\RuleCommand;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Models\Rule;

/**
 * Changes a rule.
 */
final readonly class UpdateRuleCommand extends RuleCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Rule::class)]
        public string $ruleId,
        public UpdateRuleData $data,
    ) {}
}
