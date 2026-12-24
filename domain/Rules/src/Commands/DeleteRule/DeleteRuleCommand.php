<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\DeleteRule;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Rules\Commands\RuleCommand;
use Domain\Rules\Models\Rule;

/**
 * Deletes a rule.
 *
 * @extends RuleCommand<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class DeleteRuleCommand extends RuleCommand
{
    public function __construct(
        #[Target(Rule::class)]
        public string $ruleId,
    ) {}
}
