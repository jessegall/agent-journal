<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomationDraft;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesDraft;
use Domain\Automation\Models\AutomationDraft;

/**
 * Deletes a draft, with the run it was tried with.
 *
 * @extends AutomationCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
final readonly class DeleteAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand, ChangesDraft
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
    ) {}
}
