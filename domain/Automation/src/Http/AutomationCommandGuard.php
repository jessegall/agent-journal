<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;
use App\Http\Contracts\PageCommandGuard;
use Domain\Automation\Commands\AskForAutomation\AskForAutomationCommand;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Commands\CreateExampleAutomations\CreateExampleAutomationsCommand;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Commands\UndoExampleAutomations\UndoExampleAutomationsCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\ApprovalAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Override;

/**
 * Decides about the actions no policy can: a new automation starts only where the user may write, the user that approves
 * or declines its reach may do that, and who may delete automations made together takes them back.
 */
final readonly class AutomationCommandGuard implements PageCommandGuard
{
    public function __construct(
        private PlaceAccessRegistry $places,
        private ApprovalAccess $access,
        private AutomationPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        return in_array($command, [
            AskForAutomationCommand::class,
            CreateAutomationCommand::class,
            CreateAutomationDraftCommand::class,
            CreateExampleAutomationsCommand::class,
            DecideAutomationReachCommand::class,
            UndoExampleAutomationsCommand::class,
        ], true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if ($command instanceof DecideAutomationReachCommand) {
            return Automation::findById($command->automationId)
                ->filter($this->access->mayDecide($user, ?, $command->approved))
                ->isDefined();
        }

        if ($command instanceof UndoExampleAutomationsCommand) {
            return Automation::query()
                ->whereKey($command->data->automationIds)
                ->get()
                ->every(fn (Automation $automation): bool => $this->policy->delete($user, $automation));
        }

        $startsIn = $command instanceof CreateAutomationCommand
            || $command instanceof CreateAutomationDraftCommand
            || $command instanceof CreateExampleAutomationsCommand
            || $command instanceof AskForAutomationCommand;

        return ! $startsIn || $this->places->mayWrite($user, RecordReference::fromText($command->data->place));
    }
}
