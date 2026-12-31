<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\TurnOnAutomationDraft;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\TurnedOnDraftData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Turns a complete draft into an automation that is on, and approves it when the one who answers for it presses.
 *
 * @extends AutomationCommand<TurnedOnDraftData>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(AutomationDraft::class, Authorize::Update)]
final readonly class TurnOnAutomationDraftCommand extends AutomationCommand
    implements AuthenticatedCommand, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(AutomationDraft::class)]
        public string $draftId,
        public int $version,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return true;
    }
}
