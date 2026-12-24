<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;
use App\Http\Contracts\PageCommandGuard;
use Domain\Automation\Commands\AskForAutomation\AskForAutomationCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Contracts\ChangesDraft;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Override;

/**
 * Lets a user make or change an automation only where they may write.
 */
final readonly class AutomationCommandGuard implements PageCommandGuard
{
    public function __construct(
        private AutomationPolicy $policy,
        private PlaceAccessRegistry $places,
        private AutomationAccess $access,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        return is_subclass_of($command, AutomationCommand::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        $startsIn = $command instanceof CreateAutomationCommand
            || $command instanceof CreateAutomationDraftCommand
            || $command instanceof AskForAutomationCommand;

        if ($startsIn) {
            return $this->places->mayWrite($user, RecordReference::fromText($command->data->place));
        }

        if (! $command instanceof AutomationCommand) {
            return true;
        }

        if ($command instanceof ChangesDraft) {
            return AutomationDraft::findById($command->draftId)
                ->filter($this->access->mayChangeDraft($user, ?))
                ->isDefined();
        }

        if ($command instanceof DecideAutomationReachCommand) {
            return Automation::findById($command->automationId)
                ->filter($this->access->mayDecide($user, ?, $command->approved))
                ->isDefined();
        }

        if ($command instanceof ChangesAutomation) {
            return Automation::findById($command->automationId)
                ->filter($this->policy->update($user, ?))
                ->isDefined();
        }

        return false;
    }
}
