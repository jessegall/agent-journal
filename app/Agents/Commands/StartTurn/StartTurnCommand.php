<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;

/**
 * The queue worker admits a turn request before its container is made: it reserves the turn with the origins it
 * answers and shows the session as starting, or answers that the session's live turn comes first, or that the request
 * is closed.
 *
 * @extends AgentCommand<TurnAdmission>
 */
#[HandledBy(StartTurnHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class StartTurnCommand extends AgentCommand
{
    public function __construct(public TurnRequest $request) {}
}
