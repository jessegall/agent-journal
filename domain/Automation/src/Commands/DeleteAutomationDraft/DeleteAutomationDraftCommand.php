<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomationDraft;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\AutomationDraft;

/**
 * Deletes a draft, with the run it was tried with.
 *
 * @extends AutomationCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(AutomationDraft::class, Authorize::Delete)]
final readonly class DeleteAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
    ) {}
}
