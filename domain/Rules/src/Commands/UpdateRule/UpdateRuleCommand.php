<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\UpdateRule;

use App\Engine\Bus\Attributes\Target;
use Domain\Rules\Commands\RuleCommand;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resources\RuleResource;

/**
 * Changes a rule.
 *
 * @extends RuleCommand<RuleResource>
 */
final readonly class UpdateRuleCommand extends RuleCommand
{
    public function __construct(
        #[Target(Rule::class)]
        public string $ruleId,
        public UpdateRuleData $data,
    ) {}
}
