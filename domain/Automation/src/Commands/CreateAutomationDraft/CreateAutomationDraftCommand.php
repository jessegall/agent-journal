<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomationDraft;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Resources\AutomationDraftResource;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Starts a draft of an automation with what is known of it, which may be nothing yet.
 *
 * @extends AutomationCommand<AutomationDraftResource>
 */
#[PageCommand(outcome: PageOutcome::NewRecord)]
final readonly class CreateAutomationDraftCommand extends AutomationCommand
    implements AuthenticatedCommand, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateAutomationDraftData $data,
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
