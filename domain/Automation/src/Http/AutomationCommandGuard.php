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
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Override;

/**
 * Decides about the actions no policy can: a new automation starts only where the user may write, and the user that
 * approves or declines its reach may do that.
 */
final readonly class AutomationCommandGuard implements PageCommandGuard
{
    public function __construct(private PlaceAccessRegistry $places, private AutomationAccess $access) {}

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
            DecideAutomationReachCommand::class,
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

        $startsIn = $command instanceof CreateAutomationCommand
            || $command instanceof CreateAutomationDraftCommand
            || $command instanceof AskForAutomationCommand;

        return ! $startsIn || $this->places->mayWrite($user, RecordReference::fromText($command->data->place));
    }
}
