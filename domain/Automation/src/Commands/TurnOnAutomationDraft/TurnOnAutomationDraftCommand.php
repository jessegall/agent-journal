<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\TurnOnAutomationDraft;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesDraft;
use Domain\Automation\Data\TurnedOnDraftData;
use Domain\Automation\Models\AutomationDraft;

/**
 * Turns a complete draft into an automation that is on, and approves it when the one who answers for it presses.
 *
 * @extends AutomationCommand<TurnedOnDraftData>
 */
#[PageCommand(outcome: PageOutcome::Record)]
final readonly class TurnOnAutomationDraftCommand extends AutomationCommand implements AuthenticatedCommand, ChangesDraft
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public int $version,
    ) {}
}
