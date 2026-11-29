<?php

declare(strict_types=1);

namespace App\Projects\Commands\NotifyWorkspaceRead;

use App\Actors\Contracts\ActorGuidance;
use App\Bus\Contracts\CommandHandler;
use App\Models\Projects\WorkspaceRead;
use App\Time\Contracts\ServerClock;
use App\Values\AgentText;
use App\Values\WorkspaceFacts;

/**
 * Records the host's sample on the read it answers and asks the actor that waits on it for a turn.
 */
final readonly class NotifyWorkspaceReadHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock, private ActorGuidance $guidance) {}

    public function handle(NotifyWorkspaceReadCommand $command): void
    {
        $read = WorkspaceRead::findByReference($command->reference);

        $read->answer(new WorkspaceFacts(
            $command->isAvailable,
            $command->isDirty,
            $command->isClean,
            $command->generation,
            $this->clock->now(),
            $command->commit,
        ));

        $this->guidance->retain($read->actor(), AgentText::of('core.scripts.workspace_read'), $read->read_reference);
    }
}
