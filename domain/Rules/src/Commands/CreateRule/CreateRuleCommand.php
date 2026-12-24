<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\CreateRule;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Rules\Commands\RuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Resources\RuleResource;

/**
 * Creates a rule with the next rule number.
 *
 * @extends RuleCommand<RuleResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateRuleCommand extends RuleCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateRuleData $data,
    ) {}
}
