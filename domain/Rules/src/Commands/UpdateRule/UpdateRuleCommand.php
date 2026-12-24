<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\UpdateRule;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Rules\Commands\RuleCommand;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resources\RuleResource;

/**
 * Changes a rule.
 *
 * @extends RuleCommand<RuleResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UpdateRuleCommand extends RuleCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Rule::class)]
        public string $ruleId,
        public UpdateRuleData $data,
    ) {}
}
